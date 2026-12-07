<?php

namespace App\Domain\Program;

use App\Domain\Audit\Audit;
use App\Exceptions\ApiException;
use App\Models\Program;
use Illuminate\Support\Facades\DB;

/**
 * Aksi Admin atas katalog program (AD-03).
 */
class Programs
{
    private const AUDITED = ['code', 'name', 'min_grade', 'max_grade', 'planned_meetings', 'is_active'];

    /**
     * @param  array{code: string, name: string, min_grade: int, max_grade: int, planned_meetings: int}  $data
     */
    public static function create(array $data): Program
    {
        return DB::transaction(function () use ($data) {
            self::assertGradeRange($data['min_grade'], $data['max_grade']);

            $program = Program::query()->forceCreate([...$data, 'is_active' => true]);

            Audit::record('program.created', $program, null, $program->only(self::AUDITED));

            return $program;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(Program $program, array $data): Program
    {
        return DB::transaction(function () use ($program, $data) {
            self::assertGradeRange(
                $data['min_grade'] ?? $program->min_grade,
                $data['max_grade'] ?? $program->max_grade,
            );

            $before = $program->only(array_keys($data));
            $program->update($data);
            $program->refresh();

            Audit::record('program.updated', $program, $before, $program->only(array_keys($data)));

            return $program;
        });
    }

    public static function deactivate(Program $program, ?string $reason = null): void
    {
        self::setActive($program, false, $reason);
    }

    public static function activate(Program $program): void
    {
        self::setActive($program, true, null);
    }

    /**
     * Program yang sudah dipakai kesepakatan atau jadwal tidak dapat dihapus, hanya dinonaktifkan (AC-AD-03.2).
     */
    public static function delete(Program $program): void
    {
        DB::transaction(function () use ($program) {
            $program = $program->newQuery()->lockForUpdate()->findOrFail($program->id);

            if ($program->isUsed()) {
                throw ApiException::conflict(
                    'Program sudah dipakai pada kesepakatan atau jadwal, hanya dapat dinonaktifkan.',
                    [],
                    'REFERENCE_IN_USE',
                );
            }

            Audit::record('program.deleted', $program, $program->only(self::AUDITED), null);
            $program->delete();
        });
    }

    private static function assertGradeRange(int $min, int $max): void
    {
        if ($min > $max) {
            throw ApiException::validation('Tingkat minimum tidak boleh lebih besar daripada tingkat maksimum.', [
                'min_grade' => ['Tingkat minimum tidak boleh lebih besar daripada tingkat maksimum.'],
            ]);
        }
    }

    private static function setActive(Program $program, bool $active, ?string $reason): void
    {
        DB::transaction(function () use ($program, $active, $reason) {
            $program = $program->newQuery()->lockForUpdate()->findOrFail($program->id);

            if ($program->is_active === $active) {
                throw ApiException::conflict($active ? 'Program sudah aktif.' : 'Program sudah nonaktif.');
            }

            $program->forceFill(['is_active' => $active, 'deactivated_at' => $active ? null : now()])->save();

            Audit::record(
                'program.'.($active ? 'activated' : 'deactivated'),
                $program,
                ['is_active' => ! $active],
                ['is_active' => $active],
                $reason,
            );
        });
    }
}
