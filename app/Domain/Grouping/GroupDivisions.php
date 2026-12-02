<?php

namespace App\Domain\Grouping;

use App\Domain\Audit\Audit;
use App\Domain\School\Schools;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupDivisionStatus;
use App\Exceptions\ApiException;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pembagian kelompok satu cakupan (AC-AD-04.1–04.3 / AC-ADM-04.1–04.6). Selama Draf anggota disimpan utuh
 * tiap kali; setelah Final anggota hanya berubah lewat GroupMemberships (bertanggal berlaku).
 */
class GroupDivisions
{
    /**
     * @param  array{academic_year: string, class_ids: list<int>, laptops_per_group: int, students_per_laptop: int, max_members: int}  $data
     */
    public static function create(School $school, array $data): GroupDivision
    {
        return DB::transaction(function () use ($school, $data) {
            Schools::assertActive($school);
            $classes = self::resolveScope($school, $data['academic_year'], $data['class_ids']);

            $division = GroupDivision::query()->create([
                'school_id' => $school->id,
                'academic_year' => $data['academic_year'],
                'grade' => $classes->first()->grade,
                'laptops_per_group' => $data['laptops_per_group'],
                'students_per_laptop' => $data['students_per_laptop'],
                'max_members' => $data['max_members'],
                'status' => GroupDivisionStatus::Draft,
                'created_by' => auth()->id(),
            ]);
            $division->classes()->sync($classes->modelKeys());

            self::applyProposal($division->load('classes'));

            Audit::record('group_division.created', self::subject($division), null, self::snapshot($division));

            return $division;
        });
    }

    /**
     * Ubah data dasar (L, S, B) pembagian Draf. Usulan dihitung ulang bila diminta.
     *
     * @param  array{laptops_per_group: int, students_per_laptop: int, max_members: int}  $data
     */
    public static function updateBasics(GroupDivision $division, array $data, bool $repropose): GroupDivision
    {
        return DB::transaction(function () use ($division, $data, $repropose) {
            $division = self::lockedDraft($division);
            $before = self::snapshot($division);

            $division->update($data);

            if ($repropose) {
                self::applyProposal($division);
            }

            Audit::record('group_division.updated', self::subject($division), $before, self::snapshot($division->refresh()->load(['classes', 'groups'])));

            return $division;
        });
    }

    /**
     * Usulan ulang: jumlah kelompok G dan pembagian merata (AC-ADM-04.2, 04.3). Hanya untuk Draf.
     */
    public static function repropose(GroupDivision $division): GroupDivision
    {
        return DB::transaction(function () use ($division) {
            $division = self::lockedDraft($division);
            self::applyProposal($division);

            Audit::record('group_division.reproposed', self::subject($division), null, self::snapshot($division->load('groups')));

            return $division;
        });
    }

    /**
     * Simpan Draf: penempatan lengkap dari Admin. Siswa tanpa kelompok = Belum Ditempatkan (boleh pada Draf).
     *
     * @param  array<int, int|null>  $placements  student_id => learning_group_id (null = belum ditempatkan)
     */
    public static function saveDraft(GroupDivision $division, array $placements): GroupDivision
    {
        return DB::transaction(function () use ($division, $placements) {
            $division = self::lockedDraft($division);
            $groupIds = $division->groups()->pluck('id')->map(fn ($id) => (int) $id)->all();
            $eligible = self::eligibleStudentIds($division, today());

            foreach ($placements as $studentId => $groupId) {
                if (! in_array((int) $studentId, $eligible, true)) {
                    throw ApiException::validation('Ada siswa yang tidak termasuk cakupan pembagian ini.', [
                        'placements' => ['Pilih siswa dari kelas dalam cakupan.'],
                    ]);
                }

                if ($groupId !== null && ! in_array((int) $groupId, $groupIds, true)) {
                    throw ApiException::validation('Ada kelompok yang bukan milik pembagian ini.', [
                        'placements' => ['Pilih kelompok dari pembagian ini.'],
                    ]);
                }
            }

            GroupMembership::query()->whereIn('learning_group_id', $groupIds)->delete();

            $now = now();
            $rows = [];
            foreach ($placements as $studentId => $groupId) {
                if ($groupId !== null) {
                    $rows[] = ['learning_group_id' => (int) $groupId, 'student_id' => (int) $studentId, 'created_by' => auth()->id(), 'created_at' => $now, 'updated_at' => $now];
                }
            }
            GroupMembership::query()->insert($rows);

            Audit::record('group_division.draft_saved', self::subject($division), null, self::snapshot($division->load('groups')));

            return $division;
        });
    }

