<?php

namespace App\Domain\Enrollment;

use App\Domain\Audit\Audit;
use App\Domain\FollowUp\FollowUps;
use App\Enums\EnrollmentChangeType;
use App\Enums\EnrollmentStatus;
use App\Enums\FollowUpCause;
use App\Exceptions\ApiException;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\StudentEnrollmentChange;
use App\Models\StudentEnrollmentPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Perubahan keikutsertaan siswa: pindah kelas, keluar, dan kembali ikut
 * (AC-ADM-02.13, 02.14, 02.17).
 *
 * Catatan pembelajaran sebelum tanggal berlaku tidak pernah diubah — setiap perubahan hanya
 * menambah baris riwayat dan menggeser jendela aktif siswa sejak tanggal berlaku.
 */
class EnrollmentChanges
{
    /**
     * Pindah kelas. Kelas tujuan wajib pada sekolah dan tahun ajaran yang sama (AC-ADM-02.13).
     */
    public static function transferClass(
        StudentEnrollment $enrollment,
        SchoolClass $toClass,
        string $effectiveFrom,
        string $confirmationSource,
    ): StudentEnrollmentChange {
        return DB::transaction(function () use ($enrollment, $toClass, $effectiveFrom, $confirmationSource) {
            $enrollment = self::locked($enrollment);
            self::assertNotWithdrawn($enrollment);
            self::assertSameScope($enrollment, $toClass);

            if ($enrollment->school_class_id === $toClass->id) {
                throw ApiException::conflict('Siswa sudah berada di kelas tersebut.');
            }

            $fromClassId = $enrollment->school_class_id;
            $change = self::record($enrollment, EnrollmentChangeType::ClassTransfer, $effectiveFrom, $confirmationSource, [
                'from_class_id' => $fromClassId,
                'to_class_id' => $toClass->id,
            ]);

            // Kelas berlaku sejak tanggal berlaku; Pertemuan sebelumnya tetap memakai kelas lama
            // lewat riwayat perubahan ini (AC-ADM-02.14).
            $enrollment->forceFill(['school_class_id' => $toClass->id])->save();

            Audit::record(
                'student_enrollment.class_transferred',
                self::subject($enrollment),
                ['class_id' => $fromClassId],
                ['class_id' => $toClass->id, 'effective_from' => $change->effective_from->toDateString()],
                $confirmationSource,
            );
            self::flagGroups($enrollment, $change, 'pindah kelas');

            return $change;
        });
    }

    /**
     * Siswa keluar: wajib tanggal berlaku, alasan, dan sumber konfirmasi (AC-ADM-02.13).
     */
    public static function withdraw(
        StudentEnrollment $enrollment,
        string $effectiveFrom,
        string $reason,
        string $confirmationSource,
    ): StudentEnrollmentChange {
        return DB::transaction(function () use ($enrollment, $effectiveFrom, $reason, $confirmationSource) {
            $enrollment = self::locked($enrollment);
            self::assertNotWithdrawn($enrollment);

            $change = self::record($enrollment, EnrollmentChangeType::Withdrawal, $effectiveFrom, $confirmationSource, [
                'reason' => $reason,
            ]);

            $enrollment->forceFill([
                'status' => EnrollmentStatus::Withdrawn,
                'withdrawn_on' => $change->effective_from->toDateString(),
                'withdraw_reason' => $reason,
            ])->save();

            // Periode aktif yang sedang berjalan ditutup pada tanggal berlaku.
            self::currentPeriod($enrollment)?->forceFill(['ended_on' => $change->effective_from->toDateString()])->save();

            Audit::record(
                'student_enrollment.withdrawn',
                self::subject($enrollment),
                ['status' => EnrollmentStatus::Validated->value],
                ['status' => EnrollmentStatus::Withdrawn->value, 'withdrawn_on' => $change->effective_from->toDateString()],
                $reason,
            );
            self::flagGroups($enrollment, $change, 'keluar');

            return $change;
        });
    }

    /**
     * Siswa kembali ikut pada tahun ajaran yang sama: memakai keikutsertaan yang sama, tanpa
     * membuat keikutsertaan baru, dan periode aktif baru disimpan sebagai riwayat (AC-ADM-02.17).
     */
    public static function reactivate(
        StudentEnrollment $enrollment,
        string $effectiveFrom,
        string $confirmationSource,
        ?SchoolClass $toClass = null,
    ): StudentEnrollmentChange {
        return DB::transaction(function () use ($enrollment, $effectiveFrom, $confirmationSource, $toClass) {
            $enrollment = self::locked($enrollment);

            if ($enrollment->status !== EnrollmentStatus::Withdrawn) {
                throw ApiException::conflict('Siswa belum tercatat keluar, jadi tidak perlu diaktifkan kembali.');
            }

            if ($toClass !== null) {
                self::assertSameScope($enrollment, $toClass);
            }

            $change = self::record($enrollment, EnrollmentChangeType::Reactivation, $effectiveFrom, $confirmationSource, [
                'from_class_id' => $enrollment->school_class_id,
                'to_class_id' => $toClass?->id,
            ]);

            $enrollment->forceFill([
                'status' => EnrollmentStatus::Validated,
                'withdrawn_on' => null,
                'withdraw_reason' => null,
                'school_class_id' => $toClass?->id ?? $enrollment->school_class_id,
            ])->save();

            // Periode aktif baru; periode lama tetap tersimpan.
            StudentEnrollmentPeriod::query()->forceCreate([
                'student_enrollment_id' => $enrollment->id,
                'started_on' => $change->effective_from->toDateString(),
            ]);

            Audit::record(
                'student_enrollment.reactivated',
                self::subject($enrollment),
                ['status' => EnrollmentStatus::Withdrawn->value],
                ['status' => EnrollmentStatus::Validated->value, 'effective_from' => $change->effective_from->toDateString()],
                $confirmationSource,
            );
            self::flagGroups($enrollment, $change, 'aktif kembali');

            return $change;
        });
    }

