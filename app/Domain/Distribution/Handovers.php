<?php

namespace App\Domain\Distribution;

use App\Domain\Audit\Audit;
use App\Domain\Inventory\DeviceProfiles;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Shared\LocationCheck;
use App\Enums\DeviceStatus;
use App\Enums\DistributionStatus;
use App\Enums\DistributionUnitStatus;
use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\DistributionAssignment;
use App\Models\DistributionAssignmentUnit;
use App\Models\HandoverRecord;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Serah terima pengantaran oleh Kurir (KR-02). Pemindaian hanya memeriksa kecocokan; unit baru berpindah
 * (Terdistribusi di sekolah) setelah foto bukti dengan lokasi sah dikirim. Waktu selalu dari server.
 */
class Handovers
{
    public const DIR = 'handover-photos';

    /**
     * Periksa satu kode terhadap daftar tugas. Mengembalikan unit bila cocok; bila tidak, upaya dicatat, Admin diberi tahu,
     * dan ApiException 422 dilempar dengan kode alasan.
     *
     * @return array{unit: DistributionAssignmentUnit, device: Device}
     */
    public static function checkScan(DistributionAssignment $assignment, User $courier, string $code, string $method = 'qr'): array
    {
        $method = $method === 'manual' ? 'manual' : 'qr';
        $pickup = ! $assignment->kind->isDelivery();
        self::assertKind($assignment, $courier, $pickup);

        $device = DeviceProfiles::find($code);
        $unit = $device ? $assignment->units()->where('device_id', $device->id)->where('status', '!=', DistributionUnitStatus::Removed->value)->first() : null;

        [$reasonCode, $reason] = match (true) {
            $unit === null => ['NOT_IN_ASSIGNMENT', $pickup ? 'Unit ini tidak ada dalam daftar penjemputan. Jangan dibawa.' : 'Unit ini tidak ada dalam daftar tugas. Jangan diserahkan.'],
            $unit->status === DistributionUnitStatus::Scanned => ['ALREADY_SCANNED', $pickup ? 'Unit ini sudah dijemput pada tugas ini.' : 'Unit ini sudah diserahkan pada tugas ini.'],
            $unit->status !== DistributionUnitStatus::Pending => ['UNIT_NOT_PENDING', 'Unit ini sudah diproses dengan status '.$unit->status->label().'.'],
            $pickup && $device->school_id !== $assignment->school_id => ['NOT_AT_SCHOOL', 'Unit ini tercatat tidak berlokasi di sekolah tujuan.'],
            ! $pickup && $device->status !== DeviceStatus::Available => ['DEVICE_NOT_AVAILABLE', 'Unit berstatus '.$device->status->label().' sehingga tidak dapat diserahkan.'],
            default => [null, null],
        };

        if ($reasonCode !== null) {
            DB::transaction(function () use ($assignment, $courier, $code, $method, $device, $unit, $reasonCode, $reason) {
                self::record($assignment, $courier, ['unit_id' => $unit?->id, 'device_id' => $device?->id, 'result' => 'rejected_scan', 'reason_code' => $reasonCode, 'reason' => $reason,
                    'scan_method' => $method, 'scanned_code' => mb_substr($code, 0, 300)]);
                Audit::record('handover.scan_rejected', $assignment, null, ['Kode' => mb_substr($code, 0, 60), 'Alasan' => $reasonCode], $reason);
                Notifier::send(Recipients::admins(), new EdukomNotification('handover.scan_rejected', 'Unit ditolak saat serah terima',
                    "{$assignment->number}: kode ".mb_substr($code, 0, 60)." ditolak. {$reason}", 'distribution_assignment', $assignment->id, '/admin/distribusi'));
            });

            throw ApiException::rejected($reason, $reasonCode, ['code' => [$reason]]);
        }

        return ['unit' => $unit, 'device' => $device];
    }

