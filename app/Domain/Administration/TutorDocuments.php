<?php

namespace App\Domain\Administration;

use App\Domain\Files\FileRules;
use App\Enums\ObligationStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\ApiException;
use App\Models\DocumentObligation;
use App\Models\DocumentSubmission;
use App\Models\Tutor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Dokumen administrasi dari sisi Tentor (TN-05): kewajiban milik sendiri, unggah, dan perbaikan sebagai versi baru.
 */
class TutorDocuments
{
    /** @return list<array<string, mixed>> */
    public static function list(Tutor $tutor): array
    {
        return DocumentObligation::query()->with(['type', 'school:id,name', 'program:id,name', 'submissions' => fn ($q) => $q->orderByDesc('version')])
            ->where('tutor_id', $tutor->id)->where('status', ObligationStatus::Active)->orderBy('due_date')->orderBy('id')->get()
            ->map(fn ($o) => self::resource($o))->all();
    }

    public static function own(Tutor $tutor, string $id): DocumentObligation
    {
        return DocumentObligation::query()->where('tutor_id', $tutor->id)->whereKey($id)->firstOrFail();
    }

    /** @return array<string, mixed> */
    public static function resource(DocumentObligation $o): array
    {
        $o->loadMissing(['type', 'school:id,name', 'program:id,name', 'submissions' => fn ($q) => $q->orderByDesc('version')]);
        $latest = $o->submissions->first();
        $status = $latest?->status;

        return ['id' => $o->id, 'type' => $o->type->name, 'type_code' => $o->type->code, 'academic_year' => $o->academic_year, 'semester' => $o->semester?->value, 'semester_label' => $o->semester?->label(),
            'school' => $o->school?->name, 'program' => $o->program?->name, 'due_date' => $o->due_date->toDateString(),
            'overdue' => $o->due_date->endOfDay()->isPast() && $status !== SubmissionStatus::Verified && $status !== SubmissionStatus::Submitted,
            'accepted_extensions' => self::extensions($o), 'max_size_mb' => FileRules::evidence()['max_size_mb'],
            'status' => $status?->value ?? 'none', 'status_label' => $status?->label() ?? 'Belum diunggah', 'note' => $status === SubmissionStatus::Rejected ? $latest->review_note : null,
            'can_submit' => $status !== SubmissionStatus::Verified, 'is_done' => $status === SubmissionStatus::Submitted || $status === SubmissionStatus::Verified, 'latest_version' => $latest?->version,
            'versions' => $o->submissions->map(fn ($s) => ['version' => $s->version, 'file_name' => $s->original_name, 'status' => $s->status->value, 'status_label' => $s->status->label(),
                'submitted_at' => $s->submitted_at->toIso8601String(), 'note' => $s->review_note])->values()->all()];
    }

    public static function submit(DocumentObligation $o, UploadedFile $file): DocumentObligation
    {
        $o->loadMissing('type');
        $latest = DocumentSubmission::query()->where('document_obligation_id', $o->id)->orderByDesc('version')->first();
        if ($latest?->status === SubmissionStatus::Verified) {
            throw ApiException::conflict('Dokumen sudah terverifikasi; tidak perlu diunggah lagi.', [], 'ALREADY_VERIFIED');
        }
        $rule = ['extensions' => self::extensions($o), 'max_size_mb' => FileRules::evidence()['max_size_mb']];
        if (($msg = FileRules::reject($file, $rule)) !== null) {
            throw ApiException::validation($msg, ['file' => [$msg]]);
        }
        $path = Storage::putFile('documents/'.$o->id, $file);
        DocumentReviews::submit($o, $path, mb_substr($file->getClientOriginalName(), 0, 200));

        return $o->refresh();
    }

    /** @return list<string> */
    private static function extensions(DocumentObligation $o): array
    {
        return array_values(array_map(fn ($e) => ltrim(strtolower((string) $e), '.'), $o->type->accepted_extensions));
    }
}
