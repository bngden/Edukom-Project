<?php

namespace App\Domain\Reporting;

use App\Domain\Administration\AssessmentActivities;
use App\Domain\Audit\Audit;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Replacement\Replacements;
use App\Enums\NotHeldCategory;
use App\Enums\ReportStatus;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\MeetingReportDraft;
use App\Models\Tutor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Laporan Pertemuan dari sisi Tentor (TN-07): draf di server, validasi isian wajib, penanda Terlambat/Tanpa Presensi,
 * pengiriman berversi lewat MeetingReportReviews::submit. Laporan terkirim tidak dapat diubah kecuali Perlu Perbaikan.
 */
class TutorReports
{
    public const ATTENDANCE = ['present' => 'Hadir', 'permit' => 'Izin', 'sick' => 'Sakit', 'absent' => 'Alpa'];

    /**
     * Id siswa yang tidak hadir (izin/sakit/alpa) menurut isian kehadiran; siswa tanpa status dianggap belum diputuskan.
     *
     * @param  array<string, mixed>|null  $content
     * @return list<int>
     */
    public static function absentStudentIds(?array $content): array
    {
        return collect($content['attendance'] ?? [])->filter(fn ($v) => in_array($v, ['permit', 'sick', 'absent'], true))->keys()->map(fn ($k) => (int) $k)->values()->all();
    }

    public static function latest(Meeting $m, Tutor $tutor): ?MeetingReport
    {
        return MeetingReport::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->orderByDesc('version')->first();
    }

    private static function endsAt(Meeting $m): CarbonImmutable
    {
        return $m->date->toImmutable()->setTimeFromTimeString((string) $m->ends_at);
    }

    private static function deadline(Meeting $m): CarbonImmutable
    {
        return self::endsAt($m)->addHours((int) (app(PolicyParameters::class)->getOrNull('meeting_report_deadline_hours') ?? 48));
    }

    /** Laporan terkirim terkunci, kecuali berstatus Perlu Perbaikan. */
    public static function editable(Meeting $m, Tutor $tutor): bool
    {
        $r = self::latest($m, $tutor);

        return $r === null || $r->status === ReportStatus::NeedsRevision;
    }

