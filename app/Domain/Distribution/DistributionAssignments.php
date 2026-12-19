<?php

namespace App\Domain\Distribution;

use App\Domain\Audit\Audit;
use App\Domain\Inventory\Devices;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Scheduling\ScheduleBoard;
use App\Enums\DeviceSource;
use App\Enums\DeviceStatus;
use App\Enums\DistributionKind;
use App\Enums\DistributionStatus;
use App\Enums\DistributionUnitStatus;
use App\Enums\IssueReportStatus;
use App\Enums\MeetingStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DistributionAssignment;
use App\Models\DistributionAssignmentUnit;
use App\Models\Meeting;
use App\Models\RepairTicket;
use App\Models\School;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Penugasan distribusi perangkat kepada Kurir (AD-31) dan pemantauan serah terima (AD-32).
 *
 * Admin membuat, mengubah, mengganti Kurir, dan membatalkan. Pemindaian oleh Kurir (KR-02/KR-03, belum ada
 * modulnya) memakai `start`, `scan`, `rejectScan`, `reportNotFound`, dan `complete` di kelas ini supaya aturan
 * status unit dan perangkat satu sumber.
 */
class DistributionAssignments
{
    /**
     * @param  array{status?: ?string, kind?: ?string, school_id?: ?int, courier_id?: ?int, from?: ?string, to?: ?string}  $filters
     * @return Builder<DistributionAssignment>
     */
    public static function query(array $filters = []): Builder
    {
        return DistributionAssignment::query()
            ->with(['school:id,name', 'courier:id,name'])
            ->withCount([
                'units as units_total' => fn ($q) => $q->where('status', '!=', DistributionUnitStatus::Removed),
                'units as units_scanned' => fn ($q) => $q->where('status', DistributionUnitStatus::Scanned),
            ])
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(filled($filters['kind'] ?? null), fn (Builder $q) => $q->where('kind', $filters['kind']))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $filters['school_id']))
            ->when(filled($filters['courier_id'] ?? null), fn (Builder $q) => $q->where('courier_id', $filters['courier_id']))
            ->when(filled($filters['from'] ?? null), fn (Builder $q) => $q->whereDate('scheduled_at', '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null), fn (Builder $q) => $q->whereDate('scheduled_at', '<=', $filters['to']))
            ->orderByDesc('scheduled_at')->orderByDesc('id');
    }

    /**
     * Unit yang boleh dipilih (AC-AD-31.2, 31.3). Pengantaran: berstatus Tersedia dan tidak dialokasikan pada
     * rentang waktu yang bertumpang tindih. Penjemputan: sedang Terdistribusi di sekolah tujuan.
     *
     * @param  list<int>  $meetingIds
     * @return Collection<int, Device>
     */
    public static function eligibleDevices(DistributionKind $kind, int $schoolId, array $meetingIds, ?int $exceptAssignmentId = null): Collection
    {
        if (! $kind->isDelivery()) {
            return Device::query()->with('type:id,name')->where('status', DeviceStatus::Distributed)->where('school_id', $schoolId)
                ->whereNotIn('id', self::busyDeviceIds(null, null, $exceptAssignmentId, pickup: true))
                ->orderBy('asset_code')->get();
        }

        [$start, $end] = self::window(Meeting::query()->whereIn('id', $meetingIds)->get());

        return Device::query()->with('type:id,name')->where('status', DeviceStatus::Available)
            ->whereNotIn('id', self::busyDeviceIds($start, $end, $exceptAssignmentId))
            ->orderBy('asset_code')->get();
    }

    /**
     * @param  array{kind: string, school_id: int, courier_id: int, scheduled_at: string, meeting_ids: list<int>, device_ids: list<int>, note?: ?string, source_issue_id?: ?int}  $data
     */
    public static function create(array $data): DistributionAssignment
    {
        return DB::transaction(function () use ($data) {
            $kind = DistributionKind::from($data['kind']);
            $courier = self::assertCourier((int) $data['courier_id']);
            $meetings = self::assertMeetings((int) $data['school_id'], $data['meeting_ids']);
            $deviceIds = array_values(array_unique(array_map('intval', $data['device_ids'])));
            $issue = self::resolveIssue($data['source_issue_id'] ?? null, $kind, (int) $data['school_id'], $deviceIds);
            if (! ($issue && $kind === DistributionKind::Pickup)) {
                self::assertDevices($kind, (int) $data['school_id'], $meetings, $deviceIds, null, checkNeed: $issue === null);
            }

            [$start, $end] = self::window($meetings);
            $assignment = new DistributionAssignment;
            $assignment->forceFill([
                'number' => 'TMP-'.bin2hex(random_bytes(6)), 'kind' => $kind, 'status' => DistributionStatus::Assigned,
                'school_id' => $data['school_id'], 'courier_id' => $courier->id, 'scheduled_at' => $data['scheduled_at'],
                'window_starts_at' => $start, 'window_ends_at' => $end, 'note' => $data['note'] ?? null,
                'source_issue_id' => $data['source_issue_id'] ?? null, 'created_by' => auth()->id(),
            ])->save();
            $assignment->forceFill(['number' => sprintf('DST-%06d', $assignment->id)])->save();

            $assignment->meetings()->attach($meetings->pluck('id')->all());
            foreach ($deviceIds as $id) {
                $assignment->units()->create(['device_id' => $id, 'status' => DistributionUnitStatus::Pending]);
            }

            $assignment = self::fresh($assignment);
            Audit::record('distribution.created', $assignment, null, self::snapshot($assignment));
            Notifier::send($courier, new EdukomNotification(
                'distribution.assigned', 'Penugasan distribusi baru',
                "{$assignment->kind->label()} {$assignment->number} ke {$assignment->school->name} pada {$assignment->scheduled_at->timezone('Asia/Jakarta')->format('d/m/Y H:i')}.",
                'distribution_assignment', $assignment->id,
            ));

            return $assignment;
        });
    }

    /**
     * Ubah rincian selama Ditugaskan (AC-AD-31.6). Daftar Pertemuan dan unit, bila dikirim, mengganti seluruh daftar lama.
     *
     * @param  array{scheduled_at?: string, note?: ?string, meeting_ids?: list<int>, device_ids?: list<int>}  $data
     */
    public static function update(DistributionAssignment $assignment, array $data): DistributionAssignment
    {
        return DB::transaction(function () use ($assignment, $data) {
            $assignment = self::locked($assignment);
            if ($assignment->status !== DistributionStatus::Assigned) {
                throw ApiException::conflict('Penugasan sudah berjalan atau selesai. Rincian tidak dapat diubah; Kurir dapat diganti atau unit yang belum dipindai dikeluarkan.', code: 'ASSIGNMENT_NOT_EDITABLE');
            }

            $before = self::snapshot(self::fresh($assignment));
            $meetings = isset($data['meeting_ids']) ? self::assertMeetings($assignment->school_id, $data['meeting_ids']) : $assignment->meetings()->get();

            if (isset($data['device_ids']) || isset($data['meeting_ids'])) {
                $deviceIds = isset($data['device_ids']) ? array_values(array_unique(array_map('intval', $data['device_ids']))) : $assignment->units()->where('status', '!=', DistributionUnitStatus::Removed)->pluck('device_id')->all();
                self::assertDevices($assignment->kind, $assignment->school_id, $meetings, $deviceIds, $assignment->id);

                if (isset($data['device_ids'])) {
                    $assignment->units()->delete();
                    foreach ($deviceIds as $id) {
                        $assignment->units()->create(['device_id' => $id, 'status' => DistributionUnitStatus::Pending]);
                    }
                }
                if (isset($data['meeting_ids'])) {
                    $assignment->meetings()->sync($meetings->pluck('id')->all());
                }
                [$start, $end] = self::window($meetings);
                $assignment->forceFill(['window_starts_at' => $start, 'window_ends_at' => $end]);
            }

            foreach (['scheduled_at', 'note'] as $key) {
                if (array_key_exists($key, $data)) {
                    $assignment->forceFill([$key => $data[$key]]);
                }
            }
            $assignment->save();

            $assignment = self::fresh($assignment);
            $after = self::snapshot($assignment);
            if ($before !== $after) {
                Audit::record('distribution.updated', $assignment, $before, $after);
                self::notifyCourier($assignment, 'distribution.updated', 'Penugasan distribusi diubah', "Rincian {$assignment->number} diubah Admin.");
            }

            return $assignment;
        });
    }

    /**
     * Ganti Kurir selama Ditugaskan atau Sedang Berjalan (AC-AD-31.4, 31.6).
     */
    public static function changeCourier(DistributionAssignment $assignment, int $courierId, ?string $reason = null): DistributionAssignment
    {
        return DB::transaction(function () use ($assignment, $courierId, $reason) {
            $assignment = self::locked($assignment);
            self::assertActive($assignment);
            $new = self::assertCourier($courierId);

            if ($assignment->courier_id === $new->id) {
                throw ApiException::validation('Kurir sama dengan yang sekarang.', ['courier_id' => ['Pilih Kurir yang berbeda.']]);
            }

            $old = $assignment->courier;
            $assignment->forceFill(['courier_id' => $new->id])->save();
            $assignment = self::fresh($assignment);

            Audit::record('distribution.courier_changed', $assignment, ['Kurir' => $old?->name], ['Kurir' => $new->name], $reason);
            Notifier::send($new, new EdukomNotification('distribution.assigned', 'Penugasan distribusi baru', "{$assignment->kind->label()} {$assignment->number} ke {$assignment->school->name} dialihkan kepada Anda.", 'distribution_assignment', $assignment->id));
            if ($old) {
                Notifier::send($old, new EdukomNotification('distribution.unassigned', 'Penugasan distribusi dialihkan', "{$assignment->number} dialihkan ke Kurir lain.", 'distribution_assignment', $assignment->id));
            }

            return $assignment;
        });
    }

    /**
     * Batalkan penugasan yang belum berjalan; alasan wajib (AC-AD-31.6).
     */
    public static function cancel(DistributionAssignment $assignment, string $reason): DistributionAssignment
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan pembatalan wajib diisi.', ['reason' => ['Tulis alasan pembatalan.']]);
        }

        return DB::transaction(function () use ($assignment, $reason) {
            $assignment = self::locked($assignment);
            if ($assignment->status !== DistributionStatus::Assigned) {
                throw ApiException::conflict('Penugasan yang sudah berjalan tidak dapat dibatalkan.', code: 'ASSIGNMENT_NOT_CANCELLABLE');
            }

            $assignment->forceFill(['status' => DistributionStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $reason, 'schedule_changed_at' => null])->save();
            $assignment = self::fresh($assignment);

            Audit::record('distribution.cancelled', $assignment, ['status' => DistributionStatus::Assigned->value], ['status' => DistributionStatus::Cancelled->value], $reason);
            self::notifyCourier($assignment, 'distribution.cancelled', 'Penugasan distribusi dibatalkan', "{$assignment->number} dibatalkan Admin.");

            return $assignment;
        });
    }

    /**
     * Setelah berjalan: keluarkan unit yang belum dipindai (AC-AD-31.6).
     */
    public static function removeUnit(DistributionAssignment $assignment, DistributionAssignmentUnit $unit, ?string $reason = null): DistributionAssignment
    {
        return DB::transaction(function () use ($assignment, $unit, $reason) {
            $assignment = self::locked($assignment);
            self::assertActive($assignment);
            $unit = $assignment->units()->lockForUpdate()->findOrFail($unit->id);

            if ($unit->status !== DistributionUnitStatus::Pending) {
                throw ApiException::conflict('Unit sudah dipindai atau diproses, jadi tidak dapat dikeluarkan.', code: 'UNIT_NOT_PENDING');
            }

            $unit->forceFill(['status' => DistributionUnitStatus::Removed, 'removed_at' => now()])->save();
            $assignment = self::fresh($assignment);
            Audit::record('distribution.unit_removed', $assignment, null, ['Unit' => $unit->device->asset_code], $reason);

            return $assignment;
        });
    }

    /**
     * Setelah berjalan: tambahkan unit pengganti. Syarat kelayakannya sama dengan saat membuat penugasan.
     */
    public static function addUnit(DistributionAssignment $assignment, int $deviceId): DistributionAssignment
    {
        return DB::transaction(function () use ($assignment, $deviceId) {
            $assignment = self::locked($assignment);
            self::assertActive($assignment);
            $meetings = $assignment->meetings()->get();
            self::assertDevices($assignment->kind, $assignment->school_id, $meetings, [$deviceId], $assignment->id, checkNeed: false);

            $existing = $assignment->units()->where('device_id', $deviceId)->first();
            if ($existing && $existing->status !== DistributionUnitStatus::Removed) {
                throw ApiException::validation('Unit sudah ada di penugasan ini.', ['device_id' => ['Pilih unit lain.']]);
            }
            $existing ? $existing->forceFill(['status' => DistributionUnitStatus::Pending, 'removed_at' => null])->save() : $assignment->units()->create(['device_id' => $deviceId, 'status' => DistributionUnitStatus::Pending]);

            $assignment = self::fresh($assignment);
            Audit::record('distribution.unit_added', $assignment, null, ['Unit' => Device::query()->find($deviceId)?->asset_code]);

            return $assignment;
        });
    }

    /**
     * Admin sudah menilai perubahan jadwal Pertemuan dan penugasan dianggap sesuai (AC-AD-31.8).
     */
    public static function acknowledgeScheduleChange(DistributionAssignment $assignment): DistributionAssignment
    {
        return DB::transaction(function () use ($assignment) {
            $assignment = self::locked($assignment);
            if ($assignment->schedule_changed_at === null) {
                throw ApiException::conflict('Tidak ada perubahan jadwal yang menunggu keputusan.', code: 'NO_SCHEDULE_CHANGE');
            }

            $assignment->forceFill(['schedule_changed_at' => null, 'schedule_change_note' => null])->save();
            Audit::record('distribution.schedule_change_acknowledged', $assignment, null, null);

            return self::fresh($assignment);
        });
    }

    /**
     * Dipanggil saat Pertemuan terkait dijadwalkan ulang atau dibatalkan: rentang waktu dihitung ulang, Admin diberi
     * tahu dan memutuskan penyesuaian (AC-AD-31.8).
     */
    public static function meetingChanged(Meeting $meeting, string $message): void
    {
        $assignments = DistributionAssignment::query()->whereHas('meetings', fn ($q) => $q->where('meetings.id', $meeting->id))
            ->whereIn('status', [DistributionStatus::Assigned, DistributionStatus::InProgress])->get();

        foreach ($assignments as $assignment) {
            $live = $assignment->meetings()->where('status', MeetingStatus::Published)->get();
            if ($live->isNotEmpty()) {
                [$start, $end] = self::window($live);
                $assignment->forceFill(['window_starts_at' => $start, 'window_ends_at' => $end]);
            }
            $assignment->forceFill(['schedule_changed_at' => now(), 'schedule_change_note' => $message])->save();

            Audit::record('distribution.schedule_changed', $assignment, null, ['Perubahan' => $message]);
            self::notifyCourier($assignment, 'distribution.schedule_changed', 'Jadwal tugas berubah', "{$assignment->number}: {$message} Tunggu penyesuaian dari Admin.");
            Notifier::send(Recipients::admins(), new EdukomNotification(
                'distribution.schedule_changed', 'Jadwal penugasan distribusi berubah',
                "{$assignment->number}: {$message} Tinjau dan sesuaikan penugasan.", 'distribution_assignment', $assignment->id, '/admin/distribusi',
            ));
        }
    }

    // --- Sisi Kurir (dipakai modul Kurir) ---

    public static function start(DistributionAssignment $assignment): DistributionAssignment
    {
        return DB::transaction(function () use ($assignment) {
            $assignment = self::locked($assignment);
            if ($assignment->status !== DistributionStatus::Assigned) {
                throw ApiException::conflict('Penugasan tidak dalam status Ditugaskan.', code: 'ASSIGNMENT_NOT_ASSIGNED');
            }

            $assignment->forceFill(['status' => DistributionStatus::InProgress, 'started_at' => now()])->save();
            Audit::record('distribution.started', $assignment, ['status' => 'assigned'], ['status' => 'in_progress']);

            return self::fresh($assignment);
        });
    }

    /**
     * Unit dipindai dan lolos: perangkat berpindah (pengantaran: Terdistribusi di sekolah; penjemputan: Tersedia di kantor).
     */
    public static function scan(DistributionAssignment $assignment, int $deviceId, ?string $photoPath = null, ?bool $locationOk = true, ?string $note = null): DistributionAssignmentUnit
    {
        return DB::transaction(function () use ($assignment, $deviceId, $photoPath, $locationOk, $note) {
            $assignment = self::locked($assignment);
            $unit = self::pendingUnit($assignment, $deviceId);
            $unit->forceFill(['status' => DistributionUnitStatus::Scanned, 'scanned_at' => now(), 'photo_path' => $photoPath, 'location_ok' => $locationOk, 'check_note' => $note])->save();

            $device = Device::query()->lockForUpdate()->findOrFail($deviceId);
            $device->forceFill($assignment->kind->isDelivery()
                ? ['status' => DeviceStatus::Distributed, 'school_id' => $assignment->school_id]
                // Unit Rusak/Perbaikan (termasuk dari laporan kendala) tetap pada statusnya dan hanya pindah ke kantor (AC-KR-03.4);
                // waktu tiba dicatat untuk Teknisi.
                : ['status' => $assignment->source_issue_id || in_array($device->status, [DeviceStatus::Damaged, DeviceStatus::Repair], true) ? $device->status : DeviceStatus::Available,
                    'school_id' => null,
                    'arrived_at_office_at' => in_array($device->status, [DeviceStatus::Damaged, DeviceStatus::Repair], true) ? now() : null])->save();
            Audit::record('distribution.unit_scanned', $assignment, null, ['Unit' => $device->asset_code, 'status' => $device->status->value]);
            if ($device->arrived_at_office_at !== null) {
                $ticket = RepairTicket::query()->where('device_id', $device->id)->whereIn('status', [RepairTicketStatus::Open, RepairTicketStatus::InProgress])->latest('id')->first();
                if ($ticket) {
                    $ticket->forceFill(['arrived_at_office_at' => $ticket->arrived_at_office_at ?? now()])->save();
                    Notifier::send(Recipients::technicians(), new EdukomNotification('repair_ticket.device_arrived', 'Perangkat sudah tiba di kantor', "{$ticket->number}: {$device->asset_code} sudah dijemput dan siap diperbaiki.", 'repair_ticket', $ticket->id));
                }
            }

            return $unit;
        });
    }

    /**
     * Unit ditolak saat pemindaian: status unit tidak berubah, Admin diberi tahu (AC-AD-32.2).
     */
    public static function rejectScan(DistributionAssignment $assignment, int $deviceId, string $reason): DistributionAssignmentUnit
    {
        return DB::transaction(function () use ($assignment, $deviceId, $reason) {
            $assignment = self::locked($assignment);
            $unit = self::pendingUnit($assignment, $deviceId);
            $unit->forceFill(['status' => DistributionUnitStatus::Rejected, 'check_note' => $reason, 'scanned_at' => now()])->save();

            Audit::record('distribution.unit_rejected', $assignment, null, ['Unit' => $unit->device->asset_code], $reason);
            self::notifyAdmins($assignment, 'distribution.unit_rejected', 'Unit ditolak saat pemindaian', "{$assignment->number}: unit {$unit->device->asset_code} ditolak. {$reason}");

            return $unit;
        });
    }

    public static function reportNotFound(DistributionAssignment $assignment, int $deviceId, ?string $note = null): DistributionAssignmentUnit
    {
        return DB::transaction(function () use ($assignment, $deviceId, $note) {
            $assignment = self::locked($assignment);
            $unit = self::pendingUnit($assignment, $deviceId);
            $unit->forceFill(['status' => DistributionUnitStatus::NotFound, 'not_found_at' => now(), 'check_note' => $note])->save();

            Audit::record('distribution.unit_not_found', $assignment, null, ['Unit' => $unit->device->asset_code], $note);
            self::notifyAdmins($assignment, 'distribution.unit_not_found', 'Unit tidak ditemukan', "{$assignment->number}: Kurir melaporkan unit {$unit->device->asset_code} tidak ditemukan. Konfirmasi bila benar-benar hilang.");

            return $unit;
        });
    }

    public static function complete(DistributionAssignment $assignment): DistributionAssignment
    {
        return DB::transaction(function () use ($assignment) {
            $assignment = self::locked($assignment);
            if ($assignment->status !== DistributionStatus::InProgress) {
                throw ApiException::conflict('Penugasan belum berjalan.', code: 'ASSIGNMENT_NOT_IN_PROGRESS');
            }
            if ($assignment->units()->where('status', DistributionUnitStatus::Pending)->exists()) {
                throw ApiException::conflict('Masih ada unit yang belum dipindai.', code: 'UNITS_PENDING');
            }

            $assignment->forceFill(['status' => DistributionStatus::Completed, 'completed_at' => now(), 'schedule_changed_at' => null])->save();
            $assignment = self::fresh($assignment);
            Audit::record('distribution.completed', $assignment, ['status' => 'in_progress'], ['status' => 'completed']);
            self::notifyAdmins($assignment, 'distribution.completed', 'Penugasan distribusi selesai', "{$assignment->number} ke {$assignment->school->name} selesai.");

            return $assignment;
        });
    }

    // --- Pemantauan Admin (AD-32) ---

    /**
     * Admin mengonfirmasi unit yang tidak ditemukan sebagai Hilang; sebelum itu status perangkat tidak berubah (AC-AD-32.3).
     */
    public static function confirmLost(DistributionAssignment $assignment, DistributionAssignmentUnit $unit, string $reason): DistributionAssignmentUnit
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan unit dinyatakan hilang.']]);
        }

        return DB::transaction(function () use ($assignment, $unit, $reason) {
            $assignment = DistributionAssignment::query()->findOrFail($assignment->id);
            $unit = $assignment->units()->lockForUpdate()->findOrFail($unit->id);

            if ($unit->status !== DistributionUnitStatus::NotFound || $unit->lost_confirmed_at !== null) {
                throw ApiException::conflict('Hanya unit yang dilaporkan tidak ditemukan dan belum dikonfirmasi yang dapat dinyatakan hilang.', code: 'UNIT_NOT_REPORTED_MISSING');
            }

            $unit->forceFill(['lost_confirmed_at' => now(), 'lost_reason' => $reason])->save();
            Devices::changeStatus($unit->device, DeviceStatus::Lost, $reason);
            Audit::record('distribution.unit_lost_confirmed', $assignment, null, ['Unit' => $unit->device->asset_code], $reason);

            return $unit;
        });
    }

    /**
     * Perkembangan penugasan: tiap unit beserta bukti, waktu, dan hasil pemeriksaan lokasi (AC-AD-32.1).
     */
    public static function detail(DistributionAssignment $assignment): DistributionAssignment
    {
        return self::fresh($assignment);
    }

    /**
     * Kurir aktif yang dapat ditunjuk (AC-AD-31.4).
     *
     * @return Collection<int, User>
     */
    public static function couriers(): Collection
    {
        return User::query()->where('role', Role::Kurir)->active()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @param  Collection<int, Meeting>  $meetings
     * @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable}
     */
    private static function window(Collection $meetings): array
    {
        if ($meetings->isEmpty()) {
            return [null, null];
        }

        $at = fn (Meeting $m, string $col) => CarbonImmutable::parse($m->date->toDateString().' '.$m->{$col}, config('app.timezone'));

        return [$meetings->map(fn ($m) => $at($m, 'starts_at'))->min(), $meetings->map(fn ($m) => $at($m, 'ends_at'))->max()];
    }

    /**
     * @return list<int>
     */
    private static function busyDeviceIds(?CarbonImmutable $start, ?CarbonImmutable $end, ?int $exceptAssignmentId, bool $pickup = false): array
    {
        return DistributionAssignmentUnit::query()
            ->where('status', '!=', DistributionUnitStatus::Removed)
            ->whereHas('assignment', function (Builder $a) use ($start, $end, $exceptAssignmentId, $pickup) {
                $a->whereIn('status', [DistributionStatus::Assigned, DistributionStatus::InProgress])
                    ->when($exceptAssignmentId, fn (Builder $q) => $q->where('id', '!=', $exceptAssignmentId));
                if ($pickup) {
                    $a->where('kind', DistributionKind::Pickup);
                } elseif ($start && $end) {
                    $a->where('kind', '!=', DistributionKind::Pickup)->where('window_starts_at', '<', $end)->where('window_ends_at', '>', $start);
                }
            })->pluck('device_id')->all();
    }

    private static function assertCourier(int $id): User
    {
        $user = User::query()->where('role', Role::Kurir)->active()->find($id);

        if (! $user) {
            throw ApiException::validation('Kurir tidak valid.', ['courier_id' => ['Pilih Kurir yang aktif.']]);
        }

        return $user;
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Meeting>
     */
    private static function assertMeetings(int $schoolId, array $ids): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $meetings = Meeting::query()->whereIn('id', $ids)->get();

        if ($ids === [] || $meetings->count() !== count($ids) || $meetings->contains(fn (Meeting $m) => $m->school_id !== $schoolId || $m->status !== MeetingStatus::Published)) {
            throw ApiException::validation('Pertemuan tidak valid.', ['meeting_ids' => ['Pilih Pertemuan terbit pada sekolah tujuan.']]);
        }

        return $meetings;
    }

    /**
     * @param  Collection<int, Meeting>  $meetings
     * @param  list<int>  $deviceIds
     */
    private static function assertDevices(DistributionKind $kind, int $schoolId, Collection $meetings, array $deviceIds, ?int $exceptId, bool $checkNeed = true): void
    {
        if ($deviceIds === []) {
            throw ApiException::validation('Pilih minimal satu unit perangkat.', ['device_ids' => ['Pilih minimal satu unit perangkat.']]);
        }

        $eligible = self::eligibleDevices($kind, $schoolId, $meetings->pluck('id')->all(), $exceptId)->pluck('id')->all();
        $bad = array_diff($deviceIds, $eligible);

        if ($bad !== []) {
            $codes = Device::query()->whereIn('id', $bad)->pluck('asset_code')->all();
            throw ApiException::validation('Ada unit yang tidak dapat dipilih.', ['device_ids' => [($kind->isDelivery()
                ? 'Unit harus berstatus Tersedia dan tidak dialokasikan pada waktu yang bertumpang tindih'
                : 'Unit harus sedang Terdistribusi di sekolah tujuan').': '.(implode(', ', $codes) ?: 'unit tidak dikenal').'.']]);
        }

        if ($checkNeed && $kind === DistributionKind::Delivery && self::needsEdukomLaptops($schoolId, $meetings)) {
            $need = max([0, ...array_values(ScheduleBoard::meetingNeeds($meetings))]);
            if (count($deviceIds) < $need) {
                throw ApiException::validation('Jumlah unit belum memenuhi kebutuhan.', ['device_ids' => ["Kebutuhan {$need} unit laptop untuk Pertemuan terpilih; baru dipilih ".count($deviceIds).'.']]);
            }
        }
    }

    /**
     * Kebutuhan laptop hanya berlaku bila sekolah memakai Laptop Edukom pada tahun ajaran Pertemuan.
     *
     * @param  Collection<int, Meeting>  $meetings
     */
    private static function needsEdukomLaptops(int $schoolId, Collection $meetings): bool
    {
        $year = $meetings->first()?->schedule?->academic_year;

        return $year !== null && School::query()->find($schoolId)?->deviceSourceFor($year) === DeviceSource::EdukomLaptop;
    }

    /**
     * Penugasan dari laporan kendala yang dikonfirmasi (AC-AD-31.7): pengantaran unit cadangan, atau penjemputan
     * unit yang dilaporkan (berstatus Perbaikan di sekolah tersebut).
     *
     * @param  list<int>  $deviceIds
     */
    private static function resolveIssue(?int $issueId, DistributionKind $kind, int $schoolId, array $deviceIds): ?DeviceIssueReport
    {
        if ($issueId === null) {
            return null;
        }

        $issue = DeviceIssueReport::query()->find($issueId);
        if (! $issue || $issue->status !== IssueReportStatus::Confirmed || $issue->school_id !== $schoolId || $kind === DistributionKind::Delivery) {
            throw ApiException::validation('Laporan kendala tidak dapat dipakai.', ['source_issue_id' => ['Pilih laporan kerusakan yang sudah dikonfirmasi pada sekolah yang sama, dengan jenis Pengantaran Cadangan atau Penjemputan.']]);
        }
        if ($kind === DistributionKind::Pickup && $deviceIds !== [$issue->device_id]) {
            throw ApiException::validation('Unit tidak sesuai.', ['device_ids' => ['Penjemputan dari laporan kendala hanya untuk unit yang dilaporkan.']]);
        }

        return $issue;
    }

    private static function assertActive(DistributionAssignment $assignment): void
    {
        if (! $assignment->status->isActive()) {
            throw ApiException::conflict('Penugasan sudah selesai atau dibatalkan.', code: 'ASSIGNMENT_CLOSED');
        }
    }

    private static function locked(DistributionAssignment $assignment): DistributionAssignment
    {
        return DistributionAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
    }

    private static function pendingUnit(DistributionAssignment $assignment, int $deviceId): DistributionAssignmentUnit
    {
        if ($assignment->status !== DistributionStatus::InProgress) {
            throw ApiException::conflict('Penugasan belum berjalan.', code: 'ASSIGNMENT_NOT_IN_PROGRESS');
        }

        $unit = $assignment->units()->where('device_id', $deviceId)->lockForUpdate()->first();
        if (! $unit || $unit->status !== DistributionUnitStatus::Pending) {
            throw ApiException::conflict('Unit tidak ada di penugasan ini atau sudah diproses.', code: 'UNIT_NOT_PENDING');
        }

        return $unit;
    }

    private static function fresh(DistributionAssignment $assignment): DistributionAssignment
    {
        return DistributionAssignment::query()->with(['school:id,name', 'courier:id,name', 'meetings.group:id,name', 'units.device.type:id,name'])->findOrFail($assignment->id);
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(DistributionAssignment $a): array
    {
        return [
            'Jenis' => $a->kind->label(), 'Sekolah' => $a->school->name, 'Kurir' => $a->courier->name,
            'Waktu' => $a->scheduled_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'), 'Catatan' => $a->note,
            'Pertemuan' => $a->meetings->pluck('id')->sort()->values()->all(),
            'Unit' => $a->units->where('status', '!=', DistributionUnitStatus::Removed)->map(fn ($u) => $u->device->asset_code)->sort()->values()->all(),
        ];
    }

    private static function notifyCourier(DistributionAssignment $assignment, string $event, string $title, string $message): void
    {
        Notifier::send($assignment->courier, new EdukomNotification($event, $title, $message, 'distribution_assignment', $assignment->id));
    }

    private static function notifyAdmins(DistributionAssignment $assignment, string $event, string $title, string $message): void
    {
        Notifier::send(Recipients::admins(), new EdukomNotification($event, $title, $message, 'distribution_assignment', $assignment->id, '/admin/distribusi'));
    }
}