    /**
     * Tetapkan Final (AC-ADM-04.5): setiap siswa Tervalidasi dalam cakupan ditempatkan tepat satu kali dan
     * tidak ada kelompok melebihi C. Keanggotaan mulai berlaku pada tanggal yang dipilih Admin.
     */
    public static function finalize(GroupDivision $division, string $effectiveFrom): GroupDivision
    {
        return DB::transaction(function () use ($division, $effectiveFrom) {
            $division = self::lockedDraft($division);
            $check = self::check($division, null);

            if ($check['unplaced'] !== [] || $check['duplicates'] !== [] || $check['over_capacity'] !== [] || $check['groups'] === []) {
                throw ApiException::conflict(
                    'Pembagian belum dapat ditetapkan Final: setiap siswa harus ditempatkan tepat satu kali dan tidak ada kelompok yang melebihi kapasitas.',
                    ['status' => self::problemMessages($check)],
                    'GROUP_DIVISION_INCOMPLETE',
                );
            }

            GroupMembership::query()
                ->whereIn('learning_group_id', $division->groups()->select('id'))
                ->update(['effective_from' => $effectiveFrom]);

            $division->forceFill([
                'status' => GroupDivisionStatus::Final,
                'finalized_on' => $effectiveFrom,
                'finalized_at' => now(),
                'finalized_by' => auth()->id(),
            ])->save();

            Audit::record('group_division.finalized', self::subject($division), ['status' => 'draft'], ['status' => 'final', 'effective_from' => $effectiveFrom]);

            return $division;
        });
    }

    /**
     * Ganti nama kelompok; nama unik dalam pembagian.
     */
    public static function renameGroup(LearningGroup $group, string $name): LearningGroup
    {
        return DB::transaction(function () use ($group, $name) {
            $name = trim($name);
            $taken = LearningGroup::query()
                ->where('group_division_id', $group->group_division_id)
                ->where('name', $name)
                ->whereKeyNot($group->id)
                ->exists();

            if ($taken) {
                throw ApiException::conflict('Nama kelompok sudah dipakai pada pembagian ini.', ['name' => ['Nama kelompok sudah dipakai.']], 'GROUP_NAME_TAKEN');
            }

            $before = $group->name;
            $group->update(['name' => $name]);
            Audit::record('learning_group.renamed', self::subject($group->division), ['name' => $before], ['name' => $name]);

            return $group;
        });
    }

    /**
     * Pemeriksaan AC-ADM-04.4: siswa belum ditempatkan, siswa di lebih dari satu kelompok, kelompok melebihi C.
     * Tanggal null = keanggotaan Draf; tanggal terisi = keanggotaan yang berlaku pada tanggal itu.
     *
     * @return array{capacity: int, students: int, minimum_groups: int, groups: list<array{id: int, name: string, members: int}>, unplaced: list<int>, duplicates: list<int>, over_capacity: list<int>}
     */
    public static function check(GroupDivision $division, ?CarbonInterface $date): array
    {
        $division->loadMissing('groups');
        $eligible = self::eligibleStudentIds($division, $date ?? today());
        $capacity = $division->capacity();

        $memberships = GroupMembership::query()
            ->whereIn('learning_group_id', $division->groups->modelKeys())
            ->where(fn ($q) => GroupMembership::applyActiveOn($q, $date))
            ->get(['learning_group_id', 'student_id']);

        $byStudent = $memberships->countBy('student_id');
        $byGroup = $memberships->countBy('learning_group_id');

        return [
            'capacity' => $capacity,
            'students' => count($eligible),
            'minimum_groups' => GroupMath::minimumGroups(count($eligible), $capacity),
            'groups' => $division->groups->map(fn (LearningGroup $g) => ['id' => $g->id, 'name' => $g->name, 'members' => (int) ($byGroup[$g->id] ?? 0)])->all(),
            'unplaced' => array_values(array_diff($eligible, $byStudent->keys()->map(fn ($id) => (int) $id)->all())),
            'duplicates' => $byStudent->filter(fn (int $n) => $n > 1)->keys()->map(fn ($id) => (int) $id)->values()->all(),
            'over_capacity' => $byGroup->filter(fn (int $n) => $n > $capacity)->keys()->map(fn ($id) => (int) $id)->values()->all(),
        ];
    }