    /**
     * Keadaan formulir: daftar siswa, draf, laporan terakhir + catatan Admin, riwayat versi, laporan rekan, keterangan presensi.
     *
     * @return array<string, mixed>
     */
    public static function form(Meeting $m, Tutor $tutor): array
    {
        $latest = self::latest($m, $tutor)?->load('review');
        $draft = MeetingReportDraft::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->first();
        $att = Attendance::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->first();
        $start = Replacements::startsAt($m);

        return [
            'meeting_id' => $m->id, 'date' => $m->date->toDateString(), 'starts_at' => substr((string) $m->starts_at, 0, 5), 'ends_at' => substr((string) $m->ends_at, 0, 5),
            'students' => AssessmentActivities::targetStudents($m)->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()->all(),
            'attendance_options' => self::ATTENDANCE,
            'not_held_categories' => collect(NotHeldCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
            'draft' => $draft?->content, 'draft_saved_at' => $draft?->saved_at->toIso8601String(),
            'editable' => self::editable($m, $tutor),
            'can_fill_held' => now()->gte($start), 'can_submit_held' => now()->gte(self::endsAt($m)), 'can_fill_not_held' => now()->gte($m->date->toImmutable()->startOfDay()),
            'deadline_at' => self::deadline($m)->toIso8601String(), 'late' => now()->gt(self::deadline($m)),
            'tutor_attendance' => $att === null ? null : ['check_in_at' => $att->check_in_at?->toIso8601String(), 'check_out_at' => $att->check_out_at?->toIso8601String(), 'status_label' => $att->status->label()],
            'no_attendance' => $att?->check_in_at === null,
            'latest' => $latest === null ? null : self::summary($latest) + ['note' => $latest->status === ReportStatus::NeedsRevision ? ($latest->review?->note ?? $latest->reopen_reason) : null, 'snapshot' => $latest->snapshot],
            'history' => MeetingReport::query()->with('review')->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->orderByDesc('version')->get()
                ->map(fn ($r) => self::summary($r) + ['note' => $r->review?->note ?? $r->reopen_reason])->all(),
            'absent_student_ids' => $absent = self::absentStudentIds($draft?->content ?? $latest?->snapshot),
            'missing_required' => AssessmentActivities::missingRequired($m, $tutor->id, $absent),
            'peers' => MeetingReport::query()->with('tutor:id,name')->where('meeting_id', $m->id)->where('tutor_id', '!=', $tutor->id)->orderByDesc('version')->get()->unique('tutor_id')
                ->map(fn ($r) => ['tutor' => $r->tutor->name] + self::summary($r) + ['material' => $r->snapshot['material'] ?? null, 'journal' => $r->snapshot['journal'] ?? null])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function summary(MeetingReport $r): array
    {
        return ['version' => $r->version, 'status' => $r->status->value, 'status_label' => $r->status->label(), 'result' => $r->result, 'late' => $r->is_late, 'no_attendance' => $r->no_attendance, 'submitted_at' => $r->submitted_at->toIso8601String()];
    }

    /**
     * Simpan draf di server (autosave). Isian longgar; validasi lengkap saat kirim.
     *
     * @param  array<string, mixed>  $content
     */
    public static function saveDraft(Meeting $m, Tutor $tutor, array $content): MeetingReportDraft
    {
        if (! self::editable($m, $tutor)) {
            throw ApiException::locked('Laporan sudah dikirim dan tidak dapat diubah.');
        }

        return MeetingReportDraft::query()->updateOrCreate(['meeting_id' => $m->id, 'tutor_id' => $tutor->id], ['content' => self::clean($content), 'saved_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $c
     * @return array<string, mixed>
     */
    private static function clean(array $c): array
    {
        return [
            'result' => $c['result'] ?? null, 'not_held_category' => $c['not_held_category'] ?? null, 'not_held_reason' => isset($c['not_held_reason']) ? trim((string) $c['not_held_reason']) : null,
            'attendance' => collect($c['attendance'] ?? [])->mapWithKeys(fn ($v, $k) => [(string) $k => (string) $v])->all(),
            'material' => isset($c['material']) ? trim((string) $c['material']) : null, 'journal' => isset($c['journal']) ? trim((string) $c['journal']) : null,
        ];
    }

    /**
     * Kirim laporan sebagai versi baru. Mengembalikan 422 berisi daftar isian wajib yang kosong.
     *
     * @param  array<string, mixed>  $input
     */
    public static function submit(Meeting $m, Tutor $tutor, array $input, bool $confirmAllAbsent = false): MeetingReport
    {
        $c = self::clean($input);
        $missing = [];

        if (! in_array($c['result'], ['held', 'not_held'], true)) {
            throw ApiException::validation('Hasil pelaksanaan wajib diisi.', ['result' => ['Pilih Terlaksana atau Tidak Terlaksana.']]);
        }

        if ($c['result'] === 'held') {
            if (now()->lt(self::endsAt($m))) {
                throw ApiException::conflict('Laporan Terlaksana baru dapat dikirim setelah Pertemuan selesai pukul '.self::endsAt($m)->format('H:i').'.', [], 'REPORT_TOO_EARLY');
            }
            $students = AssessmentActivities::targetStudents($m)->pluck('id')->map(fn ($i) => (string) $i);
            $given = collect($c['attendance']);
            $unfilled = $students->reject(fn ($id) => in_array($given->get($id), array_keys(self::ATTENDANCE), true));

            if ($students->isEmpty()) {
                $missing['attendance'] = 'Kelompok belum memiliki anggota aktif pada tanggal ini.';
            } elseif ($unfilled->isNotEmpty()) {
                $missing['attendance'] = $unfilled->count().' siswa belum diberi status kehadiran.';
            }
            if ($given->keys()->diff($students)->isNotEmpty()) {
                $missing['attendance'] = 'Ada siswa yang bukan anggota kelompok pada tanggal Pertemuan.';
            }
            foreach (['material' => 'Materi yang disampaikan wajib diisi.', 'journal' => 'Jurnal kegiatan wajib diisi.'] as $k => $msg) {
                if (blank($c[$k])) {
                    $missing[$k] = $msg;
                }
            }
            $required = AssessmentActivities::missingRequired($m, $tutor->id, self::absentStudentIds($c));
            if ($required !== []) {
                $missing['assessment'] = collect($required)->map(fn ($a) => $a['name'].' ('.$a['missing_students'].' siswa belum dinilai)')->join('; ');
            }
        } else {
            if (now()->lt($m->date->toImmutable()->startOfDay())) {
                throw ApiException::conflict('Laporan Tidak Terlaksana baru dapat dikirim mulai tanggal Pertemuan.', [], 'REPORT_TOO_EARLY');
            }
            if (NotHeldCategory::tryFrom((string) $c['not_held_category']) === null) {
                $missing['not_held_category'] = 'Kategori penyebab wajib dipilih.';
            }
            if (blank($c['not_held_reason'])) {
                $missing['not_held_reason'] = 'Uraian penyebab wajib diisi.';
            }
        }

        if ($missing !== []) {
            throw ApiException::validation('Masih ada isian wajib yang kosong.', collect($missing)->map(fn ($v) => [$v])->all());
        }

        if ($c['result'] === 'held' && collect($c['attendance'])->every(fn ($s) => $s === 'absent') && ! $confirmAllAbsent) {
            throw ApiException::conflict('Seluruh siswa Alpa. Bila Pertemuan tidak berlangsung, pilih Tidak Terlaksana. Kirim ulang dengan konfirmasi bila memang Terlaksana.', [], 'ALL_ABSENT_CONFIRM');
        }

        return DB::transaction(function () use ($m, $tutor, $c) {
            Meeting::query()->whereKey($m->id)->lockForUpdate()->first();

            if (! self::editable($m, $tutor)) {
                throw ApiException::locked('Laporan sudah dikirim dan tidak dapat diubah.');
            }

            $att = Attendance::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->first();
            $flags = ['late' => now()->gt(self::deadline($m)), 'no_attendance' => $att?->check_in_at === null];
            $report = MeetingReportReviews::submit($m, $tutor, $c + [
                'flags' => $flags,
                'tutor_attendance' => $att === null ? null : ['check_in_at' => $att->check_in_at?->toIso8601String(), 'check_out_at' => $att->check_out_at?->toIso8601String(), 'status' => $att->status->value],
            ]);
            MeetingReportDraft::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->delete();
            Audit::record('meeting_report.submitted', $report, null, ['Pertemuan' => $m->id, 'Versi' => $report->version, 'Hasil' => $c['result'] === 'held' ? 'Terlaksana' : 'Tidak Terlaksana', 'Terlambat' => $flags['late'] ? 'Ya' : 'Tidak', 'Tanpa Presensi' => $flags['no_attendance'] ? 'Ya' : 'Tidak']);

            return $report;
        });
    }
}
