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
        self::assertDelivery($assignment, $courier);

        $device = DeviceProfiles::find($code);
        $unit = $device ? $assignment->units()->where('device_id', $device->id)->where('status', '!=', DistributionUnitStatus::Removed->value)->first() : null;

        [$reasonCode, $reason] = match (true) {
            $unit === null => ['NOT_IN_ASSIGNMENT', 'Unit ini tidak ada dalam daftar tugas. Jangan diserahkan.'],
            $unit->status === DistributionUnitStatus::Scanned => ['ALREADY_SCANNED', 'Unit ini sudah diserahkan pada tugas ini.'],
            $unit->status !== DistributionUnitStatus::Pending => ['UNIT_NOT_PENDING', 'Unit ini sudah diproses dengan status '.$unit->status->label().'.'],
            $device->status !== DeviceStatus::Available => ['DEVICE_NOT_AVAILABLE', 'Unit berstatus '.$device->status->label().' sehingga tidak dapat diserahkan.'],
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

    private static function assertDelivery(DistributionAssignment $assignment, User $courier): void
    {
        if ($assignment->courier_id !== $courier->id) {
            throw ApiException::forbidden('Tugas ini bukan milik Anda.');
        }
        if (! $assignment->kind->isDelivery()) {
            throw ApiException::validation('Serah terima pengantaran hanya untuk tugas pengantaran.', ['assignment' => ['Tugas ini bukan pengantaran.']]);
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
        return HandoverRecord::query()->create($data + ['distribution_assignment_id' => $assignment->id, 'courier_id' => $courier->id, 'direction' => 'delivery', 'scanned_at' => now()]);
    }
}