    /**
     * Siswa yang dihitung N (AC-ADM-04.2): Tervalidasi di kelas cakupan dan aktif pada tanggal itu.
     *
     * @return list<int>
     */
    public static function eligibleStudentIds(GroupDivision $division, CarbonInterface $date): array
    {
        return StudentEnrollment::query()
            ->whereIn('school_class_id', $division->classes()->select('school_classes.id'))
            ->where('status', EnrollmentStatus::Validated)
            ->activeOn($date)
            ->orderBy('id')
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Buat ulang kelompok sesuai G lalu tempatkan siswa merata, urut nama (AC-ADM-04.3).
     */
    private static function applyProposal(GroupDivision $division): void
    {
        $division->loadMissing('classes');
        $students = StudentEnrollment::query()
            ->whereIn('school_class_id', $division->classes->modelKeys())
            ->where('status', EnrollmentStatus::Validated)
            ->activeOn(today())
            ->join('students', 'students.id', '=', 'student_enrollments.student_id')
            ->orderBy('students.normalized_name')
            ->orderBy('students.id')
            ->pluck('students.id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $count = GroupMath::minimumGroups(count($students), $division->capacity());
        $sizes = GroupMath::evenSizes(count($students), $count);

        $division->groups()->delete();

        $offset = 0;
        $now = now();
        foreach ($sizes as $i => $size) {
            $group = $division->groups()->create(['name' => self::defaultName($division, $i), 'sort_order' => $i]);
            $rows = array_map(fn (int $studentId) => [
                'learning_group_id' => $group->id, 'student_id' => $studentId, 'created_by' => auth()->id(), 'created_at' => $now, 'updated_at' => $now,
            ], array_slice($students, $offset, $size));
            GroupMembership::query()->insert($rows);
            $offset += $size;
        }

        $division->unsetRelation('groups');
    }

    /**
     * Nama bawaan "Kelompok A", "Kelompok B", … per pembagian; Admin dapat menggantinya. Huruf melanjut ke
     * "AA", "AB" bila lebih dari 26 kelompok.
     */
    private static function defaultName(GroupDivision $division, int $index): string
    {
        $letters = '';

        for ($n = $index; $n >= 0; $n = intdiv($n, 26) - 1) {
            $letters = chr(ord('A') + $n % 26).$letters;
        }

        return 'Kelompok '.$letters;
    }

    /**
     * Cakupan: kelas milik sekolah dan tahun ajaran ini, bertingkat sama, dan belum masuk pembagian lain.
     *
     * @param  list<int>  $classIds
     * @return Collection<int, SchoolClass>
     */
    private static function resolveScope(School $school, string $academicYear, array $classIds): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $classIds)));
        $classes = SchoolClass::query()->where('school_id', $school->id)->where('academic_year', $academicYear)->whereIn('id', $ids)->get();

        if ($ids === [] || $classes->count() !== count($ids)) {
            throw ApiException::validation('Ada kelas yang tidak terdaftar pada sekolah dan tahun ajaran ini.', [
                'class_ids' => ['Pilih kelas milik sekolah dan tahun ajaran yang sama.'],
            ]);
        }

        if ($classes->pluck('grade')->unique()->count() > 1) {
            throw ApiException::validation('Gabungan kelas harus bertingkat sama.', [
                'class_ids' => ['Pilih kelas dengan tingkat yang sama.'],
            ]);
        }

        $taken = DB::table('group_division_classes')->whereIn('school_class_id', $ids)->pluck('school_class_id')->all();

        if ($taken !== []) {
            $names = $classes->whereIn('id', $taken)->pluck('name')->join(', ');

            throw ApiException::conflict("Kelas {$names} sudah dibagi ke kelompok.", ['class_ids' => ['Kelas sudah dibagi ke kelompok.']], 'CLASS_ALREADY_GROUPED');
        }

        return $classes;
    }

    private static function lockedDraft(GroupDivision $division): GroupDivision
    {
        $division = $division->newQuery()->lockForUpdate()->with('classes')->findOrFail($division->id);

        if ($division->isFinal()) {
            throw ApiException::conflict(
                'Pembagian sudah Final. Ubah anggota lewat perubahan keanggotaan bertanggal berlaku.',
                [],
                'GROUP_DIVISION_FINAL',
            );
        }

        return $division;
    }

    /**
     * @param  array<string, mixed>  $check
     * @return list<string>
     */
    public static function problemMessages(array $check): array
    {
        $messages = [];

        if ($check['groups'] === []) {
            $messages[] = 'Belum ada kelompok.';
        }
        if ($check['unplaced'] !== []) {
            $messages[] = count($check['unplaced']).' siswa belum ditempatkan.';
        }
        if ($check['duplicates'] !== []) {
            $messages[] = count($check['duplicates']).' siswa berada di lebih dari satu kelompok.';
        }
        if ($check['over_capacity'] !== []) {
            $messages[] = count($check['over_capacity'])." kelompok melebihi kapasitas {$check['capacity']}.";
        }

        return $messages;
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(GroupDivision $division): array
    {
        $division->loadMissing(['classes', 'groups']);

        return [
            'scope' => $division->scopeLabel(),
            'laptops_per_group' => $division->laptops_per_group,
            'students_per_laptop' => $division->students_per_laptop,
            'max_members' => $division->max_members,
            'capacity' => $division->capacity(),
            'status' => $division->status->value,
            'groups' => $division->groups->pluck('name')->all(),
        ];
    }

    /**
     * Riwayat pembagian dicatat dengan subjek sekolahnya (pola kelas dan formulir).
     *
     * @return array{type: string, id: int, label: string}
     */
    public static function subject(GroupDivision $division): array
    {
        $division->loadMissing(['school', 'classes']);

        return [
            'type' => (new School)->getMorphClass(),
            'id' => $division->school_id,
            'label' => $division->school->name.' — kelompok '.$division->scopeLabel().' ('.$division->academic_year.')',
        ];
    }
}
