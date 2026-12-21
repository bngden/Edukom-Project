<?php

namespace App\Domain\Administration;

use App\Domain\Audit\Audit;
use App\Domain\FollowUp\FollowUps;
use App\Enums\FollowUpCause;
use App\Enums\MeetingStatus;
use App\Exceptions\ApiException;
use App\Models\AssessmentActivity;
use App\Models\AssessmentEntry;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\ScheduleAgreement;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kegiatan penilaian (AD-13): acuan nilai dan portofolio yang diisi tentor pada Pertemuan.
 */
class AssessmentActivities
{
    /**
     * @param  array{school_id?: ?int, program_id?: ?int, status?: ?string}  $filters
     * @return Builder<AssessmentActivity>
     */
    public static function query(array $filters = []): Builder
    {
        return AssessmentActivity::query()->with(['school:id,name', 'program:id,name'])->withCount(['meetings', 'entries'])
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $filters['school_id']))
            ->when(filled($filters['program_id'] ?? null), fn (Builder $q) => $q->where('program_id', $filters['program_id']))
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->orderByDesc('is_active')->orderBy('name')->orderBy('id');
    }

    /**
     * @param  array{name: string, school_id: int, program_id: int, kind: string, is_required?: bool, date_from?: ?string, date_to?: ?string, meeting_ids?: list<int>}  $data
     */
    public static function create(array $data): AssessmentActivity
    {
        return DB::transaction(function () use ($data) {
            self::assertScope((int) $data['school_id'], (int) $data['program_id']);
            $meetingIds = self::validMeetingIds($data['meeting_ids'] ?? [], (int) $data['school_id'], (int) $data['program_id']);
            self::assertTargets($data, $meetingIds);

            $activity = AssessmentActivity::query()->create([
                'name' => trim($data['name']), 'school_id' => $data['school_id'], 'program_id' => $data['program_id'], 'kind' => $data['kind'],
                'is_required' => (bool) ($data['is_required'] ?? false), 'date_from' => $data['date_from'] ?? null, 'date_to' => $data['date_to'] ?? null,
                'is_active' => true, 'created_by' => auth()->id(),
            ]);
            $activity->meetings()->sync($meetingIds);

            Audit::record('assessment_activity.created', $activity, [], ['Nama' => $activity->name, 'Wajib' => $activity->is_required ? 'ya' : 'tidak']);
            self::flag($activity, 'Kegiatan penilaian "'.$activity->name.'" ditambahkan.');

            return $activity->load(['school:id,name', 'program:id,name'])->loadCount(['meetings', 'entries']);
        });
    }

    /**
     * Sekolah dan program tidak dapat diubah setelah dibuat (buat kegiatan baru bila cakupan berbeda).
     *
     * @param  array{name?: string, kind?: string, is_required?: bool, date_from?: ?string, date_to?: ?string, meeting_ids?: list<int>}  $data
     */
    public static function update(AssessmentActivity $activity, array $data): AssessmentActivity
    {
        return DB::transaction(function () use ($activity, $data) {
            $activity = AssessmentActivity::query()->lockForUpdate()->findOrFail($activity->id);
            $meetingIds = array_key_exists('meeting_ids', $data)
                ? self::validMeetingIds($data['meeting_ids'], $activity->school_id, $activity->program_id)
                : $activity->meetings()->pluck('meetings.id')->all();
            $merged = array_merge($activity->only(['date_from', 'date_to']), array_intersect_key($data, array_flip(['date_from', 'date_to'])));
            self::assertTargets($merged, $meetingIds);

            $fields = collect($data)->only(['name', 'kind', 'is_required', 'date_from', 'date_to'])->all();
            $before = $activity->only(array_keys($fields));
            $activity->forceFill($fields)->save();
            if (array_key_exists('meeting_ids', $data)) {
                $activity->meetings()->sync($meetingIds);
            }

            Audit::record('assessment_activity.updated', $activity, $before, $fields);
            self::flag($activity, 'Kegiatan penilaian "'.$activity->name.'" diubah.');

            return $activity->load(['school:id,name', 'program:id,name'])->loadCount(['meetings', 'entries']);
        });
    }

    public static function setActive(AssessmentActivity $activity, bool $active): AssessmentActivity
    {
        return DB::transaction(function () use ($activity, $active) {
            if ($activity->is_active === $active) {
                return $activity;
            }
            $activity->forceFill(['is_active' => $active, 'deactivated_at' => $active ? null : now()])->save();
            Audit::record($active ? 'assessment_activity.activated' : 'assessment_activity.deactivated', $activity, ['Aktif' => $active ? 'tidak' : 'ya'], ['Aktif' => $active ? 'ya' : 'tidak']);
            self::flag($activity, 'Kegiatan penilaian "'.$activity->name.'" '.($active ? 'diaktifkan' : 'dinonaktifkan').'.');

            return $activity->fresh(['school:id,name', 'program:id,name'])->loadCount(['meetings', 'entries']);
        });
    }

    /**
     * Kegiatan tidak dihapus; yang sudah punya catatan hanya dapat dinonaktifkan (AC-AD-13.4).
     */
    public static function delete(AssessmentActivity $activity): never
    {
        throw ApiException::conflict($activity->entries()->exists()
            ? 'Kegiatan sudah memiliki catatan nilai atau portofolio dan hanya dapat dinonaktifkan.'
            : 'Kegiatan tidak dihapus; nonaktifkan bila tidak dipakai.', [], 'ACTIVITY_NOT_DELETABLE');
    }

    /**
     * Pertemuan tempat kegiatan berlaku: yang dipilih langsung ditambah yang jatuh pada rentang tanggal.
     *
     * @return Collection<int, Meeting>
     */
    public static function meetingsOf(AssessmentActivity $activity): Collection
    {
        return Meeting::query()->where('school_id', $activity->school_id)->where('program_id', $activity->program_id)
            ->where('status', '!=', MeetingStatus::Cancelled)
            ->where(fn ($q) => $q->whereIn('id', $activity->meetings()->select('meetings.id'))
                ->when($activity->date_from && $activity->date_to, fn ($q2) => $q2->orWhereBetween('date', [$activity->date_from->toDateString(), $activity->date_to->toDateString()])))
            ->orderBy('date')->get();
    }

    /**
     * Siswa sasaran: anggota kelompok Pertemuan yang aktif pada tanggal Pertemuan (AC-AD-13.2).
     *
     * @return Collection<int, Student>
     */
    public static function targetStudents(Meeting $meeting): Collection
    {
        $query = GroupMembership::query()->where('learning_group_id', $meeting->learning_group_id);
        GroupMembership::applyActiveOn($query, $meeting->date);
        $ids = $query->pluck('student_id');

        return Student::query()->whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * Kegiatan wajib yang belum lengkap diisi pada Pertemuan; dipakai pengiriman laporan Pertemuan (AC-AD-13.3, TN-07).
     *
     * Siswa yang tidak hadir (izin/sakit/alpa) tidak wajib dinilai: berikan id mereka lewat $excludeStudentIds.
     *
     * @param  list<int>  $excludeStudentIds
     * @return list<array{activity_id: int, name: string, missing_students: int}>
     */
    public static function missingRequired(Meeting $meeting, ?int $tutorId = null, array $excludeStudentIds = []): array
    {
        $targets = self::targetStudents($meeting)->pluck('id')->reject(fn ($id) => in_array((int) $id, $excludeStudentIds, true))->values();
        $out = [];

        $activities = AssessmentActivity::query()->where('is_required', true)->where('is_active', true)
            ->where('school_id', $meeting->school_id)->where('program_id', $meeting->program_id)->get();
        foreach ($activities as $a) {
            if (! self::meetingsOf($a)->contains('id', $meeting->id)) {
                continue;
            }
            $filled = AssessmentEntry::query()->where('assessment_activity_id', $a->id)->where('meeting_id', $meeting->id)->when($tutorId, fn ($q) => $q->where('tutor_id', $tutorId))
                ->where(fn ($q) => $q->whereNotNull('score')->orWhereNotNull('portfolio_path'))->pluck('student_id');
            $missing = $targets->diff($filled)->count();
            if ($missing > 0) {
                $out[] = ['activity_id' => $a->id, 'name' => $a->name, 'missing_students' => $missing];
            }
        }

        return $out;
    }

    /** Program harus ada pada kesepakatan jadwal Lengkap sekolah itu (AC-AD-13.1). */
    private static function assertScope(int $schoolId, int $programId): void
    {
        $ok = ScheduleAgreement::query()->where('school_id', $schoolId)->whereHas('rows', fn ($q) => $q->where('program_id', $programId))
            ->get()->contains(fn (ScheduleAgreement $a) => $a->isComplete());
        if (! $ok) {
            throw ApiException::validation('Program belum ada pada kesepakatan jadwal Lengkap sekolah ini.', ['program_id' => ['Pilih program yang ada pada kesepakatan jadwal berstatus Lengkap.']]);
        }
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private static function validMeetingIds(array $ids, int $schoolId, int $programId): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $valid = Meeting::query()->whereIn('id', $ids)->where('school_id', $schoolId)->where('program_id', $programId)->pluck('id')->all();
        if (count($valid) !== count($ids)) {
            throw ApiException::validation('Ada Pertemuan di luar program atau sekolah kegiatan.', ['meeting_ids' => ['Pilih Pertemuan yang termasuk dalam program dan sekolah ini.']]);
        }

        return $valid;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $meetingIds
     */
    private static function assertTargets(array $data, array $meetingIds): void
    {
        $from = $data['date_from'] ?? null;
        $to = $data['date_to'] ?? null;
        if (($from === null) !== ($to === null)) {
            throw ApiException::validation('Rentang tanggal harus lengkap.', ['date_to' => ['Isi tanggal awal dan akhir.']]);
        }
        if ($from !== null && (string) $to < (string) $from) {
            throw ApiException::validation('Tanggal akhir sebelum tanggal awal.', ['date_to' => ['Tanggal akhir tidak boleh sebelum tanggal awal.']]);
        }
        if ($from === null && $meetingIds === []) {
            throw ApiException::validation('Tentukan Pertemuan atau rentang tanggal.', ['meeting_ids' => ['Pilih minimal satu Pertemuan atau isi rentang tanggal.']]);
        }
    }

    private static function flag(AssessmentActivity $activity, string $reason): void
    {
        FollowUps::reviewMeetings(Meeting::query()->whereIn('id', self::meetingsOf($activity)->pluck('id')),
            FollowUpCause::Assessment, ['type' => 'assessment_activity', 'id' => $activity->id, 'label' => $activity->name], $reason);
    }
}
