<?php

namespace App\Domain\Administration;

use App\Domain\Audit\Audit;
use App\Enums\DocumentPeriod;
use App\Enums\DocumentScope;
use App\Enums\MeetingStatus;
use App\Enums\ObligationStatus;
use App\Enums\Semester;
use App\Exceptions\ApiException;
use App\Models\DocumentObligation;
use App\Models\DocumentType;
use App\Models\MeetingTutor;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Kewajiban dokumen tentor (AD-11). Terbentuk otomatis dari Penugasan Sah (Pertemuan terbit); pembentukan berulang
 * tidak menggandakan. Tentor pengganti sementara belum dibedakan (menunggu modul izin/pengganti, TA5.x).
 */
class DocumentObligations
{
    /**
     * @param  array{tutor_id?: ?int, school_id?: ?int, document_type_id?: ?int, status?: ?string, academic_year?: ?string}  $filters
     * @return Builder<DocumentObligation>
     */
    public static function query(array $filters = []): Builder
    {
        return DocumentObligation::query()
            ->with(['type:id,name,code', 'tutor:id,name', 'school:id,name', 'program:id,name'])
            ->withCount('submissions')
            ->when(filled($filters['tutor_id'] ?? null), fn (Builder $q) => $q->where('tutor_id', $filters['tutor_id']))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $filters['school_id']))
            ->when(filled($filters['document_type_id'] ?? null), fn (Builder $q) => $q->where('document_type_id', $filters['document_type_id']))
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(filled($filters['academic_year'] ?? null), fn (Builder $q) => $q->where('academic_year', $filters['academic_year']))
            ->orderBy('due_date')->orderBy('id');
    }

    /**
     * Bentuk kewajiban dari seluruh Penugasan Sah pada Pertemuan terbit. Mengembalikan jumlah kewajiban baru.
     */
    public static function sync(): int
    {
        $types = DocumentType::query()->where('is_active', true)->get();
        if ($types->isEmpty()) {
            return 0;
        }

        $rows = MeetingTutor::query()->where('meeting_tutors.is_valid_assignment', true)
            ->join('meetings', 'meetings.id', '=', 'meeting_tutors.meeting_id')
            ->join('schedules', 'schedules.id', '=', 'meetings.schedule_id')
            ->where('meetings.status', MeetingStatus::Published->value)
            // Tanggal penugasan = terbitnya Pertemuan pertama untuk tentor, sekolah, program, dan semester itu.
            ->selectRaw('meeting_tutors.tutor_id, meetings.school_id, meetings.program_id, schedules.academic_year, schedules.semester, MIN(COALESCE(meetings.published_at, meeting_tutors.created_at)) as assigned_at')
            ->groupBy('meeting_tutors.tutor_id', 'meetings.school_id', 'meetings.program_id', 'schedules.academic_year', 'schedules.semester')
            ->orderBy('assigned_at')
            ->get();

        $created = 0;
        foreach ($rows as $row) {
            foreach ($types as $type) {
                $created += self::ensure($type, (int) $row->tutor_id, (int) $row->school_id, (int) $row->program_id, $row->academic_year, Semester::from($row->semester), CarbonImmutable::parse($row->assigned_at)->startOfDay()) ? 1 : 0;
            }
        }

        return $created;
    }

    /**
     * Tenggat = tanggal mulai hitung + hari tenggat. Tanggal mulai hitung adalah awal periode, atau tanggal penugasan
     * tentor bila penugasan terjadi setelah periode berjalan, sehingga tentor yang baru ditugaskan tidak langsung terlambat.
     */
    public static function dueDate(DocumentType $type, string $academicYear, Semester|string|null $semester, ?CarbonInterface $assignedOn = null): CarbonImmutable
    {
        $semester = $semester instanceof Semester ? $semester : ($semester ? Semester::from($semester) : null);
        $start = $type->period === DocumentPeriod::Yearly || ! $semester
            ? Semester::Odd->bounds($academicYear)[0]
            : $semester->bounds($academicYear)[0];

        if ($assignedOn !== null && $assignedOn->toDateString() > $start->toDateString()) {
            $start = CarbonImmutable::parse($assignedOn->toDateString());
        }

        return $start->addDays($type->due_days);
    }

    /**
     * Batalkan kewajiban dengan alasan; kewajiban tidak pernah dihapus (AC-AD-11.5).
     */
    public static function cancel(DocumentObligation $obligation, string $reason): DocumentObligation
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan pembatalan.']]);
        }

        return DB::transaction(function () use ($obligation, $reason) {
            $obligation = DocumentObligation::query()->lockForUpdate()->findOrFail($obligation->id);
            if ($obligation->status === ObligationStatus::Cancelled) {
                throw ApiException::conflict('Kewajiban sudah dibatalkan.', [], 'OBLIGATION_CANCELLED');
            }

            $obligation->forceFill(['status' => ObligationStatus::Cancelled, 'cancel_reason' => $reason, 'cancelled_at' => now(), 'cancelled_by' => auth()->id()])->save();
            Audit::record('document_obligation.cancelled', $obligation, ['status' => 'active'], ['status' => 'cancelled'], $reason);

            return $obligation->load(['type:id,name,code', 'tutor:id,name', 'school:id,name', 'program:id,name']);
        });
    }

    /**
     * Hapus tidak didukung; kewajiban yang sudah punya unggahan hanya dapat dibatalkan (AC-AD-11.5).
     */
    public static function delete(DocumentObligation $obligation): never
    {
        throw ApiException::conflict($obligation->submissions()->exists()
            ? 'Kewajiban sudah memiliki unggahan dan hanya dapat dibatalkan.'
            : 'Kewajiban tidak dihapus; batalkan dengan alasan.', [], 'OBLIGATION_NOT_DELETABLE');
    }

    private static function ensure(DocumentType $type, int $tutorId, int $schoolId, int $programId, string $year, Semester $semester, ?CarbonInterface $assignedOn = null): bool
    {
        $perProgram = $type->scope === DocumentScope::Program;
        $sem = $type->period === DocumentPeriod::Semester ? $semester : null;

        $obligation = DocumentObligation::query()->firstOrCreate([
            'document_type_id' => $type->id, 'tutor_id' => $tutorId, 'scope_key' => $perProgram ? "program:{$schoolId}:{$programId}" : "school:{$schoolId}",
            'academic_year' => $year, 'semester' => $sem?->value,
        ], [
            'school_id' => $schoolId, 'program_id' => $perProgram ? $programId : null,
            'due_date' => self::dueDate($type, $year, $sem, $assignedOn)->toDateString(),
            'assigned_on' => $assignedOn?->toDateString(), 'status' => ObligationStatus::Active,
        ]);

        return $obligation->wasRecentlyCreated;
    }
}
