<?php

namespace Database\Seeders;

use App\Domain\Calendar\NationalHolidays;
use App\Domain\Calendar\NonEffectiveDates;
use App\Domain\Calendar\ScheduleAgreements;
use App\Domain\Calendar\SchoolHours;
use App\Domain\Enrollment\EnrollmentForms;
use App\Domain\Enrollment\SchoolClasses;
use App\Domain\Enrollment\StudentEnrollments;
use App\Domain\Grouping\GroupDivisions;
use App\Domain\Grouping\SessionPlans;
use App\Domain\Program\ProgramAssignments;
use App\Domain\Program\Programs;
use App\Domain\Scheduling\ScheduleDrafts;
use App\Domain\School\SchoolCooperations;
use App\Domain\School\Schools;
use App\Domain\Tutor\TutorDistances;
use App\Domain\Tutor\Tutors;
use App\Enums\DeviceSource;
use App\Enums\DistanceSource;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\LearningGroup;
use App\Models\NationalHoliday;
use App\Models\Program;
use App\Models\ProgramAssignment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Tutor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Data contoh modul Admin untuk uji manual (hanya APP_ENV=local). Jalankan setelah db:seed:
 * php artisan db:seed --class=AdminDemoSeeder. Dilewati bila sekolah demo sudah ada.
 *
 * Semua data dibuat lewat Domain Actions (bukan insert langsung) agar aturan bisnis dan riwayat perubahan ikut
 * berjalan: 3 sekolah mitra (laptop Edukom, komputer sekolah, nonaktif), kerja sama, kelas, formulir, ±70 siswa,
 * katalog dan penetapan program, 5 tentor (satu cuti, satu keluar), jam sekolah, kesepakatan, libur, tanggal tidak
 * efektif, kelompok (Final dan Draf), rencana sesi, dan dua draf jadwal.
 */
class AdminDemoSeeder extends Seeder
{
    private const MARKER = 'SD Negeri 2 Depok (demo)';

    private string $year;