    /**
     * Konfirmasi serah terima satu kiriman: foto bukti + lokasi + penerima + unit yang sudah dipindai.
     * Idempoten per `client_token` (kirim ulang tidak menggandakan catatan).
     *
     * @param  list<array{code: string, method?: string}>  $scans
     * @param  array{lat: float, lng: float, accuracy: float}  $fix
     * @param  array{name: string, role?: ?string}  $recipient
     */
    public static function confirmDelivery(DistributionAssignment $assignment, User $courier, array $scans, UploadedFile $photo, array $fix, array $recipient, string $clientToken, array $clientInfo = []): DistributionAssignment
    {
        self::assertDelivery($assignment, $courier);

        if (HandoverRecord::query()->where('client_token', $clientToken)->where('courier_id', $courier->id)->where('result', 'delivered')->exists()) {
            return DistributionAssignment::query()->with('units.device')->findOrFail($assignment->id);
        }
        if ($scans === []) {
            throw ApiException::validation('Pindai minimal satu unit sebelum mengirim.', ['scans' => ['Pindai minimal satu unit.']]);
        }

        $assignment->loadMissing('school');
        $check = LocationCheck::evaluate($assignment->school, $fix['lat'], $fix['lng'], $fix['accuracy']);
        if (! $check['ok']) {
            DB::transaction(function () use ($assignment, $courier, $scans, $fix, $check, $clientInfo) {
                self::record($assignment, $courier, ['result' => 'rejected_location', 'reason_code' => $check['code'], 'reason' => $check['message'], 'scan_method' => $scans[0]['method'] ?? 'qr',
                    'scanned_code' => mb_substr(implode(',', array_column($scans, 'code')), 0, 300), 'latitude' => $fix['lat'], 'longitude' => $fix['lng'],
                    'accuracy_m' => $check['accuracy_m'], 'distance_m' => $check['distance_m'], 'location_ok' => false, 'client_info' => $clientInfo]);
                Audit::record('handover.photo_rejected_location', $assignment, null, ['Alasan' => $check['code'], 'Jarak' => $check['distance_m'], 'Ketelitian' => $check['accuracy_m']], $check['message']);
            });

            throw ApiException::rejected($check['message'], $check['code'], ['photo' => [$check['message']]]);
        }

        $path = $photo->store(self::DIR);
        DB::afterRollBack(fn () => Storage::delete($path));

        return DB::transaction(function () use ($assignment, $courier, $scans, $fix, $check, $recipient, $clientToken, $clientInfo, $path) {
            $assignment = DistributionAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            self::assertDelivery($assignment, $courier);
            if ($assignment->status === DistributionStatus::Assigned) {
                DistributionAssignments::start($assignment);
            }

            $seen = [];
            foreach ($scans as $s) {
                $device = DeviceProfiles::find($s['code']);
                if ($device === null || isset($seen[$device->id])) {
                    throw ApiException::conflict('Salah satu kode tidak dikenal atau terkirim dua kali.', code: 'NOT_IN_ASSIGNMENT');
                }
                $seen[$device->id] = true;

                $locked = Device::query()->lockForUpdate()->findOrFail($device->id);
                $unit = $assignment->units()->where('device_id', $locked->id)->lockForUpdate()->first();
                if (! $unit || $unit->status !== DistributionUnitStatus::Pending) {
                    throw ApiException::conflict("Unit {$locked->asset_code} tidak ada di daftar tugas atau sudah diserahkan.", code: 'UNIT_NOT_PENDING');
                }
                if ($locked->status !== DeviceStatus::Available) {
                    throw ApiException::conflict("Unit {$locked->asset_code} berstatus {$locked->status->label()} dan tidak dapat diserahkan.", code: 'DEVICE_NOT_AVAILABLE');
                }

                DistributionAssignments::scan($assignment, $locked->id, $path, true, 'Penerima: '.$recipient['name']);
                self::record($assignment, $courier, ['unit_id' => $unit->id, 'device_id' => $locked->id, 'result' => 'delivered', 'scan_method' => ($s['method'] ?? 'qr') === 'manual' ? 'manual' : 'qr',
                    'scanned_code' => mb_substr($s['code'], 0, 300), 'photo_path' => $path, 'latitude' => $fix['lat'], 'longitude' => $fix['lng'], 'accuracy_m' => $check['accuracy_m'],
                    'distance_m' => $check['distance_m'], 'location_ok' => true, 'recipient_name' => $recipient['name'], 'recipient_role' => $recipient['role'] ?? null,
                    'client_token' => $clientToken, 'client_info' => $clientInfo]);
                Audit::record('handover.unit_delivered', $assignment, null, ['Unit' => $locked->asset_code, 'Penerima' => $recipient['name'], 'Jarak' => $check['distance_m']]);
            }

            if (! $assignment->units()->where('status', DistributionUnitStatus::Pending)->exists()) {
                DistributionAssignments::complete($assignment);
            }

            return DistributionAssignment::query()->with('units.device')->findOrFail($assignment->id);
        });
    }

    /**
     * Daftar unit untuk layar serah terima: penanda Belum/Sudah dipindai.
     *
     * @return Collection<int, DistributionAssignmentUnit>
     */
    public static function units(DistributionAssignment $assignment): Collection
    {
        return $assignment->units()->with('device.type:id,name')->where('status', '!=', DistributionUnitStatus::Removed->value)->orderBy('id')->get();
    }

    public static function canHandOver(DistributionAssignment $assignment): bool
    {
        return $assignment->kind->isDelivery() && $assignment->status->isActive();
    }

