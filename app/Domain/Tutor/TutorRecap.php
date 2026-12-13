<?php

namespace App\Domain\Tutor;

use App\Domain\Administration\AdministrationCompleteness;
use App\Enums\ObligationStatus;
use App\Enums\Semester;
use App\Enums\SubmissionStatus;
use App\Models\AssessmentEntry;
use App\Models\DocumentObligation;
use App\Models\MeetingReport;
use App\Models\School;
use App\Models\Tutor;

/**
 * Rekap administrasi pribadi Tentor (TN-08): dokumen, kelengkapan per sekolah, penugasan, laporan, absensi siswa, nilai, portofolio.
 * Hanya data milik tentor itu; Pertemuan sebagai pengganti masuk rekap pengganti lewat Penugasan Sah.
 */
class TutorRecap
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Tutor $tutor, string $academicYear, Semester $semester, ?string $month = null): array
    {
        $meetings = CurrentTutor::meetings($tutor)
            ->whereHas('schedule', fn ($q) => $q->where('academic_year', $academicYear)->where('semester', $semester->value))
            ->when($month, fn ($q) => $q->whereYear('date', substr($month, 0, 4))->whereMonth('date', substr($month, 5, 2)))
            ->with(['school:id,name'])->orderBy('date')->orderBy('starts_at')->get();
        $ids = $meetings->pluck('id');

        $reports = MeetingReport::query()->where('tutor_id', $tutor->id)->whereIn('meeting_id', $ids)->orderByDesc('version')->get()->unique('meeting_id');
        $attendance = ['present' => 0, 'permit' => 0, 'sick' => 0, 'absent' => 0];
        foreach ($reports as $r) {
            foreach (($r->snapshot['attendance'] ?? []) as $status) {
                if (isset($attendance[$status])) {
                    $attendance[$status]++;
                }
            }
        }
        $entries = AssessmentEntry::query()->where('tutor_id', $tutor->id)->whereIn('meeting_id', $ids)->get();

        $obligations = DocumentObligation::query()->with(['type:id,name', 'school:id,name', 'submissions' => fn ($q) => $q->orderByDesc('version')])
            ->where('tutor_id', $tutor->id)->where('academic_year', $academicYear)->where('status', ObligationStatus::Active)
            ->where(fn ($q) => $q->whereNull('semester')->orWhere('semester', $semester->value))->orderBy('due_date')->get();
        $docs = $obligations->map(function ($o) {
            $first = $o->submissions->sortBy('version')->first();
            $latest = $o->submissions->first();
            $verified = $latest?->status === SubmissionStatus::Verified;
            $late = $o->due_date->endOfDay()->isPast() ? ($first === null || $first->submitted_at->gt($o->due_date->endOfDay())) : false;

            return ['id' => $o->id, 'type' => $o->type->name, 'school' => $o->school?->name, 'due_date' => $o->due_date->toDateString(),
                'submitted' => $latest !== null, 'verified' => $verified, 'status_label' => $latest?->status->label() ?? 'Belum diunggah', 'late' => $late,
                'late_label' => $late ? ($first === null ? 'Melewati batas, belum diunggah' : 'Diunggah terlambat') : null, 'route' => 'tentor.dokumen'];
        });

        $schools = $obligations->pluck('school_id')->merge($meetings->pluck('school_id'))->filter()->unique()->values();
        $completeness = School::query()->whereIn('id', $schools)->orderBy('name')->get()->map(function ($s) use ($tutor, $academicYear, $semester) {
            $c = AdministrationCompleteness::status($tutor, $s, $academicYear, $semester);

            return ['school_id' => $s->id, 'school' => $s->name, 'status' => $c['status'], 'label' => $c['label'], 'required' => $c['required'], 'verified' => $c['verified'], 'missing' => $c['missing']];
        })->all();

        return [
            'academic_year' => $academicYear, 'semester' => $semester->value, 'month' => $month,
            'documents' => ['required' => $docs->count(), 'submitted' => $docs->where('submitted', true)->count(), 'verified' => $docs->where('verified', true)->count(), 'late' => $docs->where('late', true)->count(), 'items' => $docs->all(), 'route' => 'tentor.dokumen'],
            'completeness' => $completeness,
            'assignments' => ['total' => $meetings->count(), 'items' => $meetings->map(fn ($m) => ['id' => $m->id, 'date' => $m->date->toDateString(), 'school' => $m->school->name, 'starts_at' => substr((string) $m->starts_at, 0, 5)])->all()],
            'reports' => ['submitted' => $reports->count(), 'verified' => $reports->filter(fn ($r) => $r->status->value === 'verified')->count(), 'needs_revision' => $reports->filter(fn ($r) => $r->status->value === 'needs_revision')->count(), 'missing' => $meetings->whereNotIn('id', $reports->pluck('meeting_id'))->count()],
            'student_attendance' => $attendance,
            'assessments' => ['scores' => $entries->whereNotNull('score')->count(), 'portfolios' => $entries->whereNotNull('portfolio_path')->count()],
        ];
    }
}
