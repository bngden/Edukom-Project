<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Kelompok belajar dalam satu pembagian (AD-04).
 */
class LearningGroup extends Model
{
    protected $fillable = ['group_division_id', 'name', 'sort_order'];

    /**
     * @return BelongsTo<GroupDivision, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(GroupDivision::class, 'group_division_id');
    }

    /**
     * @return HasMany<GroupMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMembership::class);
    }

    /**
     * Keanggotaan yang berlaku pada tanggal tertentu; null = berlaku untuk pembagian draf.
     *
     * @return HasMany<GroupMembership, $this>
     */
    public function membersOn(?CarbonInterface $date): HasMany
    {
        return $this->memberships()->where(fn (Builder $q) => GroupMembership::applyActiveOn($q, $date));
    }

    /** Kelas "4A, 4B" per kelompok, diisi sekali per pembagian dan dibuang tiap request/tes selesai. */
    private static ?\WeakMap $memos = null;

    /**
     * Nama untuk ditampilkan: "Kelompok A (5A)" atau "Kelompok A (4A, 4B)" untuk kelompok gabungan kelas.
     * Kelas dihitung dari anggota yang masih berlaku pada tahun ajaran pembagian. Nama di database tidak berubah.
     */
    public function label(): string
    {
        $classes = self::classesFor($this);

        return $classes === '' ? (string) $this->name : $this->name.' ('.$classes.')';
    }

    public static function forgetLabels(): void
    {
        self::$memos = new \WeakMap;
    }

    private static function memoFor(object $key): \stdClass
    {
        self::$memos ??= new \WeakMap;

        return self::$memos[$key] ??= (object) ['data' => []];
    }

    private static function classesFor(self $group): string
    {
        // Pemuatan terbatas (group:id,name) tidak membawa group_division_id; ambil dari database bila perlu.
        $divisionId = $group->getAttribute('group_division_id') ?? self::query()->whereKey($group->id)->value('group_division_id');
        $group->setAttribute('group_division_id', $divisionId);

        // Memo terikat pada objek request yang sedang berjalan (WeakMap), jadi tidak bocor ke request atau tes lain.
        $request = request();
        $memo = self::memoFor($request);
        if (! array_key_exists($group->id, $memo->data)) {
            $division = GroupDivision::query()->find($group->group_division_id, ['id', 'school_id', 'academic_year']);

            if ($division === null) {
                return $memo->data[$group->id] = '';
            }

            $ids = self::query()->where('group_division_id', $division->id)->pluck('id');
            $rows = DB::table('group_memberships as gm')
                ->join('student_enrollments as se', fn ($j) => $j->on('se.student_id', '=', 'gm.student_id')
                    ->where('se.school_id', $division->school_id)->where('se.academic_year', $division->academic_year))
                ->join('school_classes as sc', 'sc.id', '=', 'se.school_class_id')
                ->whereIn('gm.learning_group_id', $ids)->whereNull('gm.ended_on')
                ->select('gm.learning_group_id', 'sc.name')->distinct()->get()->groupBy('learning_group_id');

            foreach ($ids as $id) {
                $memo->data[$id] = collect($rows->get($id, []))->pluck('name')->unique()->sort(SORT_NATURAL)->values()->join(', ');
            }
        }

        return $memo->data[$group->id] ?? '';
    }
}
