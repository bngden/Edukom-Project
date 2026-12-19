<?php

namespace App\Domain\Inventory;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Policy\PolicyParameters;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\IssueReportStatus;
use App\Enums\RepairTicketStatus;
use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DeviceReferenceItem;
use App\Models\RepairTicket;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Laporan kendala perangkat dan tiket perbaikan (AD-33).
 *
 * Saat dilaporkan perangkat menjadi Rusak (hanya untuk kategori kerusakan); ditolak atau ditutup bukan kerusakan memulihkan status semula;
 * dikonfirmasi rusak menjadi Perbaikan dan membuat tiket untuk Teknisi (modul Teknisi belum ada: `proposeUnrepairable`
 * dipakai kelak). Dipakai Admin; Tentor dan Kurir akan memakai `report` yang sama.
 */
class DeviceIssues
{
    private const DIR = 'device-issues';

    /**
     * @param  array{status?: ?string, school_id?: ?int, from?: ?string, to?: ?string, priority?: ?bool}  $filters
     * @return Builder<DeviceIssueReport>
     */
    public static function query(array $filters = []): Builder
    {
        return DeviceIssueReport::query()
            ->with(['device:id,asset_code,device_type_id,status', 'device.type:id,name', 'school:id,name', 'reporter:id,name', 'category:id,name,is_damage', 'ticket'])
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $filters['school_id']))
            ->when(filled($filters['from'] ?? null), fn (Builder $q) => $q->whereDate('reported_at', '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null), fn (Builder $q) => $q->whereDate('reported_at', '<=', $filters['to']))
            ->when(! empty($filters['priority']), fn (Builder $q) => $q->where('status', IssueReportStatus::Submitted)->where('reported_at', '<=', self::deadlineCutoff()))
            ->orderByRaw("status = 'submitted' desc")->orderBy('reported_at');
    }

    /**
     * Laporan belum diverifikasi melewati batas hari kerja (Senin–Jumat; hari libur nasional belum dihitung) (AC-AD-33.1).
     */
    public static function isOverdue(DeviceIssueReport $report): bool
    {
        return $report->status === IssueReportStatus::Submitted && $report->reported_at->lte(self::deadlineCutoff());
    }

    /**
     * @param  array{device_id: int, category_id: int, description: string}  $data
     */
    public static function report(array $data, ?UploadedFile $photo = null, ?User $reporter = null): DeviceIssueReport
    {
        $reporter ??= auth()->user();

        // Kirim ulang dengan token yang sama (sinyal putus, antrean luring) mengembalikan laporan semula (REL-04).
        $token = $data['client_token'] ?? null;
        if ($token && $existing = DeviceIssueReport::query()->where('client_token', $token)->where('reporter_id', $reporter->id)->first()) {
            return self::fresh($existing);
        }

        $path = $photo?->store(self::DIR);
        if ($path) {
            DB::afterRollBack(fn () => Storage::delete($path));
        }

        return DB::transaction(function () use ($data, $path, $reporter, $token) {
            $device = Device::query()->lockForUpdate()->findOrFail($data['device_id']);
            if ($token && $dup = DeviceIssueReport::query()->where('client_token', $token)->where('reporter_id', $reporter->id)->first()) {
                if ($path) {
                    Storage::delete($path);
                }

                return self::fresh($dup);
            }
            $category = DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::IssueCategory->value)->where('is_active', true)->find($data['category_id']);

            if (! $category) {
                throw ApiException::validation('Kategori tidak valid.', ['category_id' => ['Pilih kategori kendala yang aktif.']]);
            }
            if (! in_array($device->status, [DeviceStatus::Available, DeviceStatus::Distributed], true)) {
                throw ApiException::conflict('Perangkat berstatus '.$device->status->label().' sehingga tidak dapat dilaporkan lagi.', ['device_id' => ['Hanya perangkat Tersedia atau Terdistribusi yang dapat dilaporkan.']], 'DEVICE_NOT_REPORTABLE');
            }

            $report = new DeviceIssueReport;
            $report->forceFill([
                'number' => 'TMP-'.bin2hex(random_bytes(6)), 'device_id' => $device->id, 'school_id' => $device->school_id, 'reporter_id' => $reporter->id,
                'reporter_role' => $reporter->role->value, 'category_id' => $category->id, 'description' => trim($data['description']), 'photo_path' => $path,
                'status' => IssueReportStatus::Submitted, 'previous_device_status' => $device->status, 'reported_at' => now(),
                'client_token' => $token, 'client_created_at' => $data['client_created_at'] ?? null, 'distribution_assignment_unit_id' => $data['assignment_unit_id'] ?? null,
            ])->save();
            $report->forceFill(['number' => sprintf('LKP-%06d', $report->id)])->save();

            // Hanya kategori kerusakan yang menandai perangkat Rusak; kendala lain tidak mengubah status (AC-TN-18.3).
            if ($category->is_damage) {
                $device->forceFill(['status' => DeviceStatus::Damaged])->save();
            }
            self::event($report, 'reported', $device->status, null);
            Audit::record('device_issue.reported', $report, null, ['Perangkat' => $device->asset_code, 'Kategori' => $category->name]);
            Notifier::send(Recipients::admins(), new EdukomNotification('device_issue.reported', 'Laporan kendala perangkat', "{$device->asset_code}: {$category->name}. Verifikasi laporan {$report->number}.", 'device_issue_report', $report->id, '/admin/laporan-kendala'));

            return self::fresh($report);
        });
    }

    /**
     * Tolak laporan tidak valid; status perangkat dipulihkan (AC-AD-33.2).
     */
    public static function reject(DeviceIssueReport $report, string $reason): DeviceIssueReport
    {
        return self::decide($report, 'rejected', $reason, IssueReportStatus::Rejected, 'Laporan ditolak', 'ditolak');
    }

    /**
     * Tutup laporan bukan kerusakan dengan catatan tindak lanjut (AC-AD-33.4). Status perangkat dipulihkan.
     */
    public static function closeNonDamage(DeviceIssueReport $report, string $note): DeviceIssueReport
    {
        return self::decide($report, 'closed', $note, IssueReportStatus::Closed, 'Laporan ditutup', 'ditutup');
    }

    /**
     * Konfirmasi kerusakan: perangkat Perbaikan dan tiket untuk Teknisi (AC-AD-33.3).
     */
    public static function confirmDamage(DeviceIssueReport $report, ?string $note = null): DeviceIssueReport
    {
        return DB::transaction(function () use ($report, $note) {
            $report = self::lockedSubmitted($report);
            $device = Device::query()->lockForUpdate()->findOrFail($report->device_id);

            $report->forceFill(['status' => IssueReportStatus::Confirmed, 'verified_by' => auth()->id(), 'verified_at' => now(), 'decision_note' => $note])->save();
            $device->forceFill(['status' => DeviceStatus::Repair])->save();

            // Satu tiket aktif per perangkat (AC-TK-02.4); indeks unik `active_device_id` menjadi pengaman terakhir.
            if (RepairTicket::query()->where('device_id', $device->id)->whereNotNull('active_device_id')->exists()) {
                throw ApiException::conflict('Perangkat ini masih memiliki tiket perbaikan yang aktif.', [], 'ACTIVE_TICKET_EXISTS');
            }
            $ticket = new RepairTicket;
            // Perangkat yang sudah di kantor dianggap tiba saat tiket dibentuk; yang masih di sekolah diisi saat dijemput Kurir (TK-02.3).
            $ticket->forceFill(['number' => 'TMP-'.bin2hex(random_bytes(6)), 'device_issue_report_id' => $report->id, 'device_id' => $device->id, 'status' => RepairTicketStatus::Open,
                'arrived_at_office_at' => $device->school_id === null ? now() : null])->save();
            $ticket->forceFill(['number' => sprintf('RPR-%06d', $ticket->id)])->save();
            $ticket->recordChange(null, RepairTicketStatus::Open);

            self::event($report, 'confirmed', DeviceStatus::Repair, $note);
            Audit::record('device_issue.confirmed', $report, ['status' => 'submitted'], ['status' => 'confirmed', 'Tiket' => $ticket->number], $note);
            self::notifyReporter($report, 'Laporan kendala dikonfirmasi', "Laporan {$report->number} dikonfirmasi sebagai kerusakan dan diteruskan ke Teknisi.");
            $technicians = Recipients::technicians();
            if ($technicians->isNotEmpty()) {
                Notifier::send($technicians, new EdukomNotification('repair_ticket.created', 'Tiket perbaikan baru', "{$ticket->number}: {$device->asset_code}.", 'repair_ticket', $ticket->id));
            }

            return self::fresh($report);
        });
    }

    /**
     * Teknisi mengajukan tiket Tidak Dapat Diperbaiki (dipanggil modul Teknisi; Admin diberi tahu).
     */
    public static function proposeUnrepairable(RepairTicket $ticket, string $note): RepairTicket
    {
        return DB::transaction(function () use ($ticket, $note) {
            $ticket = RepairTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            if (! in_array($ticket->status, [RepairTicketStatus::Open, RepairTicketStatus::InProgress], true)) {
                throw ApiException::conflict('Tiket tidak dapat diajukan lagi.', [], 'TICKET_NOT_OPEN');
            }

            $from = $ticket->status;
            $ticket->forceFill(['status' => RepairTicketStatus::UnrepairableProposed, 'technician_note' => $note, 'proposed_at' => now()])->save();
            $ticket->recordChange($from, RepairTicketStatus::UnrepairableProposed, $note);
            Audit::record('repair_ticket.unrepairable_proposed', $ticket, null, ['status' => $ticket->status->value], $note);
            Notifier::send(Recipients::admins(), new EdukomNotification('repair_ticket.unrepairable_proposed', 'Tiket diajukan Tidak Dapat Diperbaiki', "{$ticket->number}: {$note}", 'repair_ticket', $ticket->id, '/admin/laporan-kendala'));

            return $ticket;
        });
    }

    /**
     * Konfirmasi Tidak Dapat Diperbaiki: perangkat Nonaktif (AC-AD-33.5).
     */
    public static function confirmUnrepairable(RepairTicket $ticket): RepairTicket
    {
        return DB::transaction(function () use ($ticket) {
            $ticket = RepairTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            if ($ticket->status !== RepairTicketStatus::UnrepairableProposed) {
                throw ApiException::conflict('Tiket belum diajukan Teknisi sebagai Tidak Dapat Diperbaiki.', [], 'TICKET_NOT_PROPOSED');
            }

            $ticket->forceFill(['status' => RepairTicketStatus::Unrepairable, 'decided_at' => now()])->save();
            $ticket->recordChange(RepairTicketStatus::UnrepairableProposed, RepairTicketStatus::Unrepairable);
            Devices::deactivate($ticket->device);
            $report = $ticket->report;
            Notifier::send(Recipients::technicians(), new EdukomNotification('repair_ticket.unrepairable_decided', 'Pengajuan Tidak Dapat Diperbaiki disetujui', "{$ticket->number}: perangkat {$ticket->device->asset_code} dinonaktifkan oleh Admin.", 'repair_ticket', $ticket->id));
            self::event($report, 'unrepairable', DeviceStatus::Inactive, $ticket->technician_note);
            Audit::record('repair_ticket.unrepairable_confirmed', $ticket, ['status' => 'unrepairable_proposed'], ['status' => 'unrepairable', 'Perangkat' => 'nonaktif']);

            return $ticket;
        });
    }

    /**
     * Perbaikan selesai: laporan kendala ditutup dan pelapor diberi tahu (AC-TK-03.1). Dipanggil `RepairTickets::complete` di dalam transaksinya.
     */
    public static function closeAfterRepair(RepairTicket $ticket): void
    {
        $report = DeviceIssueReport::query()->lockForUpdate()->findOrFail($ticket->device_issue_report_id);
        $before = $report->status;
        $report->forceFill(['status' => IssueReportStatus::Closed])->save();
        self::event($report, 'closed', DeviceStatus::Available, 'Perbaikan selesai.');
        Audit::record('device_issue.closed', $report, ['status' => $before->value], ['status' => IssueReportStatus::Closed->value], 'Perbaikan selesai');
        self::notifyReporter($report, 'Laporan selesai ditangani', "Laporan {$report->number} selesai ditangani. Perangkat {$ticket->device->asset_code} sudah diperbaiki.");
    }

    /**
     * Detail dengan keterkaitan penugasan, tiket, dan riwayat status (AC-AD-33.6).
     */
    public static function detail(DeviceIssueReport $report): DeviceIssueReport
    {
        return self::fresh($report);
    }

    public static function photo(DeviceIssueReport $report): ?string
    {
        return $report->photo_path && Storage::exists($report->photo_path) ? $report->photo_path : null;
    }

    private static function decide(DeviceIssueReport $report, string $event, string $note, IssueReportStatus $status, string $title, string $verb): DeviceIssueReport
    {
        $note = trim($note);
        if ($note === '') {
            throw ApiException::validation('Catatan wajib diisi.', ['reason' => ['Tulis alasan atau catatan tindak lanjut.']]);
        }

        return DB::transaction(function () use ($report, $event, $note, $status, $title, $verb) {
            $report = self::lockedSubmitted($report);
            $device = Device::query()->lockForUpdate()->findOrFail($report->device_id);

            $report->forceFill(['status' => $status, 'verified_by' => auth()->id(), 'verified_at' => now(), 'decision_note' => $note])->save();
            if ($device->status === DeviceStatus::Damaged) {
                $device->forceFill(['status' => $report->previous_device_status])->save();
            }

            self::event($report, $event, $report->previous_device_status, $note);
            Audit::record("device_issue.{$event}", $report, ['status' => 'submitted'], ['status' => $status->value, 'Perangkat' => $report->previous_device_status->label()], $note);
            self::notifyReporter($report, $title, "Laporan {$report->number} {$verb}. {$note}");

            return self::fresh($report);
        });
    }

    private static function lockedSubmitted(DeviceIssueReport $report): DeviceIssueReport
    {
        $report = DeviceIssueReport::query()->lockForUpdate()->findOrFail($report->id);

        if ($report->status !== IssueReportStatus::Submitted) {
            throw ApiException::conflict('Laporan sudah diputuskan.', [], 'REPORT_ALREADY_DECIDED');
        }

        return $report;
    }

    private static function deadlineCutoff(): CarbonImmutable
    {
        $days = (int) (app(PolicyParameters::class)->getOrNull('damage_report_verification_workdays') ?? 2);
        $cutoff = CarbonImmutable::now();

        for ($left = $days; $left > 0;) {
            $cutoff = $cutoff->subDay();
            if (! $cutoff->isWeekend()) {
                $left--;
            }
        }

        return $cutoff;
    }

    private static function event(DeviceIssueReport $report, string $event, ?DeviceStatus $status, ?string $note): void
    {
        $report->events()->create(['event' => $event, 'device_status' => $status?->value, 'note' => $note, 'user_id' => auth()->id(), 'occurred_at' => now()]);
    }

    private static function notifyReporter(DeviceIssueReport $report, string $title, string $message): void
    {
        if ($report->reporter && $report->reporter_id !== auth()->id()) {
            Notifier::send($report->reporter, new EdukomNotification('device_issue.decided', $title, $message, 'device_issue_report', $report->id));
        }
    }

    private static function fresh(DeviceIssueReport $report): DeviceIssueReport
    {
        return DeviceIssueReport::query()->with(['device.type:id,name', 'school:id,name', 'reporter:id,name', 'category:id,name,is_damage', 'ticket', 'events', 'assignments:id,number,kind,status,source_issue_id'])->findOrFail($report->id);
    }
}
