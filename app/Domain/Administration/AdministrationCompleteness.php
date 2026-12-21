<?php

namespace App\Domain\Administration;

use App\Domain\Audit\Audit;
use App\Enums\ObligationStatus;
use App\Enums\Semester;
use App\Enums\SubmissionStatus;
use App\Exceptions\ApiException;
use App\Models\AdministrationCorrection;
use App\Models\DocumentObligation;
use App\Models\Meeting;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Support\Facades\DB;

/**
 * Status kelengkapan administrasi tentor per sekolah dan semester (AD-11), dasar uang bonus.
 *
 * Lengkap bila seluruh dokumen syarat bonus yang aktif pada sekolah dan periode itu sudah terverifikasi; bila tidak
 * ada dokumen syarat bonus sama sekali status Belum Lengkap. Koreksi Admin (dengan alasan) menimpa hasil hitung.
 */
class AdministrationCompleteness
{
    /**
     * @return array{status: string, label: string, source: string, required: int, verified: int, missing: list<array{id: int, name: string}>, correction: ?array<string, mixed>}
     */
    public static function status(Tutor $tutor, School $school, string $academicYear, Semester $semester): array
    {
        $required = DocumentObligation::query()
            ->with('type:id,name')
            ->where('tutor_id', $tutor->id)->where('school_id', $school->id)->where('academic_year', $academicYear)
            ->where('status', ObligationStatus::Active)
            ->whereHas('type', fn ($q) => $q->where('is_bonus_requirement', true))
            ->where(fn ($q) => $q->whereNull('semester')->orWhere('semester', $semester->value))
            ->withExists(['submissions as verified' => fn ($q) => $q->where('status', SubmissionStatus::Verified)])
            ->get();

        $missing = $required->where('verified', false)->map(fn ($o) => ['id' => $o->id, 'name' => $o->type->name])->values()->all();
        $computed = $required->isNotEmpty() && $missing === [] ? 'complete' : 'incomplete';

        $correction = AdministrationCorrection::query()->with('corrector:id,name')
            ->where(['tutor_id' => $tutor->id, 'school_id' => $school->id, 'academic_year' => $academicYear, 'semester' => $semester->value])
            ->latest('id')->first();
        $final = $correction?->status ?? $computed;

        return [
            'status' => $final, 'label' => $final === 'complete' ? 'Lengkap' : 'Belum Lengkap', 'source' => $correction ? 'correction' : 'computed',
            'computed' => $computed, 'required' => $required->count(), 'verified' => $required->count() - count($missing), 'missing' => $missing,
            'correction' => $correction ? ['status' => $correction->status, 'reason' => $correction->reason, 'is_adjustment' => $correction->is_adjustment, 'by' => $correction->corrector?->name, 'at' => $correction->corrected_at->toIso8601String()] : null,
        ];
    }

    /**
     * Daftar tentor × sekolah yang punya kewajiban pada tahun ajaran dan semester tersebut.
     *
     * @return list<array<string, mixed>>
     */
    public static function listing(string $academicYear, Semester $semester, ?int $schoolId = null, ?string $statusFilter = null, ?int $tutorId = null): array
    {
        $pairs = DocumentObligation::query()->where('academic_year', $academicYear)
            ->where(fn ($q) => $q->whereNull('semester')->orWhere('semester', $semester->value))
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->when($tutorId, fn ($q) => $q->where('tutor_id', $tutorId))
            ->select('tutor_id', 'school_id')->distinct()->get();

        $tutors = Tutor::query()->whereIn('id', $pairs->pluck('tutor_id'))->get()->keyBy('id');
        $schools = School::query()->whereIn('id', $pairs->pluck('school_id'))->get()->keyBy('id');

        return $pairs->map(function ($p) use ($tutors, $schools, $academicYear, $semester) {
            $s = self::status($tutors[$p->tutor_id], $schools[$p->school_id], $academicYear, $semester);

            return ['tutor' => ['id' => $p->tutor_id, 'name' => $tutors[$p->tutor_id]->name], 'school' => ['id' => $p->school_id, 'name' => $schools[$p->school_id]->name], ...$s];
        })->when($statusFilter, fn ($c) => $c->where('status', $statusFilter))->sortBy(fn ($r) => $r['school']['name'].$r['tutor']['name'])->values()->all();
    }

    /**
     * Koreksi status dengan alasan. Bila semester sudah berakhir, koreksi dicatat sebagai penyesuaian pada periode
     * berjalan (AC-AD-11.7); hasil hitung periode lama tidak diubah.
     */
    public static function correct(Tutor $tutor, School $school, string $academicYear, Semester $semester, string $status, string $reason): AdministrationCorrection
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan koreksi.']]);
        }
        if (! in_array($status, ['complete', 'incomplete'], true)) {
            throw ApiException::validation('Status tidak valid.', ['status' => ['Pilih Lengkap atau Belum Lengkap.']]);
        }

        return DB::transaction(function () use ($tutor, $school, $academicYear, $semester, $status, $reason) {
            $before = self::status($tutor, $school, $academicYear, $semester);
            $ended = $semester->bounds($academicYear)[1]->lt(today());
            $c = AdministrationCorrection::query()->create([
                'tutor_id' => $tutor->id, 'school_id' => $school->id, 'academic_year' => $academicYear, 'semester' => $semester->value,
                'status' => $status, 'reason' => $reason, 'is_adjustment' => $ended, 'corrected_by' => auth()->id(), 'corrected_at' => now(),
            ]);

            Audit::record('administration.corrected', $tutor, ['Status' => $before['label'], 'Sekolah' => $school->name], ['Status' => $status === 'complete' ? 'Lengkap' : 'Belum Lengkap', 'Penyesuaian periode berjalan' => $ended ? 'ya' : 'tidak'], $reason);

            return $c->load('corrector:id,name');
        });
    }

    public static function meetingExists(School $school, string $academicYear, Semester $semester): bool
    {
        return Meeting::query()->where('school_id', $school->id)->whereHas('schedule', fn ($q) => $q->where('academic_year', $academicYear)->where('semester', $semester->value))->exists();
    }
}
