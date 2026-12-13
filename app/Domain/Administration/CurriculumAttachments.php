<?php

namespace App\Domain\Administration;

use App\Domain\Audit\Audit;
use App\Domain\Files\FileRules;
use App\Domain\Tutor\CurrentTutor;
use App\Exceptions\ApiException;
use App\Models\CurriculumAttachment;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Lampiran kurikulum sekolah yang diunggah Tentor (TN-04): acuan per sekolah × program × tahun ajaran, berversi.
 * Bukan kewajiban dokumen: tidak memengaruhi kelengkapan administrasi maupun bonus.
 */
class CurriculumAttachments
{
    /**
     * Kombinasi sekolah × program × tahun ajaran yang diampu tentor (Penugasan Sah pada Pertemuan terbit), beserta versinya.
     *
     * @return list<array<string, mixed>>
     */
    public static function list(Tutor $tutor): array
    {
        $scopes = self::scopes($tutor);
        $all = CurriculumAttachment::query()->with('uploader:id,name')->where(function ($q) use ($scopes) {
            foreach ($scopes as $s) {
                $q->orWhere(fn ($w) => $w->where('school_id', $s->school_id)->where('program_id', $s->program_id)->where('academic_year', $s->academic_year));
            }
        })->orderByDesc('version')->get();

        return $scopes->map(function ($s) use ($all) {
            $v = $all->filter(fn ($a) => $a->school_id === (int) $s->school_id && $a->program_id === (int) $s->program_id && $a->academic_year === $s->academic_year);

            return ['school_id' => (int) $s->school_id, 'school' => $s->school_name, 'program_id' => (int) $s->program_id, 'program' => $s->program_name, 'academic_year' => $s->academic_year,
                'latest_version' => $v->first()?->version, 'versions' => $v->map(fn ($a) => ['id' => $a->id, 'version' => $a->version, 'file_name' => $a->original_name, 'uploaded_at' => $a->uploaded_at->toIso8601String()])->values()->all()];
        })->values()->all();
    }

    public static function upload(Tutor $tutor, int $schoolId, int $programId, string $year, UploadedFile $file, User $by): CurriculumAttachment
    {
        if (! self::scopes($tutor)->contains(fn ($s) => (int) $s->school_id === $schoolId && (int) $s->program_id === $programId && $s->academic_year === $year)) {
            throw ApiException::forbidden('Program ini tidak termasuk penugasan Anda.');
        }
        if (($msg = FileRules::reject($file)) !== null) {
            throw ApiException::validation($msg, ['file' => [$msg]]);
        }

        return DB::transaction(function () use ($schoolId, $programId, $year, $file, $by) {
            $version = (int) CurriculumAttachment::query()->where(['school_id' => $schoolId, 'program_id' => $programId, 'academic_year' => $year])->lockForUpdate()->max('version') + 1;
            $a = CurriculumAttachment::query()->create(['school_id' => $schoolId, 'program_id' => $programId, 'academic_year' => $year, 'version' => $version,
                'file_path' => Storage::putFile('curriculum/'.$schoolId.'-'.$programId, $file), 'original_name' => mb_substr($file->getClientOriginalName(), 0, 200), 'uploaded_by' => $by->id, 'uploaded_at' => now()]);
            Audit::record('curriculum_attachment.uploaded', $a, null, ['Versi' => $version, 'Berkas' => $a->original_name]);

            return $a;
        });
    }

    /** Versi terbaru per program untuk satu sekolah dan tahun ajaran (tautan di pemantauan target Admin, AC-AD-03.6). */
    public static function latestFor(int $schoolId, string $year): Collection
    {
        return CurriculumAttachment::query()->where(['school_id' => $schoolId, 'academic_year' => $year])->orderBy('version')->get()->keyBy('program_id');
    }

    /** @return Collection<int, object> */
    private static function scopes(Tutor $tutor): Collection
    {
        return DB::table('meetings')->whereIn('meetings.id', CurrentTutor::meetings($tutor)->select('meetings.id'))->join('schedules', 'schedules.id', '=', 'meetings.schedule_id')->join('schools', 'schools.id', '=', 'meetings.school_id')->join('programs', 'programs.id', '=', 'meetings.program_id')
            ->select('meetings.school_id', 'meetings.program_id', 'schedules.academic_year', 'schools.name as school_name', 'programs.name as program_name')->distinct()
            ->orderBy('schools.name')->orderBy('programs.name')->get();
    }
}
