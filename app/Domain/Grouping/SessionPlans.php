<?php

namespace App\Domain\Grouping;

use App\Domain\Audit\Audit;
use App\Domain\Calendar\SchoolCalendar;
use App\Enums\DeviceSource;
use App\Enums\GroupDivisionStatus;
use App\Enums\Semester;
use App\Exceptions\ApiException;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\School;
use App\Models\SchoolHour;
use App\Models\SessionPlan;
use Illuminate\Support\Facades\DB;

/**
 * Rencana sesi satu sekolah per semester (AC-AD-04.5, 04.6 / AC-ADM-04.9–04.11). Dihitung dari kelompok Final,
 * jam sekolah (TA2.1), dan durasi sesi (parameter Owner). Laptop layak pakai (A) dan tentor tersedia per hari (T)
 * diisi Admin sampai modul Aset dan ketersediaan tentor aktif. Rencana disimpan; tidak membentuk jadwal.
 */
class SessionPlans
{
    /**
     * @param  array{academic_year: string, semester: string, tutors_per_day: int, tutors_per_session: int, laptops_available?: int|null}  $data
     */
    public static function calculate(School $school, array $data): SessionPlan
    {
        $semester = Semester::from($data['semester']);
        $duration = SchoolCalendar::sessionMinutes();

        if ($duration === null) {
            throw ApiException::conflict('Durasi sesi belum dikonfigurasi Owner, jadi rencana sesi belum dapat dihitung.', [], 'SESSION_DURATION_NOT_CONFIGURED');
        }

        // Sumber perangkat dari kerja sama tahun ajaran rencana sesi (AC-AD-01.5).
        $schoolComputers = $school->deviceSourceFor($data['academic_year']) === DeviceSource::SchoolComputer;

        if (! $schoolComputers && blank($data['laptops_available'] ?? null)) {
            throw ApiException::validation('Isi jumlah laptop Edukom yang layak pakai.', ['laptops_available' => ['Isi jumlah laptop layak pakai.']]);
        }

        $divisions = GroupDivision::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $data['academic_year'])
            ->where('status', GroupDivisionStatus::Final)
            ->with('groups')
            ->get();

        // flatMap menghasilkan Collection biasa (bukan Eloquent), jadi id diambil dengan pluck, bukan modelKeys.
        $groupIds = $divisions->flatMap->groups->pluck('id')->map(fn ($id) => (int) $id)->all();
        $sizes = GroupMembership::query()
            ->whereIn('learning_group_id', $groupIds)
            ->where(fn ($q) => GroupMembership::applyActiveOn($q, today()))
            ->selectRaw('learning_group_id, count(*) as members')
            ->groupBy('learning_group_id')
            ->pluck('members', 'learning_group_id');

        // u memakai S dari pembagian kelompok terbesar (S per pembagian).
        $largest = 0;
        $studentsPerLaptop = 1;
        foreach ($divisions as $division) {
            foreach ($division->groups as $group) {
                $members = (int) ($sizes[$group->id] ?? 0);
                if ($members > $largest) {
                    [$largest, $studentsPerLaptop] = [$members, $division->students_per_laptop];
                }
            }
        }

        $hours = SchoolCalendar::hours($school, $data['academic_year'], $semester)
            ->groupBy(fn (SchoolHour $h) => $h->weekday->value)
            ->map(fn ($day) => $day->map(fn (SchoolHour $h) => [$h->startMinutes(), $h->endMinutes()])->values()->all())
            ->all();

        $inputs = [
            'groups' => count($groupIds),
            'divisions' => $divisions->count(),
            'largest_group' => $largest,
            'students_per_laptop' => $studentsPerLaptop,
            'tutors_per_day' => (int) $data['tutors_per_day'],
            'tutors_per_session' => (int) $data['tutors_per_session'],
            'laptops_available' => $schoolComputers ? null : (int) $data['laptops_available'],
            'school_computers' => $schoolComputers,
            'session_minutes' => $duration,
            'school_hours' => $hours,
        ];

        $result = GroupMath::sessionPlan(
            $inputs['groups'], $largest, $studentsPerLaptop, $inputs['tutors_per_day'], $inputs['tutors_per_session'],
            $inputs['laptops_available'], $schoolComputers, $duration, $hours,
        );

        if ($inputs['groups'] === 0) {
            $result['shortages'][] = 'Belum ada kelompok Final pada tahun ajaran ini.';
        }

        return DB::transaction(function () use ($school, $data, $semester, $inputs, $result) {
            $plan = SessionPlan::query()->create([
                'school_id' => $school->id,
                'academic_year' => $data['academic_year'],
                'semester' => $semester,
                'inputs' => $inputs,
                'result' => $result,
                'created_by' => auth()->id(),
            ]);

            Audit::record('session_plan.calculated', [
                'type' => (new School)->getMorphClass(),
                'id' => $school->id,
                'label' => $school->name.' — rencana sesi '.$data['academic_year'].' '.$semester->label(),
            ], null, [
                'groups' => $result['groups'], 'parallel' => $result['parallel'], 'sessions' => $result['sessions'], 'days' => $result['days'],
            ]);

            return $plan;
        });
    }

    /**
     * Rencana terakhir satu sekolah per semester (dipakai juga saat menyusun jadwal, AC-ADM-04.11).
     */
    public static function latest(School $school, string $academicYear, Semester $semester): ?SessionPlan
    {
        return SessionPlan::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->latest('id')
            ->first();
    }
}