    /**
     * Pertemuan kelompok siswa sejak tanggal berlaku → Perlu Ditinjau (AC-AD-02.9).
     */
    private static function flagGroups(StudentEnrollment $enrollment, StudentEnrollmentChange $change, string $what): void
    {
        $date = $change->effective_from;
        $groupIds = GroupMembership::query()
            ->where('student_id', $enrollment->student_id)
            ->where(fn ($q) => $q->whereNull('ended_on')->orWhere('ended_on', '>', $date->toDateString()))
            ->limit(50)
            ->pluck('learning_group_id');

        if ($groupIds->isEmpty()) {
            return;
        }

        $name = (string) $enrollment->student()->value('name');
        FollowUps::reviewMeetings(
            Meeting::query()->whereIn('learning_group_id', $groupIds)->whereDate('date', '>=', $date),
            FollowUpCause::Enrollment,
            ['type' => 'student_enrollment', 'id' => $enrollment->id, 'label' => $name],
            "Keikutsertaan {$name} berubah mulai {$date->locale('id')->translatedFormat('j M Y')}: {$what}.",
        );
    }

    /**
     * Periode aktif satu keikutsertaan. Keikutsertaan yang belum pernah berubah tidak punya baris
     * periode, jadi periode pertamanya diturunkan dari tanggal mulai ikut.
     *
     * @return list<array{started_on: string, ended_on: string|null}>
     */
    public static function periodsFor(StudentEnrollment $enrollment): array
    {
        $periods = StudentEnrollmentPeriod::query()
            ->where('student_enrollment_id', $enrollment->id)
            ->orderBy('started_on')
            ->get();

        if ($periods->isEmpty()) {
            return [[
                'started_on' => $enrollment->started_on->toDateString(),
                'ended_on' => $enrollment->withdrawn_on?->toDateString(),
            ]];
        }

        return $periods->map(fn (StudentEnrollmentPeriod $p) => [
            'started_on' => $p->started_on->toDateString(),
            'ended_on' => $p->ended_on?->toDateString(),
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private static function record(
        StudentEnrollment $enrollment,
        EnrollmentChangeType $type,
        string $effectiveFrom,
        string $confirmationSource,
        array $attributes,
    ): StudentEnrollmentChange {
        // Dua perubahan dengan tanggal berlaku sama untuk siswa yang sama ditolak (AC-ADM-02.13).
        $duplicate = StudentEnrollmentChange::query()
            ->where('student_enrollment_id', $enrollment->id)
            ->where('effective_from', $effectiveFrom)
            ->exists();

        if ($duplicate) {
            throw ApiException::conflict(
                'Sudah ada perubahan untuk siswa ini dengan tanggal berlaku yang sama.',
                ['effective_from' => ['Pilih tanggal berlaku yang berbeda.']],
                'ENROLLMENT_CHANGE_EXISTS',
            );
        }

        // Tanggal berlaku boleh mundur, tetapi tidak sebelum siswa mulai ikut.
        if ($effectiveFrom < $enrollment->started_on->toDateString()) {
            throw ApiException::validation('Tanggal berlaku tidak boleh sebelum tanggal mulai ikut.', [
                'effective_from' => ['Tanggal berlaku tidak boleh sebelum tanggal mulai ikut.'],
            ]);
        }

        // Periode aktif pertama dibuat saat perubahan pertama, agar riwayatnya lengkap.
        if (! StudentEnrollmentPeriod::query()->where('student_enrollment_id', $enrollment->id)->exists()) {
            StudentEnrollmentPeriod::query()->forceCreate([
                'student_enrollment_id' => $enrollment->id,
                'started_on' => $enrollment->started_on->toDateString(),
            ]);
        }

        return StudentEnrollmentChange::query()->forceCreate([
            'student_enrollment_id' => $enrollment->id,
            'type' => $type,
            'effective_from' => $effectiveFrom,
            'confirmation_source' => $confirmationSource,
            'created_by' => auth()->id(),
            ...$attributes,
        ]);
    }

    private static function currentPeriod(StudentEnrollment $enrollment): ?StudentEnrollmentPeriod
    {
        return StudentEnrollmentPeriod::query()
            ->where('student_enrollment_id', $enrollment->id)
            ->whereNull('ended_on')
            ->orderByDesc('started_on')
            ->first();
    }

    private static function assertNotWithdrawn(StudentEnrollment $enrollment): void
    {
        if ($enrollment->status === EnrollmentStatus::Withdrawn) {
            throw ApiException::conflict('Siswa sudah tercatat keluar; aktifkan kembali terlebih dahulu.');
        }
    }

    private static function assertSameScope(StudentEnrollment $enrollment, SchoolClass $class): void
    {
        if ($class->school_id !== $enrollment->school_id || $class->academic_year !== $enrollment->academic_year) {
            throw ApiException::validation('Kelas tujuan harus pada sekolah dan tahun ajaran yang sama.', [
                'to_class_id' => ['Pilih kelas milik sekolah dan tahun ajaran yang sama.'],
            ]);
        }
    }

    private static function locked(StudentEnrollment $enrollment): StudentEnrollment
    {
        return $enrollment->newQuery()->lockForUpdate()->with('student')->findOrFail($enrollment->id);
    }

    /**
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(StudentEnrollment $enrollment): array
    {
        return [
            'type' => (new School)->getMorphClass(),
            'id' => $enrollment->school_id,
            'label' => 'Siswa '.($enrollment->student->name ?? $enrollment->student_id),
        ];
    }
}