    public static function canPickUp(DistributionAssignment $assignment): bool
    {
        return ! $assignment->kind->isDelivery() && $assignment->status->isActive();
    }

    /**
     * Konfirmasi penjemputan satu kiriman: foto kondisi (kamera) + lokasi + unit yang dipindai. Unit Terdistribusi menjadi Tersedia di kantor;
     * Rusak/Perbaikan tetap pada statusnya dan hanya pindah ke kantor (AC-KR-03.4). Idempoten per `client_token`.
     *
     * @param  list<array{code: string, method?: string}>  $scans
     * @param  array{lat: float, lng: float, accuracy: float}  $fix
     */
    public static function confirmPickup(DistributionAssignment $assignment, User $courier, array $scans, UploadedFile $photo, array $fix, string $clientToken, array $clientInfo = []): DistributionAssignment
    {
        self::assertKind($assignment, $courier, true);

        if (HandoverRecord::query()->where('client_token', $clientToken)->where('courier_id', $courier->id)->where('result', 'picked_up')->exists()) {
            return DistributionAssignment::query()->with('units.device')->findOrFail($assignment->id);
        }
        if ($scans === []) {
            throw ApiException::validation('Pindai minimal satu unit sebelum mengirim.', ['scans' => ['Pindai minimal satu unit.']]);
        }

        $assignment->loadMissing('school');
        $check = LocationCheck::evaluate($assignment->school, $fix['lat'], $fix['lng'], $fix['accuracy']);
        if (! $check['ok']) {
            DB::transaction(function () use ($assignment, $courier, $scans, $fix, $check, $clientInfo) {
                self::record($assignment, $courier, ['result' => 'rejected_location', 'reason_code' => $check['code'], 'reason' => $check['message'], 'scan_method' => $scans[0]['method'] ?? 'qr',
                    'scanned_code' => mb_substr(implode(',', array_column($scans, 'code')), 0, 300), 'latitude' => $fix['lat'], 'longitude' => $fix['lng'],
                    'accuracy_m' => $check['accuracy_m'], 'distance_m' => $check['distance_m'], 'location_ok' => false, 'client_info' => $clientInfo]);
                Audit::record('handover.photo_rejected_location', $assignment, null, ['Alasan' => $check['code'], 'Jarak' => $check['distance_m'], 'Ketelitian' => $check['accuracy_m']], $check['message']);
            });

            throw ApiException::rejected($check['message'], $check['code'], ['photo' => [$check['message']]]);
        }

        $path = $photo->store(self::DIR);
        DB::afterRollBack(fn () => Storage::delete($path));

        return DB::transaction(function () use ($assignment, $courier, $scans, $fix, $check, $clientToken, $clientInfo, $path) {
            $assignment = DistributionAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            self::assertKind($assignment, $courier, true);
            if ($assignment->status === DistributionStatus::Assigned) {
                DistributionAssignments::start($assignment);
                $assignment->refresh();
            }

            $seen = [];
            foreach ($scans as $s) {
                $device = DeviceProfiles::find($s['code']);
                if ($device === null || isset($seen[$device->id])) {
                    throw ApiException::conflict('Salah satu kode tidak dikenal atau terkirim dua kali.', code: 'NOT_IN_ASSIGNMENT');
                }
                $seen[$device->id] = true;

                $locked = Device::query()->lockForUpdate()->findOrFail($device->id);
                $unit = $assignment->units()->where('device_id', $locked->id)->lockForUpdate()->first();
                if (! $unit || $unit->status !== DistributionUnitStatus::Pending) {
                    throw ApiException::conflict("Unit {$locked->asset_code} tidak ada di daftar penjemputan atau sudah diproses.", code: 'UNIT_NOT_PENDING');
                }
                if ($locked->school_id !== $assignment->school_id) {
                    throw ApiException::conflict("Unit {$locked->asset_code} tercatat tidak berlokasi di sekolah tujuan.", code: 'NOT_AT_SCHOOL');
                }

                DistributionAssignments::scan($assignment, $locked->id, $path, true, 'Foto kondisi saat dijemput');
                self::record($assignment, $courier, ['unit_id' => $unit->id, 'device_id' => $locked->id, 'result' => 'picked_up', 'scan_method' => ($s['method'] ?? 'qr') === 'manual' ? 'manual' : 'qr',
                    'scanned_code' => mb_substr($s['code'], 0, 300), 'photo_path' => $path, 'latitude' => $fix['lat'], 'longitude' => $fix['lng'], 'accuracy_m' => $check['accuracy_m'],
                    'distance_m' => $check['distance_m'], 'location_ok' => true, 'client_token' => $clientToken, 'client_info' => $clientInfo]);
                Audit::record('handover.unit_picked_up', $assignment, null, ['Unit' => $locked->asset_code, 'Status' => $locked->fresh()->status->value, 'Jarak' => $check['distance_m']]);
            }

            self::completeIfDone($assignment);

            return DistributionAssignment::query()->with('units.device')->findOrFail($assignment->id);
        });
    }

