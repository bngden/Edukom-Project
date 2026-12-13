<?php

namespace App\Domain\Tutor;

use App\Domain\Administration\AssessmentActivities;
use App\Domain\Audit\Audit;
use App\Domain\Files\FileRules;
use App\Domain\Reporting\TutorReports;
use App\Enums\ReportStatus;
use App\Exceptions\ApiException;
use App\Models\AssessmentActivity;
use App\Models\AssessmentEntry;
use App\Models\AssessmentEntryChange;
use App\Models\Meeting;
use App\Models\Tutor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Nilai dan portofolio siswa oleh Tentor (TN-06). Satu catatan per tentor, sehingga dua tentor pada satu Pertemuan terpisah.
 * Setelah laporan dikirim, perubahan wajib beralasan; setelah terverifikasi terkunci.
 */
class TutorAssessments
{
    public const MIN = 0;

    public const MAX = 100;

    /** @return array<string, mixed> */
    public static function show(Meeting $m, Tutor $tutor): array
    {
        $students = AssessmentActivities::targetStudents($m);
        $entries = AssessmentEntry::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->get()->groupBy('assessment_activity_id');
        $state = self::state($m, $tutor);

        return [
            'range' => ['min' => self::MIN, 'max' => self::MAX], 'report_state' => $state, 'reason_required' => $state === 'submitted', 'locked' => $state === 'verified',
            'activities' => self::activities($m)->map(fn (AssessmentActivity $a) => [
                'id' => $a->id, 'name' => $a->name, 'is_required' => (bool) $a->is_required,
                'students' => $students->map(function ($s) use ($entries, $a) {
                    $e = ($entries[$a->id] ?? collect())->firstWhere('student_id', $s->id);

                    return ['student_id' => $s->id, 'name' => $s->name, 'score' => $e?->score, 'score_label' => $e?->score === null ? 'Belum dinilai' : (string) $e->score,
                        'note' => $e?->note, 'has_portfolio' => $e?->portfolio_path !== null, 'portfolio_name' => $e?->portfolio_name];
                })->values()->all(),
            ])->values()->all(),
        ];
    }

    /** none | draft | submitted | verified */
    public static function state(Meeting $m, Tutor $tutor): string
    {
        $r = TutorReports::latest($m, $tutor);

        return match (true) {
            $r === null => 'none',
            $r->status === ReportStatus::Verified => 'verified',
            default => 'submitted',
        };
    }

    /** @return Collection<int, AssessmentActivity> */
    private static function activities(Meeting $m)
    {
        return AssessmentActivity::query()->where('is_active', true)->where('school_id', $m->school_id)->where('program_id', $m->program_id)->orderBy('name')->get()
            ->filter(fn ($a) => AssessmentActivities::meetingsOf($a)->contains('id', $m->id))->values();
    }

    private static function activity(Meeting $m, int $id): AssessmentActivity
    {
        $a = self::activities($m)->firstWhere('id', $id);
        if ($a === null) {
            throw ApiException::validation('Kegiatan penilaian tidak berlaku pada Pertemuan ini.', ['activity_id' => ['Pilih kegiatan penilaian yang berlaku pada Pertemuan ini.']]);
        }

        return $a;
    }

    private static function guard(Meeting $m, Tutor $tutor, ?string $reason): string
    {
        $state = self::state($m, $tutor);
        if ($state === 'verified') {
            throw ApiException::conflict('Laporan sudah terverifikasi. Nilai hanya dapat diubah setelah Owner membuka kembali laporan.', [], 'REPORT_LOCKED');
        }
        if ($state === 'submitted' && blank($reason)) {
            throw ApiException::validation('Alasan perubahan wajib diisi setelah laporan dikirim.', ['reason' => ['Isi alasan perubahan nilai.']]);
        }

        return $state;
    }

