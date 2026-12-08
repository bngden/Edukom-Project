<?php

namespace App\Domain\Grouping;

use App\Domain\Audit\Audit;
use App\Domain\FollowUp\FollowUps;
use App\Enums\FollowUpCause;
use App\Exceptions\ApiException;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Perubahan keanggotaan setelah pembagian Final (AC-AD-04.4 / AC-ADM-04.6, 04.7): bertanggal berlaku, boleh
 * mundur, dan baris lama ditutup sehingga Pertemuan sebelum tanggal berlaku tetap memakai keanggotaan lama.
 * Penanda Perlu Ditinjau pada Pertemuan terdampak (AC-ADM-04.8) ditambahkan bersama tabel Pertemuan (TA2.3).
 */
class GroupMemberships
{
    /**
     * Tempatkan, pindahkan, atau keluarkan siswa dari kelompok mulai tanggal berlaku.
     *
     * @param  LearningGroup|null  $toGroup  null = keluarkan dari kelompok pembagian ini
     */
    public static function change(GroupDivision $division, Student $student, ?LearningGroup $toGroup, string $effectiveFrom, string $reason): ?GroupMembership
    {
        return DB::transaction(function () use ($division, $student, $toGroup, $effectiveFrom, $reason) {
            $division = $division->newQuery()->lockForUpdate()->with(['groups', 'classes', 'school'])->findOrFail($division->id);
            $date = CarbonImmutable::parse($effectiveFrom)->startOfDay();
            $groupIds = $division->groups->modelKeys();

            if (! $division->isFinal()) {
                throw ApiException::conflict('Pembagian masih Draf; atur anggota lewat Simpan Draf.', [], 'GROUP_DIVISION_DRAFT');
            }

            if ($toGroup !== null && $toGroup->group_division_id !== $division->id) {
                throw ApiException::validation('Kelompok tujuan bukan milik pembagian ini.', ['learning_group_id' => ['Pilih kelompok dari pembagian ini.']]);
            }

            if ($date->lt($division->finalized_on)) {
                throw ApiException::validation('Tanggal berlaku tidak boleh sebelum pembagian ditetapkan Final.', [
                    'effective_from' => ['Tanggal berlaku paling awal '.$division->finalized_on->toDateString().'.'],
                ]);
            }

            if ($toGroup !== null && ! in_array($student->id, GroupDivisions::eligibleStudentIds($division, $date), true)) {
                throw ApiException::validation('Siswa tidak termasuk cakupan pembagian ini pada tanggal tersebut.', ['student_id' => ['Pilih siswa dari kelas dalam cakupan.']]);
            }

            $history = GroupMembership::query()
                ->whereIn('learning_group_id', $groupIds)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->get();

            // Dua perubahan untuk siswa yang sama dengan tanggal berlaku sama ditolak (AC-ADM-04.7).
            $sameDay = $history->contains(fn (GroupMembership $m) => $m->effective_from?->equalTo($date) || $m->ended_on?->equalTo($date));

            if ($sameDay) {
                throw ApiException::conflict(
                    'Sudah ada perubahan keanggotaan untuk siswa ini dengan tanggal berlaku yang sama.',
                    ['effective_from' => ['Pilih tanggal berlaku yang berbeda.']],
                    'GROUP_MEMBERSHIP_CHANGE_EXISTS',
                );
            }

            $current = $history->first(fn (GroupMembership $m) => $m->effective_from->lte($date) && ($m->ended_on === null || $m->ended_on->gt($date)));

            if ($current?->learning_group_id === $toGroup?->id) {
                throw ApiException::conflict(
                    $toGroup === null ? 'Siswa tidak berada di kelompok mana pun pada tanggal tersebut.' : 'Siswa sudah berada di kelompok tersebut.',
                    [],
                );
            }

            // Tanggal mundur: keanggotaan yang mulai setelah tanggal ini tetap berlaku pada gilirannya, jadi
            // baris baru berhenti di awal baris berikutnya.
            $next = $history->filter(fn (GroupMembership $m) => $m->effective_from->gt($date))->sortBy('effective_from')->first();

            $current?->forceFill(['ended_on' => $date->toDateString()])->save();

            $membership = null;
            if ($toGroup !== null) {
                $membership = GroupMembership::query()->create([
                    'learning_group_id' => $toGroup->id,
                    'student_id' => $student->id,
                    'effective_from' => $date->toDateString(),
                    'ended_on' => $next?->effective_from->toDateString(),
                    'reason' => $reason,
                    'created_by' => auth()->id(),
                ]);
            }

            $fromName = $current === null ? null : $division->groups->firstWhere('id', $current->learning_group_id)?->name;

            Audit::record(
                'group_membership.changed',
                GroupDivisions::subject($division),
                ['student' => $student->name, 'group' => $fromName],
                ['student' => $student->name, 'group' => $toGroup?->name, 'effective_from' => $date->toDateString()],
                $reason,
            );

            // Pertemuan kelompok asal dan tujuan sejak tanggal berlaku → Perlu Ditinjau (AC-AD-04.7).
            $toName = $toGroup?->name;
            $what = match (true) {
                $fromName !== null && $toName !== null => "pindah dari {$fromName} ke {$toName}",
                $toName !== null => "masuk ke {$toName}",
                default => "keluar dari {$fromName}",
            };
            FollowUps::reviewMeetings(
                Meeting::query()->whereIn('learning_group_id', array_filter([$current?->learning_group_id, $toGroup?->id]))->whereDate('date', '>=', $date),
                FollowUpCause::GroupMembership,
                ['type' => 'group_division', 'id' => $division->id, 'label' => 'Pembagian kelompok '.$division->school->name],
                "Anggota kelompok berubah mulai {$date->locale('id')->translatedFormat('j M Y')}: {$student->name} {$what}.",
            );

            return $membership;
        });
    }
}