    /**
     * Tandai satu unit Tidak Ditemukan dengan alasan. Status perangkat tidak berubah (Hilang hanya lewat konfirmasi Admin, AC-AD-32.3).
     */
    public static function markNotFound(DistributionAssignment $assignment, User $courier, DistributionAssignmentUnit $unit, string $reason, array $clientInfo = []): DistributionAssignment
    {
        self::assertKind($assignment, $courier, true);
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Isi alasan unit tidak ditemukan.']]);
        }
        if ($unit->distribution_assignment_id !== $assignment->id) {
            throw ApiException::forbidden('Unit ini bukan bagian dari tugas Anda.');
        }

        return DB::transaction(function () use ($assignment, $courier, $unit, $reason, $clientInfo) {
            $assignment = DistributionAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            self::assertKind($assignment, $courier, true);
            if ($assignment->status === DistributionStatus::Assigned) {
                DistributionAssignments::start($assignment);
            }

            DistributionAssignments::reportNotFound($assignment, $unit->device_id, $reason);
            self::record($assignment, $courier, ['unit_id' => $unit->id, 'device_id' => $unit->device_id, 'result' => 'not_found', 'reason' => $reason, 'scan_method' => 'manual', 'scanned_code' => $unit->device->asset_code, 'client_info' => $clientInfo]);
            Audit::record('handover.unit_not_found', $assignment, null, ['Unit' => $unit->device->asset_code], $reason);
            self::completeIfDone($assignment->refresh());

            return DistributionAssignment::query()->with('units.device')->findOrFail($assignment->id);
        });
    }

    /**
     * Tombol "Selesaikan": ditolak (409 UNITS_PENDING) selama masih ada unit belum dipindai; daftar unit dikembalikan sebagai peringatan.
     */
    public static function finishPickup(DistributionAssignment $assignment, User $courier): DistributionAssignment
    {
        self::assertKind($assignment, $courier, true);

        $pending = $assignment->units()->with('device:id,asset_code')->where('status', DistributionUnitStatus::Pending->value)->get();
        if ($pending->isNotEmpty()) {
            $codes = $pending->pluck('device.asset_code')->all();
            throw ApiException::conflict('Masih ada '.count($codes).' unit belum dipindai: '.implode(', ', $codes).'. Pindai atau tandai Tidak Ditemukan.', ['units' => $codes], 'UNITS_PENDING');
        }

        return DB::transaction(function () use ($assignment) {
            $assignment = DistributionAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            if ($assignment->status === DistributionStatus::Assigned) {
                DistributionAssignments::start($assignment);
            }
            self::completeIfDone($assignment->refresh());

            return DistributionAssignment::query()->with('units.device')->findOrFail($assignment->id);
        });
    }

    private static function completeIfDone(DistributionAssignment $assignment): void
    {
        if ($assignment->status === DistributionStatus::InProgress && ! $assignment->units()->where('status', DistributionUnitStatus::Pending)->exists()) {
            DistributionAssignments::complete($assignment);
        }
    }

    private static function assertDelivery(DistributionAssignment $assignment, User $courier): void
    {
        self::assertKind($assignment, $courier, false);
    }

    private static function assertKind(DistributionAssignment $assignment, User $courier, bool $pickup): void
    {
        if ($assignment->courier_id !== $courier->id) {
            throw ApiException::forbidden('Tugas ini bukan milik Anda.');
        }
        if ($assignment->kind->isDelivery() === $pickup) {
            throw ApiException::validation($pickup ? 'Penjemputan hanya untuk tugas penjemputan.' : 'Serah terima pengantaran hanya untuk tugas pengantaran.',
                ['assignment' => [$pickup ? 'Tugas ini bukan penjemputan.' : 'Tugas ini bukan pengantaran.']]);
        }
        if (! $assignment->status->isActive()) {
            throw ApiException::conflict('Tugas sudah selesai atau dibatalkan.', code: 'ASSIGNMENT_CLOSED');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function record(DistributionAssignment $assignment, User $courier, array $data): HandoverRecord
    {
        return HandoverRecord::query()->create($data + ['distribution_assignment_id' => $assignment->id, 'courier_id' => $courier->id, 'direction' => $assignment->kind->isDelivery() ? 'delivery' : 'pickup', 'scanned_at' => now()]);
    }
}