    /**
     * @param  list<array{student_id: int, score?: int|null, note?: string|null}>  $rows
     * @return list<AssessmentEntry>
     */
    public static function save(Meeting $m, Tutor $tutor, int $activityId, array $rows, ?string $reason): array
    {
        $a = self::activity($m, $activityId);
        $state = self::guard($m, $tutor, $reason);
        $targets = AssessmentActivities::targetStudents($m)->pluck('id')->all();
        $errors = [];
        foreach ($rows as $i => $row) {
            if (! in_array((int) $row['student_id'], $targets, true)) {
                $errors["entries.$i.student_id"] = ['Siswa bukan sasaran penilaian pada Pertemuan ini.'];
            }
            $s = $row['score'] ?? null;
            if ($s !== null && (! is_int($s) || $s < self::MIN || $s > self::MAX)) {
                $errors["entries.$i.score"] = ['Nilai harus bilangan bulat '.self::MIN.'–'.self::MAX.'.'];
            }
        }
        if ($errors !== []) {
            throw ApiException::validation('Isian penilaian tidak valid.', $errors);
        }

        return DB::transaction(function () use ($m, $tutor, $a, $rows, $reason, $state) {
            $out = [];
            foreach ($rows as $row) {
                $e = AssessmentEntry::query()->firstOrNew(['assessment_activity_id' => $a->id, 'meeting_id' => $m->id, 'student_id' => (int) $row['student_id'], 'tutor_id' => $tutor->id]);
                $before = $e->exists ? ['score' => $e->score, 'note' => $e->note] : null;
                $after = ['score' => $row['score'] ?? null, 'note' => isset($row['note']) ? trim((string) $row['note']) ?: null : null];
                if ($e->exists && $before === $after) {
                    $out[] = $e;

                    continue;
                }
                $e->fill($after)->save();
                self::log($e, $before, $after, $state === 'submitted' ? $reason : null);
                $out[] = $e;
            }

            return $out;
        });
    }

    public static function uploadPortfolio(Meeting $m, Tutor $tutor, int $activityId, int $studentId, UploadedFile $file, ?string $reason): AssessmentEntry
    {
        $a = self::activity($m, $activityId);
        $state = self::guard($m, $tutor, $reason);
        if (! AssessmentActivities::targetStudents($m)->contains('id', $studentId)) {
            throw ApiException::validation('Siswa bukan sasaran penilaian pada Pertemuan ini.', ['student_id' => ['Pilih siswa sasaran.']]);
        }
        if (($msg = FileRules::reject($file)) !== null) {
            throw ApiException::validation($msg, ['file' => [$msg]]);
        }

        return DB::transaction(function () use ($m, $tutor, $a, $studentId, $file, $reason, $state) {
            $e = AssessmentEntry::query()->firstOrNew(['assessment_activity_id' => $a->id, 'meeting_id' => $m->id, 'student_id' => $studentId, 'tutor_id' => $tutor->id]);
            $before = $e->exists ? ['portfolio' => $e->portfolio_name] : null;
            $e->fill(['portfolio_path' => Storage::putFile('assessment-portfolios', $file), 'portfolio_name' => mb_substr($file->getClientOriginalName(), 0, 200)])->save();
            self::log($e, $before, ['portfolio' => $e->portfolio_name], $state === 'submitted' ? $reason : null);

            return $e;
        });
    }

    public static function portfolio(Meeting $m, Tutor $tutor, int $activityId, int $studentId): AssessmentEntry
    {
        $e = AssessmentEntry::query()->where(['assessment_activity_id' => $activityId, 'meeting_id' => $m->id, 'student_id' => $studentId, 'tutor_id' => $tutor->id])->whereNotNull('portfolio_path')->first();
        abort_if($e === null || ! Storage::exists($e->portfolio_path), 404);

        return $e;
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private static function log(AssessmentEntry $e, ?array $before, array $after, ?string $reason): void
    {
        AssessmentEntryChange::query()->create(['assessment_entry_id' => $e->id, 'before' => $before, 'after' => $after, 'reason' => $reason, 'changed_by' => auth()->id(), 'changed_at' => now()]);
        Audit::record('assessment_entry.changed', $e, $before, $after, $reason);
    }
}
