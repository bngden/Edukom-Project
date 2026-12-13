<?php

namespace App\Domain\Reporting;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Policy\PolicyParameters;
use App\Enums\MeetingStatus;
use App\Enums\NotHeldCategory;
use App\Enums\ReportStatus;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\MeetingNotHeld;
use App\Models\MeetingReport;
use App\Models\MeetingReportReview;
use App\Models\MeetingTutor;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Verifikasi laporan Pertemuan (AD-14). Satu laporan per tentor per Pertemuan; verifikasi tidak mengesahkan presensi
 * maupun honorarium (AC-AD-14.6) dan hanya menyentuh tabel laporan.
 */
class MeetingReportReviews
{
    public const CRITERIA = [
        'Jadwal dan tentor sesuai penugasan',
        'Hasil pelaksanaan terisi',
        'Absensi siswa lengkap',
        'Materi dan jurnal kegiatan terisi',
        'Nilai atau portofolio terisi bila diwajibkan',
        'Keterangan presensi tentor sesuai',
    ];

    public static function criteriaVersion(): string
    {
        return substr(sha1(json_encode(self::CRITERIA)), 0, 12);
    }

    /**
     * @param  array{school_id?: ?int, tutor_id?: ?int, status?: ?string}  $filters
     * @return Builder<MeetingReport>
     */
    public static function queue(array $filters = []): Builder
    {
        $status = $filters['status'] ?? ReportStatus::Submitted->value;

        return MeetingReport::query()
            ->with(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'tutor:id,name', 'review.reviewer:id,name'])
            ->whereIn('id', MeetingReport::query()->selectRaw('MAX(id)')->groupBy('meeting_id', 'tutor_id'))
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->when(filled($filters['tutor_id'] ?? null), fn (Builder $q) => $q->where('tutor_id', $filters['tutor_id']))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->whereHas('meeting', fn ($m) => $m->where('school_id', $filters['school_id'])))
            ->orderBy('submitted_at')->orderBy('id');
    }

    /**
     * Catat laporan yang dikirim tentor (TN-07). `$content` dibekukan sebagai isi laporan saat dikirim.
     *
     * @param  array<string, mixed>  $content  hasil pelaksanaan, absensi, materi, jurnal, penilaian, keterangan presensi
     */
    public static function submit(Meeting $meeting, Tutor $tutor, array $content): MeetingReport
    {
        return DB::transaction(function () use ($meeting, $tutor, $content) {
            $meeting = Meeting::query()->lockForUpdate()->findOrFail($meeting->id);
            $version = (int) MeetingReport::query()->where('meeting_id', $meeting->id)->where('tutor_id', $tutor->id)->max('version') + 1;

            return MeetingReport::query()->create([
                'meeting_id' => $meeting->id, 'tutor_id' => $tutor->id, 'version' => $version, 'status' => ReportStatus::Submitted, 'submitted_at' => now(),
                'result' => $content['result'] ?? null, 'is_late' => (bool) ($content['flags']['late'] ?? false), 'no_attendance' => (bool) ($content['flags']['no_attendance'] ?? false),
                'snapshot' => $content + ['schedule' => ['date' => $meeting->date->toDateString(), 'starts_at' => substr((string) $meeting->starts_at, 0, 5), 'ends_at' => substr((string) $meeting->ends_at, 0, 5), 'school_id' => $meeting->school_id, 'program_id' => $meeting->program_id, 'learning_group_id' => $meeting->learning_group_id]],
            ]);
        });
    }

    /**
     * Perbedaan antara jadwal saat dikirim dan data Pertemuan saat ini; hanya informasi (AC-AD-14.1).
     *
     * @return list<string>
     */
    public static function differences(MeetingReport $report): array
    {
        $then = $report->snapshot['schedule'] ?? [];
        $m = $report->meeting;
        $now = ['date' => $m->date->toDateString(), 'starts_at' => substr((string) $m->starts_at, 0, 5), 'ends_at' => substr((string) $m->ends_at, 0, 5), 'school_id' => $m->school_id, 'program_id' => $m->program_id, 'learning_group_id' => $m->learning_group_id];
        $labels = ['date' => 'Tanggal', 'starts_at' => 'Jam mulai', 'ends_at' => 'Jam selesai', 'school_id' => 'Sekolah', 'program_id' => 'Program', 'learning_group_id' => 'Kelompok'];
        $out = [];
        foreach ($labels as $k => $label) {
            if (array_key_exists($k, $then) && $then[$k] != $now[$k]) {
                $out[] = "{$label} saat dikirim: {$then[$k]}; saat ini: {$now[$k]}";
            }
        }
        if (! MeetingTutor::query()->where('meeting_id', $m->id)->where('tutor_id', $report->tutor_id)->where('is_valid_assignment', true)->exists()) {
            $out[] = 'Tentor tidak lagi menjadi penugasan sah pada Pertemuan ini';
        }

        return $out;
    }

    /**
     * @param  list<array{criterion: string, met: bool}>  $results
     */
    public static function decide(MeetingReport $report, array $results, ?string $note): MeetingReport
    {
        return DB::transaction(function () use ($report, $results, $note) {
            $report = MeetingReport::query()->lockForUpdate()->findOrFail($report->id);

            $latest = (int) MeetingReport::query()->where('meeting_id', $report->meeting_id)->where('tutor_id', $report->tutor_id)->max('version');
            if ($report->version !== $latest) {
                throw ApiException::conflict("Hanya laporan versi terbaru (v{$latest}) yang dapat diperiksa.", [], 'NOT_LATEST_VERSION');
            }
            if ($report->status === ReportStatus::Verified) {
                throw ApiException::conflict('Laporan sudah terverifikasi dan tidak dapat diubah Admin; pembukaan kembali hanya oleh Owner.', [], 'REPORT_LOCKED');
            }
            if ($report->status !== ReportStatus::Submitted) {
                $r = MeetingReportReview::query()->with('reviewer:id,name')->where('meeting_report_id', $report->id)->first();
                throw ApiException::conflict('Laporan sudah diputuskan'.($r ? ' oleh '.$r->reviewer?->name : '').': '.$report->status->label().'.', [], 'ALREADY_REVIEWED');
            }

            $by = [];
            foreach ($results as $row) {
                $by[(string) $row['criterion']] = (bool) $row['met'];
            }
            if (array_diff(self::CRITERIA, array_keys($by)) !== [] || array_diff(array_keys($by), self::CRITERIA) !== []) {
                throw ApiException::validation('Hasil harus mencakup setiap kriteria.', ['results' => ['Beri hasil Terpenuhi atau Tidak Terpenuhi untuk semua kriteria.']]);
            }

            $ok = ! in_array(false, $by, true);
            $note = $note === null ? null : trim($note);
            if (! $ok && ($note === null || $note === '')) {
                throw ApiException::validation('Catatan wajib diisi.', ['note' => ['Tulis catatan perbaikan untuk tentor.']]);
            }

            MeetingReportReview::query()->create([
                'meeting_report_id' => $report->id, 'reviewer_id' => auth()->id(), 'decision' => $ok ? 'verified' : 'needs_revision',
                'results' => collect(self::CRITERIA)->map(fn ($c) => ['criterion' => $c, 'met' => $by[$c]])->all(),
                'note' => $note, 'report_version' => $report->version, 'criteria_version' => self::criteriaVersion(), 'reviewed_at' => now(),
            ]);
            $report->forceFill(['status' => $ok ? ReportStatus::Verified : ReportStatus::NeedsRevision])->save();

            Audit::record('meeting_report.reviewed', $report, ['Status' => ReportStatus::Submitted->label()], ['Status' => $report->status->label(), 'Versi' => $report->version], $note);

            $report->load(['tutor.user', 'meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'review.reviewer:id,name']);
            if ($report->tutor?->user) {
                Notifier::send($report->tutor->user, new EdukomNotification('meeting_report.reviewed', $ok ? 'Laporan terverifikasi' : 'Laporan perlu perbaikan',
                    'Laporan Pertemuan '.$report->meeting->date->format('d/m/Y').': '.($ok ? 'Terverifikasi.' : $note), 'meeting_report', $report->id));
            }

            return $report;
        });
    }

    /**
     * Pertemuan Terbit yang lewat tenggat laporan tanpa laporan terkirim dan belum dicatat Tidak Terlaksana (AC-AD-14.5).
     *
     * @return list<array{meeting_id: int, tutor_id: int, tutor: string, date: string, school: string}>
     */
    public static function overdue(): array
    {
        $hours = (int) (app(PolicyParameters::class)->getOrNull('meeting_report_deadline_hours') ?? 48);
        $now = CarbonImmutable::now();

        return MeetingTutor::query()->where('is_valid_assignment', true)->with(['tutor:id,name', 'meeting.school:id,name'])
            ->whereHas('meeting', fn ($m) => $m->where('status', MeetingStatus::Published)->whereDate('date', '<=', $now->subHours($hours)->toDateString()))
            ->get()
            ->filter(fn (MeetingTutor $mt) => $mt->meeting->date->setTimeFromTimeString((string) $mt->meeting->ends_at)->addHours($hours)->lte($now))
            ->reject(fn (MeetingTutor $mt) => MeetingReport::query()->where('meeting_id', $mt->meeting_id)->where('tutor_id', $mt->tutor_id)->exists()
                || MeetingNotHeld::query()->where('meeting_id', $mt->meeting_id)->where('tutor_id', $mt->tutor_id)->exists())
            ->map(fn (MeetingTutor $mt) => ['meeting_id' => $mt->meeting_id, 'tutor_id' => $mt->tutor_id, 'tutor' => $mt->tutor->name, 'date' => $mt->meeting->date->toDateString(), 'school' => $mt->meeting->school->name])
            ->sortBy('date')->values()->all();
    }

    public static function markNotHeld(Meeting $meeting, Tutor $tutor, NotHeldCategory $category, string $reason): MeetingNotHeld
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan.']]);
        }

        return DB::transaction(function () use ($meeting, $tutor, $category, $reason) {
            $meeting = Meeting::query()->lockForUpdate()->findOrFail($meeting->id);
            if (! MeetingTutor::query()->where('meeting_id', $meeting->id)->where('tutor_id', $tutor->id)->where('is_valid_assignment', true)->exists()) {
                throw ApiException::validation('Tentor bukan penugasan sah Pertemuan ini.', ['tutor_id' => ['Pilih tentor yang bertugas pada Pertemuan ini.']]);
            }
            if (! collect(self::overdue())->contains(fn ($o) => $o['meeting_id'] === $meeting->id && $o['tutor_id'] === $tutor->id)) {
                throw ApiException::conflict('Pencatatan hanya untuk laporan yang belum dikirim setelah tenggat.', [], 'REPORT_NOT_OVERDUE');
            }

            $row = MeetingNotHeld::query()->create(['meeting_id' => $meeting->id, 'tutor_id' => $tutor->id, 'category' => $category, 'reason' => $reason, 'recorded_by' => auth()->id(), 'recorded_at' => now()]);
            Audit::record('meeting_report.not_held', $meeting, null, ['Tentor' => $tutor->name, 'Kategori' => $category->label()], $reason);

            return $row;
        });
    }
}
