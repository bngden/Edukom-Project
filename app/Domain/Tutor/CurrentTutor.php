<?php

namespace App\Domain\Tutor;

use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pembatas data milik sendiri untuk peran Tentor (TT0.1). Semua query Tentor melewati kelas ini:
 * pengguna Tentor tanpa profil tentor dijawab 404, dan hak atas Pertemuan mengikuti Penugasan Sah
 * (`meeting_tutors.is_valid_assignment`), sehingga Tentor Pengganti = Tentor dengan akses sebatas Pertemuannya.
 */
class CurrentTutor
{
    public static function for(User $user): Tutor
    {
        return Tutor::query()->where('user_id', $user->id)->first() ?? abort(404);
    }

    /**
     * Pertemuan Terbit yang kini menjadi Penugasan Sah tentor ini.
     *
     * @return Builder<Meeting>
     */
    public static function meetings(Tutor $tutor): Builder
    {
        return Meeting::query()
            ->where('status', MeetingStatus::Published->value)
            ->whereHas('tutors', fn (Builder $q) => $q->where('tutor_id', $tutor->id)->where('is_valid_assignment', true));
    }

    /**
     * Satu Pertemuan milik tentor ini; milik tentor lain dijawab 404 agar keberadaannya tidak terungkap.
     */
    public static function meeting(Tutor $tutor, int|string $id): Meeting
    {
        return self::meetings($tutor)->whereKey($id)->firstOrFail();
    }
}
