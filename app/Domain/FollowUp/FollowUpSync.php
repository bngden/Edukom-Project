<?php

namespace App\Domain\FollowUp;

use App\Domain\Grouping\GroupDivisions;
use App\Domain\Program\ProgramTargets;
use App\Enums\FollowUpCause;
use App\Enums\FollowUpType;
use App\Enums\GroupDivisionStatus;
use App\Enums\MeetingStatus;
use App\Enums\ReplacementStatus;
use App\Enums\ScheduleStatus;
use App\Models\GroupDivision;
use App\Models\Meeting;
use App\Models\NonEffectiveDate;
use App\Models\ReplacementCase;
use App\Models\Schedule;

/**
 * Menyinkronkan butir Daftar Tindak Lanjut yang bersumber dari kondisi data (AD-15, TA7.2): siswa belum ditempatkan,
 * target Pertemuan belum terpenuhi, pengingat tanggal tidak efektif, dan Kasus Penggantian. Butir dibuka bila kondisi
 * ada dan selesai otomatis bila kondisi hilang. Sinkronisasi hanya menulis follow_ups; jadwal tidak pernah diubah (AC-AD-15.5).
 */
class FollowUpSync
{
    /** @return array<string, int> jumlah butir terbuka per jenis */
    public static function run(): array
    {
        return [
            'unplaced_students' => self::unplacedStudents(),
            'target_unmet' => self::targetUnmet(),
            'date_reminder' => self::dateReminders(),
            'replacement_case' => self::replacementCases(),
        ];
    }

    private static function unplacedStudents(): int
    {
        $keep = [];

        foreach (GroupDivision::query()->with('school:id,name')->where('status', GroupDivisionStatus::Draft)->orWhere('status', GroupDivisionStatus::Final)->get() as $division) {
            $unplaced = count(GroupDivisions::check($division, $division->isFinal() ? today() : null)['unplaced']);

            if ($unplaced === 0) {
                continue;
            }

            $keep[] = $key = "unplaced_students:{$division->id}";
            FollowUps::raise($key, [
                'type' => FollowUpType::UnplacedStudents, 'cause' => FollowUpCause::Placement,
                'school_id' => $division->school_id,
                'reason' => "{$unplaced} siswa Belum Ditempatkan pada pembagian kelompok {$division->scopeLabel()} tahun ajaran {$division->academic_year}.",
                'source_type' => 'group_division', 'source_id' => $division->id, 'source_label' => 'Pembagian kelompok '.$division->scopeLabel(),
            ]);
        }

        FollowUps::settle('unplaced_students:', $keep, 'Semua siswa sudah ditempatkan.');

        return count($keep);
    }

    private static function targetUnmet(): int
    {
        $keep = [];

        foreach (Schedule::query()->with('school:id,name')->where('status', ScheduleStatus::Published)->get() as $schedule) {
            $unmet = collect(ProgramTargets::forSchool($schedule->school, $schedule->academic_year, $schedule->semester)['rows'])->where('unmet', true);

            if ($unmet->isEmpty()) {
                continue;
            }

            $keep[] = $key = "target_unmet:{$schedule->id}";
            FollowUps::raise($key, [
                'type' => FollowUpType::TargetUnmet, 'cause' => FollowUpCause::Target,
                'school_id' => $schedule->school_id, 'schedule_id' => $schedule->id,
                'meeting_date' => $schedule->meetings()->whereDate('date', '>=', today())->min('date'),
                'reason' => $unmet->count().' kelompok dan program belum mencapai target Pertemuan: '
                    .$unmet->take(5)->map(fn ($r) => "{$r['group']} {$r['program']} (kurang {$r['shortfall']})")->join(', ').($unmet->count() > 5 ? ', dan lainnya.' : '.'),
                'source_type' => 'schedule', 'source_id' => $schedule->id, 'source_label' => 'Jadwal '.$schedule->periodLabel(),
            ]);
        }

        FollowUps::settle('target_unmet:', $keep, 'Target Pertemuan sudah terpenuhi.');

        return count($keep);
    }

    private static function dateReminders(): int
    {
        $keep = [];
        $days = FollowUps::urgentDays() ?? 7;

        foreach (NonEffectiveDate::query()->with('school:id,name')->whereDate('ends_on', '>=', today())->whereDate('starts_on', '<=', today()->addDays($days))->get() as $date) {
            $count = Meeting::query()->where('school_id', $date->school_id)->where('status', MeetingStatus::Published)
                ->whereBetween('date', [max($date->starts_on, today())->toDateString(), $date->ends_on->toDateString()])->count();

            if ($count === 0) {
                continue;
            }

            $keep[] = $key = "date_reminder:{$date->id}";
            FollowUps::raise($key, [
                'type' => FollowUpType::DateReminder, 'cause' => FollowUpCause::Reminder,
                'school_id' => $date->school_id, 'meeting_date' => max($date->starts_on, today()),
                'reason' => "Tanggal tidak efektif \"{$date->description}\" segera berlaku dan masih ada {$count} Pertemuan Terbit pada rentang itu.",
                'source_type' => 'non_effective_date', 'source_id' => $date->id, 'source_label' => 'Tanggal tidak efektif: '.$date->description,
            ]);
        }

        FollowUps::settle('date_reminder:', $keep, 'Tidak ada lagi Pertemuan Terbit pada rentang tanggal tidak efektif atau tanggal sudah lewat.');

        return count($keep);
    }

    private static function replacementCases(): int
    {
        $keep = [];

        $cases = ReplacementCase::query()->with(['meeting.school:id,name', 'originalTutor:id,name'])
            ->whereIn('status', array_map(fn ($s) => $s->value, ReplacementStatus::open()))->get();

        foreach ($cases as $case) {
            $keep[] = $key = "replacement_case:{$case->id}";
            FollowUps::raise($key, [
                'type' => FollowUpType::ReplacementCase, 'cause' => FollowUpCause::Replacement,
                'school_id' => $case->meeting->school_id, 'schedule_id' => $case->meeting->schedule_id, 'meeting_id' => $case->meeting_id,
                'learning_group_id' => $case->meeting->learning_group_id, 'meeting_date' => $case->meeting->date,
                'reason' => "Kasus Penggantian {$case->status->label()} untuk tentor {$case->originalTutor?->name}.",
                'source_type' => 'replacement_case', 'source_id' => $case->id, 'source_label' => 'Kasus Penggantian #'.$case->id,
            ]);
        }

        FollowUps::settle('replacement_case:', $keep, 'Kasus Penggantian sudah ditangani.');

        return count($keep);
    }
}