    private CarbonImmutable $semesterStart;

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('AdminDemoSeeder hanya untuk APP_ENV=local.');
        }

        if (School::query()->where('name', self::MARKER)->exists()) {
            $this->command?->info('Data demo Admin sudah ada, dilewati.');

            return;
        }

        $admin = User::query()->where('role', Role::Admin)->where('is_active', true)->first();

        if ($admin === null) {
            throw new RuntimeException('Belum ada akun Admin aktif. Jalankan php artisan db:seed terlebih dahulu.');
        }

        // Riwayat perubahan mencatat Admin sebagai pelaku, sama seperti input lewat halaman.
        Auth::setUser($admin);

        $this->call(PolicyParameterSeeder::class);

        // Tahun ajaran dan semester berjalan (Juli–Desember = Ganjil), agar data relevan dengan hari ini.
        $today = CarbonImmutable::today();
        $start = $today->month >= 7 ? $today->year : $today->year - 1;
        $this->year = $start.'/'.($start + 1);
        $semester = $today->month >= 7 ? Semester::Odd : Semester::Even;
        $this->semesterStart = $semester === Semester::Odd
            ? CarbonImmutable::create($start, 7, 13)
            : CarbonImmutable::create($start + 1, 1, 5);

        $programs = $this->programs();
        [$depok, $kanisius] = $this->schools();
        $tutors = $this->tutors([$depok, $kanisius]);

        $this->calendar($depok, $semester);
        $this->calendar($kanisius, $semester);

        $depokClasses = $this->classesAndStudents($depok, ['4A' => 4, '4B' => 4, '5A' => 5], 14);
        $kanisiusClasses = $this->classesAndStudents($kanisius, ['3A' => 3, '6A' => 6], 10);

        $depokAssignment = $this->assignment($depok, $programs['dasar'], $semester, [$depokClasses['4A'], $depokClasses['4B']]);
        $this->assignment($depok, $programs['lanjut'], $semester, [$depokClasses['5A']]);
        $this->assignment($kanisius, $programs['dasar'], $semester, [$kanisiusClasses['3A']]);
        // Penetapan Belum Lengkap (tanpa kelas), untuk melihat status tersebut.
        ProgramAssignments::create($kanisius, $programs['lanjut'], ['academic_year' => $this->year, 'semester' => $semester->value]);

        $this->agreement($depok, $semester, [$depokClasses['4A'], $depokClasses['4B'], $depokClasses['5A']], [[1, '07.30'], [3, '08.50']]);
        $this->agreement($kanisius, $semester, [$kanisiusClasses['3A'], $kanisiusClasses['6A']], [[2, '08.00']]);

        // Kelompok: 4A + 4B digabung (Final), 5A dibiarkan Draf.
        $final = GroupDivisions::create($depok, [
            'academic_year' => $this->year, 'class_ids' => [$depokClasses['4A']->id, $depokClasses['4B']->id],
            'laptops_per_group' => 8, 'students_per_laptop' => 2, 'max_members' => 15,
        ]);
        GroupDivisions::finalize($final, $this->semesterStart->toDateString());
        GroupDivisions::create($depok, [
            'academic_year' => $this->year, 'class_ids' => [$depokClasses['5A']->id],
            'laptops_per_group' => 8, 'students_per_laptop' => 2, 'max_members' => 15,
        ]);

        SessionPlans::calculate($depok, [
            'academic_year' => $this->year, 'semester' => $semester->value,
            'tutors_per_day' => 2, 'tutors_per_session' => 1, 'laptops_available' => 40,
        ]);

        $this->scheduleDrafts($depok, $semester, $depokAssignment, $final->groups()->get(), $tutors);

        $this->command?->info('Data demo Admin dibuat untuk tahun ajaran '.$this->year.' semester '.$semester->label().'.');
    }

    /**
     * @return array<string, Program>
     */
    private function programs(): array
    {
        return [
            'dasar' => Programs::create(['code' => 'TIK-DASAR', 'name' => 'Dasar Komputer', 'min_grade' => 1, 'max_grade' => 4, 'planned_meetings' => 16]),
            'lanjut' => Programs::create(['code' => 'TIK-LANJUT', 'name' => 'Pemrograman Dasar', 'min_grade' => 5, 'max_grade' => 6, 'planned_meetings' => 14]),
            'ketik' => Programs::create(['code' => 'TIK-KETIK', 'name' => 'Mengetik Sepuluh Jari', 'min_grade' => 3, 'max_grade' => 6, 'planned_meetings' => 8]),
        ];
    }

    /**
     * @return array{0: School, 1: School}
     */
    private function schools(): array
    {
        $depok = Schools::create([
            'name' => self::MARKER, 'npsn' => '20401052', 'address' => 'Jl. Affandi No. 12, Caturtunggal, Kec. Depok',
            'regency' => 'Kab. Sleman', 'contact_name' => 'Dra. Endang Wuryani', 'contact_phone' => '0812-7890-4321',
            'latitude' => -7.768294, 'longitude' => 110.389142, 'geofence_radius_m' => 150,
            'device_source' => DeviceSource::EdukomLaptop->value, 'requires_physical_sheet' => true,
        ]);

        $kanisius = Schools::create([
            'name' => 'SD Kanisius Kalasan (demo)', 'npsn' => '20401107', 'address' => 'Jl. Raya Solo Km 13, Kalasan',
            'regency' => 'Kab. Sleman', 'contact_name' => 'Yohanes Prasetyo', 'contact_phone' => '0813-2222-1100',
            'latitude' => -7.765110, 'longitude' => 110.471230, 'geofence_radius_m' => 120,
            'device_source' => DeviceSource::SchoolComputer->value, 'requires_physical_sheet' => false,
        ]);

        $inactive = Schools::create([
            'name' => 'SD Muhammadiyah Sapen (demo)', 'npsn' => '20403311', 'address' => 'Jl. Bimasakti No. 3, Yogyakarta',
            'regency' => 'Kota Yogyakarta', 'contact_name' => 'Siti Aminah', 'contact_phone' => '0811-555-7788',
            'latitude' => -7.786060, 'longitude' => 110.391540, 'device_source' => DeviceSource::EdukomLaptop->value,
        ]);
        Schools::deactivate($inactive, 'Demo: kerja sama tidak dilanjutkan.');

        // Kerja sama: satu berjalan untuk tiap sekolah aktif, satu lagi yang sudah berakhir untuk Depok.
        $yearStart = (int) substr($this->year, 0, 4);
        foreach ([$depok, $kanisius] as $school) {
            SchoolCooperations::create($school, [
                'academic_year' => $this->year, 'semester_scope' => 'full',
                'start_date' => CarbonImmutable::create($yearStart, 7, 13)->toDateString(),
                'end_date' => CarbonImmutable::create($yearStart + 1, 6, 20)->toDateString(),
                'pic_name' => $school->contact_name, 'pic_phone' => $school->contact_phone,
            ]);
        }
        SchoolCooperations::create($depok, [
            'academic_year' => ($yearStart - 1).'/'.$yearStart, 'semester_scope' => 'even',
            'start_date' => CarbonImmutable::create($yearStart, 1, 5)->toDateString(),
            'end_date' => CarbonImmutable::create($yearStart, 6, 20)->toDateString(),
            'pic_name' => 'Dra. Endang Wuryani',
        ]);

        return [$depok, $kanisius];
    }

    /**
     * Lima tentor: tiga aktif, satu cuti dengan tanggal kembali, satu keluar. Jarak manual ke dua sekolah.
     *
     * @param  list<School>  $schools
     * @return list<Tutor>
     */
    private function tutors(array $schools): array
    {
        $rows = [
            ['TNT-001', 'Rizky Pratama', '0812-1111-2001', -7.7600, 110.3800],
            ['TNT-002', 'Nadia Putri', '0812-1111-2002', -7.7750, 110.4100],
            ['TNT-003', 'Andi Firmansyah', '0812-1111-2003', -7.7900, 110.4500],
            ['TNT-004', 'Dewi Lestari', '0812-1111-2004', -7.8000, 110.3700],
            ['TNT-005', 'Bagas Dwi Santoso', '0812-1111-2005', -7.7500, 110.4300],
        ];

        $tutors = [];
        foreach ($rows as [$code, $name, $phone, $lat, $lng]) {
            $tutors[] = Tutors::create([
                'code' => $code, 'name' => $name, 'phone' => $phone,
                'address' => 'Domisili '.$name.', Kab. Sleman', 'latitude' => $lat, 'longitude' => $lng,
                'bank_name' => 'BRI', 'bank_account_number' => '0123'.substr($code, -3).'4567', 'bank_account_holder' => $name,
            ]);
        }

        $today = CarbonImmutable::today();
        Tutors::changeStatus($tutors[3], ['status' => 'inactive', 'effective_from' => $today->subDays(7)->toDateString(), 'reason_code' => 'leave', 'return_on' => $today->addDays(21)->toDateString()]);
        Tutors::changeStatus($tutors[4], ['status' => 'inactive', 'effective_from' => $today->subDays(30)->toDateString(), 'reason_code' => 'resign']);

        foreach ($tutors as $i => $tutor) {
            foreach ($schools as $j => $school) {
                TutorDistances::set($tutor, $school, 3.5 + $i * 1.2 + $j * 4.0, DistanceSource::Manual, 'Demo: diukur dengan peta');
            }
        }

        return $tutors;
    }

    /**
     * Jam sekolah Senin–Jumat (Jumat lebih pendek, Senin dengan istirahat), satu libur nasional, satu tanggal tidak
     * efektif per tingkat.
     */
    private function calendar(School $school, Semester $semester): void
    {
        SchoolHours::replace($school, $this->year, $semester, [
            ['weekday' => 1, 'starts_at' => '07.00', 'ends_at' => '09.30'],
            ['weekday' => 1, 'starts_at' => '10.00', 'ends_at' => '12.00'],
            ['weekday' => 2, 'starts_at' => '07.00', 'ends_at' => '12.00'],
            ['weekday' => 3, 'starts_at' => '07.00', 'ends_at' => '12.00'],
            ['weekday' => 4, 'starts_at' => '07.00', 'ends_at' => '12.00'],
            ['weekday' => 5, 'starts_at' => '07.00', 'ends_at' => '10.30'],
        ]);

        $examStart = $this->semesterStart->addWeeks(9)->startOfWeek();
        NonEffectiveDates::create($school, [
            'starts_on' => $examStart->toDateString(), 'ends_on' => $examStart->addDays(4)->toDateString(),
            'description' => 'Penilaian Tengah Semester', 'source' => 'Kalender Akademik Resmi',
            'scope' => 'grades', 'grades' => [4, 5, 6], 'all_day' => true,
        ]);

        $holiday = $this->semesterStart->addWeeks(5)->startOfWeek()->addDays(2);
        if (! NationalHoliday::query()->whereDate('date', $holiday)->exists()) {
            NationalHolidays::create(['date' => $holiday->toDateString(), 'name' => 'Libur nasional (demo)']);
        }
    }

    /**
     * Buat kelas, formulir yang mencantumkan semua kelas, dan siswa per kelas.
     *
     * @param  array<string, int>  $classes  nama kelas => tingkat
     * @return array<string, SchoolClass>
     */
    private function classesAndStudents(School $school, array $classes, int $perClass): array
    {
        $created = [];
        foreach ($classes as $name => $grade) {
            $created[$name] = SchoolClasses::create($school, ['academic_year' => $this->year, 'name' => $name, 'grade' => $grade]);
        }

        EnrollmentForms::create($school, [
            'academic_year' => $this->year,
            'received_at' => $this->semesterStart->subDays(10)->toDateString(),
            'class_ids' => array_map(fn (SchoolClass $c) => $c->id, array_values($created)),
            'reference' => 'Formulir pendataan '.$school->name.' '.$this->year,
        ]);

        $first = ['Adit', 'Annisa', 'Bima', 'Citra', 'Dafa', 'Dinda', 'Fajar', 'Gita', 'Hana', 'Ilham', 'Kirana', 'Lutfi', 'Maya', 'Naufal', 'Putri'];
        $last = ['Pratama', 'Lestari', 'Saputra', 'Wulandari', 'Nugroho', 'Ramadhani', 'Kusuma'];
        $n = 0;

        foreach ($created as $className => $class) {
            for ($i = 0; $i < $perClass; $i++, $n++) {
                StudentEnrollments::enroll($school, $this->year, $class, [
                    'name' => $first[$n % count($first)].' '.$last[intdiv($n, count($first)) % count($last)].' '.$className,
                    'nis' => sprintf('%s%03d', substr($school->npsn, -3), $n + 1),
                    'started_on' => $this->semesterStart->toDateString(),
                ]);
            }
        }

        return $created;
    }

    /**
     * @param  list<SchoolClass>  $classes
     */
    private function assignment(School $school, Program $program, Semester $semester, array $classes): ProgramAssignment
    {
        return ProgramAssignments::create($school, $program, [
            'academic_year' => $this->year, 'semester' => $semester->value,
            'class_ids' => array_map(fn (SchoolClass $c) => $c->id, $classes),
            'effective_from' => $this->semesterStart->toDateString(),
            'coordination_note' => 'Demo: disepakati dengan kepala sekolah.',
        ]);
    }

    /**
     * @param  list<SchoolClass>  $classes
     * @param  list<array{0: int, 1: string}>  $slots  [hari ISO, jam mulai]
     */
    private function agreement(School $school, Semester $semester, array $classes, array $slots): void
    {
        ScheduleAgreements::create($school, [
            'academic_year' => $this->year, 'semester' => $semester->value,
            'agreed_on' => $this->semesterStart->subDays(5)->toDateString(),
            'school_representative' => $school->contact_name, 'edukom_representative' => 'Admin Edukom',
            'slots' => array_map(fn (array $s) => ['weekday' => $s[0], 'starts_at' => $s[1]], $slots),
            'class_ids' => array_map(fn (SchoolClass $c) => $c->id, $classes),
        ]);
    }

    /**
     * Dua draf jadwal: satu lengkap (siap diperiksa) dan satu tanpa dasar koordinasi (contoh pemeriksaan ditolak).
     * Pola dimulai Senin depan agar jam mulai belum lewat.
     *
     * @param  iterable<LearningGroup>  $groups
     * @param  list<Tutor>  $tutors
     */
    private function scheduleDrafts(School $school, Semester $semester, ProgramAssignment $assignment, iterable $groups, array $tutors): void
    {
        $nextMonday = CarbonImmutable::today()->next(CarbonImmutable::MONDAY);
        $semesterEnd = $semester === Semester::Odd
            ? CarbonImmutable::create((int) substr($this->year, 0, 4), 12, 31)
            : CarbonImmutable::create((int) substr($this->year, 5, 4), 6, 30);
        $last = $nextMonday->addWeeks(4)->min($semesterEnd);

        if ($nextMonday->gt($semesterEnd)) {
            return;
        }

        $groups = collect($groups)->values();

        foreach ($groups->take(2) as $i => $group) {
            $tutor = $tutors[$i];
            ScheduleDrafts::create($school, [
                'academic_year' => $this->year, 'semester' => $semester->value,
                'program_assignment_id' => $assignment->id, 'learning_group_id' => $group->id,
                'tutor_id' => $tutor->id, 'starts_at' => $i === 0 ? '07.30' : '08.50',
                'weekday' => 1, 'first_date' => $nextMonday->toDateString(), 'last_date' => $last->toDateString(),
                'coordination_notes' => $i === 0 ? [$tutor->id => 'Demo: dikonfirmasi lewat telepon.'] : [],
            ]);
        }
    }
}
