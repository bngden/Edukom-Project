<?php

namespace App\Domain\Administration;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Enums\ObligationStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\ApiException;
use App\Models\DocumentObligation;
use App\Models\DocumentReview;
use App\Models\DocumentSubmission;
use App\Notifications\EdukomNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Verifikasi dokumen administrasi tentor (AD-12). Setiap versi unggahan memiliki satu keputusan; hanya versi terbaru
 * yang dapat diperiksa.
 */
class DocumentReviews
{
    /**
     * Antrean pemeriksaan: versi terbaru tiap kewajiban yang berstatus Menunggu Verifikasi, terlama dahulu (AC-AD-12.1).
     *
     * @param  array{school_id?: ?int, tutor_id?: ?int, document_type_id?: ?int, status?: ?string}  $filters
     * @return Builder<DocumentSubmission>
     */
    public static function queue(array $filters = []): Builder
    {
        $status = $filters['status'] ?? SubmissionStatus::Submitted->value;

        return DocumentSubmission::query()
            ->with(['obligation.type:id,name,code,criteria', 'obligation.tutor:id,name', 'obligation.school:id,name', 'obligation.program:id,name', 'review.reviewer:id,name'])
            ->whereIn('id', DocumentSubmission::query()->selectRaw('MAX(id)')->groupBy('document_obligation_id'))
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->whereHas('obligation', fn (Builder $q) => $q
                ->where('status', ObligationStatus::Active)
                ->when(filled($filters['school_id'] ?? null), fn ($q2) => $q2->where('school_id', $filters['school_id']))
                ->when(filled($filters['tutor_id'] ?? null), fn ($q2) => $q2->where('tutor_id', $filters['tutor_id']))
                ->when(filled($filters['document_type_id'] ?? null), fn ($q2) => $q2->where('document_type_id', $filters['document_type_id'])))
            ->orderBy('submitted_at')->orderBy('id');
    }

    /**
     * Catat unggahan versi baru. Dipakai modul Tentor (TN-05); versi lama tetap tersimpan sebagai riwayat.
     */
    public static function submit(DocumentObligation $obligation, string $path, string $originalName): DocumentSubmission
    {
        if ($obligation->status === ObligationStatus::Cancelled) {
            throw ApiException::conflict('Kewajiban sudah dibatalkan.', [], 'OBLIGATION_CANCELLED');
        }

        return DB::transaction(function () use ($obligation, $path, $originalName) {
            DocumentObligation::query()->lockForUpdate()->findOrFail($obligation->id);
            $version = (int) DocumentSubmission::query()->where('document_obligation_id', $obligation->id)->max('version') + 1;
            // Versi lama yang belum diperiksa tidak lagi diperiksa; hanya versi terbaru (AC-TN-05.5).
            DocumentSubmission::query()->where('document_obligation_id', $obligation->id)->where('status', SubmissionStatus::Submitted)->update(['status' => SubmissionStatus::Superseded]);
            $s = DocumentSubmission::query()->create([
                'document_obligation_id' => $obligation->id, 'version' => $version, 'file_path' => $path, 'original_name' => $originalName,
                'status' => SubmissionStatus::Submitted, 'submitted_at' => now(),
            ]);
            Audit::record('document_submission.submitted', $obligation, null, ['Versi' => $version, 'Berkas' => $originalName]);

            return $s;
        });
    }

    /**
     * @param  list<array{criterion: string, met: bool}>  $results  satu entri untuk setiap kriteria jenis dokumen
     */
    public static function decide(DocumentSubmission $submission, array $results, ?string $note): DocumentSubmission
    {
        return DB::transaction(function () use ($submission, $results, $note) {
            $submission = DocumentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            $obligation = DocumentObligation::query()->with(['type', 'tutor.user', 'school:id,name'])->findOrFail($submission->document_obligation_id);

            if ($obligation->status === ObligationStatus::Cancelled) {
                throw ApiException::conflict('Kewajiban sudah dibatalkan.', [], 'OBLIGATION_CANCELLED');
            }

            $latest = (int) DocumentSubmission::query()->where('document_obligation_id', $obligation->id)->max('version');
            if ($submission->version !== $latest) {
                throw ApiException::conflict("Hanya versi terbaru (v{$latest}) yang dapat diperiksa.", [], 'NOT_LATEST_VERSION');
            }
            if ($submission->status !== SubmissionStatus::Submitted) {
                $r = DocumentReview::query()->with('reviewer:id,name')->where('document_submission_id', $submission->id)->first();
                throw ApiException::conflict('Dokumen sudah diputuskan'.($r ? ' oleh '.$r->reviewer?->name : '').': '.$submission->status->label().'.', [], 'ALREADY_REVIEWED');
            }

            $criteria = array_values($obligation->type->criteria);
            $byCriterion = [];
            foreach ($results as $row) {
                $byCriterion[(string) $row['criterion']] = (bool) $row['met'];
            }
            if (array_diff($criteria, array_keys($byCriterion)) !== [] || array_diff(array_keys($byCriterion), $criteria) !== []) {
                throw ApiException::validation('Hasil harus mencakup setiap kriteria jenis dokumen.', ['results' => ['Beri hasil Terpenuhi atau Tidak Terpenuhi untuk semua kriteria.']]);
            }

            $allMet = ! in_array(false, $byCriterion, true);
            $note = $note === null ? null : trim($note);
            if (! $allMet && ($note === null || $note === '')) {
                throw ApiException::validation('Catatan wajib diisi.', ['note' => ['Tulis catatan perbaikan untuk tentor.']]);
            }

            $decision = $allMet ? 'verified' : 'needs_revision';
            DocumentReview::query()->create([
                'document_submission_id' => $submission->id, 'reviewer_id' => auth()->id(), 'decision' => $decision,
                'results' => collect($criteria)->map(fn ($c) => ['criterion' => $c, 'met' => $byCriterion[$c]])->all(),
                'note' => $note, 'submission_version' => $submission->version, 'criteria_version' => substr(sha1(json_encode($criteria)), 0, 12), 'reviewed_at' => now(),
            ]);
            $submission->forceFill([
                'status' => $allMet ? SubmissionStatus::Verified : SubmissionStatus::Rejected, 'review_note' => $note, 'reviewed_at' => now(), 'reviewed_by' => auth()->id(),
            ])->save();

            Audit::record('document_submission.reviewed', $obligation, ['Status' => SubmissionStatus::Submitted->label()],
                ['Status' => $submission->status->label(), 'Versi' => $submission->version, 'Jenis' => $obligation->type->name], $note);

            if ($obligation->tutor?->user) {
                Notifier::send($obligation->tutor->user, new EdukomNotification('document.reviewed',
                    $allMet ? 'Dokumen terverifikasi' : 'Dokumen perlu perbaikan', "{$obligation->type->name}: ".($allMet ? 'Terverifikasi.' : $note), 'document_obligation', $obligation->id));
            }

            if ($allMet && $obligation->type->code === 'calendar') {
                Notifier::send(Recipients::admins(), new EdukomNotification('calendar.verified', 'Kalender Akademik terverifikasi',
                    "Catat tanggal tidak efektif {$obligation->school->name}.", 'school', $obligation->school_id, '/admin/kesepakatan-kalender?tab=tidak-efektif&sekolah='.$obligation->school_id));
            }

            return $submission->load(['obligation.type:id,name,code,criteria', 'obligation.tutor:id,name', 'obligation.school:id,name', 'obligation.program:id,name', 'review.reviewer:id,name']);
        });
    }
}
