<?php

namespace App\Console\Commands;

use App\Domain\Administration\AssessmentActivities;
use App\Domain\Administration\DocumentObligations;
use App\Domain\Administration\DocumentReviews;
use App\Domain\Administration\TutorDocuments;
use App\Domain\Attendance\AttendanceCheckIns;
use App\Domain\Attendance\AttendanceCorrections;
use App\Domain\Attendance\AttendanceValidation;
use App\Domain\Attendance\TutorClarifications;
use App\Domain\Calendar\NationalHolidays;
use App\Domain\Calendar\NonEffectiveDates;
use App\Domain\Calendar\ScheduleAgreements;
use App\Domain\Calendar\SchoolHours;
use App\Domain\Enrollment\EnrollmentForms;
use App\Domain\Enrollment\SchoolClasses;
use App\Domain\Enrollment\StudentEnrollments;
use App\Domain\Grouping\GroupDivisions;
use App\Domain\Grouping\SessionPlans;
use App\Domain\Honorarium\HonorRates;
use App\Domain\Payroll\PayrollCalculation;
use App\Domain\Payroll\PayrollObjections;
use App\Domain\Payroll\PayrollPayments;
use App\Domain\Payroll\PayrollSlips;
use App\Domain\Payroll\PayrollSubmission;
use App\Domain\Payroll\PeriodRecap;
use App\Domain\Payroll\TutorPayslips;
use App\Domain\Program\Programs;
use App\Domain\Reporting\MeetingReportReviews;
use App\Domain\Reporting\TutorReports;
use App\Domain\Scheduling\MeetingChanges;
use App\Domain\Scheduling\ScheduleChecks;
use App\Domain\Scheduling\Schedules;
use App\Domain\School\SchoolCooperations;
use App\Domain\School\Schools;
use App\Domain\Tutor\TutorAssessments;
use App\Domain\Tutor\TutorAvailabilities;
use App\Domain\Tutor\TutorDistances;
use App\Domain\Tutor\Tutors;
use App\Enums\AttendanceStatus;
use App\Enums\DeviceSource;
use App\Enums\DistanceSource;
use App\Enums\MeetingCancelCategory;
use App\Enums\ObjectionSubject;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\Attendance;
use App\Models\DocumentObligation;
use App\Models\DocumentSubmission;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\MeetingTutor;
use App\Models\NationalHoliday;
use App\Models\PayrollAdjustment;
use App\Models\PayrollLine;
use App\Models\PayrollObjection;
use App\Models\PayrollPayment;
use App\Models\PayrollSlip;
use App\Models\Program;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Tutor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Simulasi alur penuh (data master -> presensi -> laporan -> honorarium -> pembayaran) ke database DEMO.
 * Hanya berjalan bila APP_ENV=local dan database = db_edukom_demo. Setiap langkah dicatat PASS/FAIL/GAP;
 * FAIL tidak menghentikan langkah lain yang independen.
 *
 * Pakai: php artisan --env=demo demo:full-flow
 */
class DemoFullFlow extends Command
{
    protected $signature = 'demo:full-flow {--month= : Bulan payroll (Y-m); default bulan lalu} {--reset : Hapus SEMUA baris data demo (kecuali migrations) sebelum mulai}';

    protected $description = 'Simulasi alur penuh Edukom ke db_edukom_demo dengan log PASS/FAIL/GAP';

    /** @var list<array{phase: string, step: string, status: string, detail: string}> */
    private array $log = [];

    private string $phase = '';

    private string $year = '2026/2027';

    private CarbonImmutable $monthStart;

    /** @var array<string, string> */
    private array $passwords = [];

    /** @var list<School> */
    private array $schools = [];

    /** @var list<Tutor> */
    private array $tutors = [];

    private ?User $admin = null;

    private ?User $owner = null;

    private array $programs = [];

    public function handle(): int
    {
        $db = DB::connection()->getDatabaseName();
        if (config('app.env') !== 'local' || $db !== 'db_edukom_demo') {
            $this->error("Ditolak: butuh APP_ENV=local dan database db_edukom_demo (sekarang env=".config('app.env').", db={$db}). Jalankan dengan --env=demo.");

            return self::FAILURE;
        }
        if ($this->option('reset')) {
            $this->resetData();
        }
        if (User::query()->where('email', 'owner@edukom.test')->exists()) {
            $this->warn('Data demo sudah ada (owner@edukom.test). Untuk mengulang, kosongkan skema demo secara manual (migrate:fresh --env=demo) lalu jalankan ulang.');

            return self::SUCCESS;
        }

        // --env=demo membuat app()->environment() bernama "demo"; seeder lama memeriksa 'local'.
        app()->detectEnvironment(fn () => 'local');
        $this->monthStart = $this->option('month') ? CarbonImmutable::parse($this->option('month').'-01') : CarbonImmutable::today()->subMonthNoOverflow()->startOfMonth();
        $this->info('Bulan payroll: '.$this->monthStart->format('Y-m'));

        $this->phase_run('0 Persiapan', 'Seeder acuan (kebijakan, komponen honor, jenis perangkat)', function () {
            foreach ([\Database\Seeders\PolicyParameterSeeder::class, \Database\Seeders\HonorComponentSeeder::class, \Database\Seeders\DeviceTypeSeeder::class] as $s) {
                (new $s)->run();
            }
        });
        $this->phase_run('0 Persiapan', 'Jenis dokumen (data awal dari migrasi, dipulihkan bila kosong)', function () {
            if (\App\Models\DocumentType::query()->exists()) {
                return 'sudah ada';
            }
            $now = now();
            $types = [
                ['calendar', 'Kalender Akademik', 'yearly', 'school', 30, ['Sesuai kalender sekolah mitra', 'Tahun ajaran benar'], ['pdf', 'jpg', 'png'], false],
                ['prota', 'PROTA', 'yearly', 'program', 30, ['Mencakup seluruh program yang diampu', 'Pembagian per semester benar'], ['pdf', 'docx'], true],
                ['time_allocation', 'Alokasi Waktu', 'semester', 'program', 30, ['Jumlah pertemuan sesuai jadwal'], ['pdf', 'docx', 'xlsx'], false],
                ['prosem', 'PROSEM', 'semester', 'program', 30, ['Materi per pertemuan terisi'], ['pdf', 'docx', 'xlsx'], true],
                ['syllabus', 'Silabus', 'semester', 'program', 30, ['Kompetensi dan indikator terisi'], ['pdf', 'docx'], true],
                ['module', 'Modul Pembelajaran', 'semester', 'program', 30, ['Sesuai silabus', 'Dapat dibuka'], ['pdf', 'docx', 'pptx'], true],
            ];
            foreach ($types as [$code, $name, $period, $scope, $due, $criteria, $ext, $bonus]) {
                DB::table('document_types')->insert(['code' => $code, 'name' => $name, 'period' => $period, 'scope' => $scope, 'due_days' => $due,
                    'criteria' => json_encode($criteria), 'accepted_extensions' => json_encode($ext), 'is_bonus_requirement' => $bonus, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }

            return '6 jenis dipulihkan (salinan data awal migrasi 2026_12_14_000001).';
        });
        $this->phase_run('1 Akun', 'Buat akun Owner, Admin, Kurir, Teknisi', fn () => $this->accounts());
        Auth::setUser($this->admin);
        $this->phase_run('2 Master', 'Program, sekolah, kerja sama, kalender', fn () => $this->master());
        $this->phase_run('2 Master', 'Tentor, ketersediaan, jarak', fn () => $this->tutorsAndDistances());
        $this->phase_run('2 Master', 'Kelas, formulir, ~150 siswa', fn () => $this->students());
        $this->phase_run('3 Jadwal', 'Pembagian kelompok, kesepakatan, rencana sesi, jadwal terbit', fn () => $this->scheduling());
        $this->phase_run('3 Jadwal', 'Batal / jadwal ulang Pertemuan', fn () => $this->meetingChanges());
        $this->phase_run('4 Presensi', 'Check-in / koreksi / klarifikasi sebulan penuh', fn () => $this->attendance());
        $this->phase_run('5 Laporan', 'Penilaian, laporan tentor, verifikasi Admin', fn () => $this->reports());
        $this->phase_run('6 Dokumen', 'Kewajiban dokumen, unggah tentor, verifikasi Admin', fn () => $this->documents());
        $this->phase_run('7 Inventaris', 'Perangkat, distribusi Kurir, laporan kendala, tiket Teknisi', fn () => $this->inventory());
        $this->payroll();
        $this->phase_run('9 HTTP', 'Smoke GET halaman penting per peran', fn () => $this->smoke());

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        $this->summary();

        return self::SUCCESS;
    }

    /** Hapus isi semua tabel (bukan DROP/TRUNCATE; skema tetap) di db_edukom_demo saja. */
    private function resetData(): void
    {
        if (DB::connection()->getDatabaseName() !== 'db_edukom_demo') {
            return;
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $n = 0;
        foreach (DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') as $row) {
            $t = array_values((array) $row)[0];
            if ($t === 'migrations') {
                continue;
            }
            try {
                $n += DB::table($t)->delete();
            } catch (Throwable) {
                // tabel append-only (mis. audit_logs) sengaja dilewati
            }
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        $this->warn("Reset: {$n} baris dihapus dari db_edukom_demo.");
    }

    // ------------------------------------------------------------------ infrastruktur

    private function phase_run(string $phase, string $step, callable $fn): mixed
    {
        $this->phase = $phase;
        try {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
            $r = $fn();
            $this->record('PASS', $step, is_string($r) ? $r : '');

            return $r;
        } catch (Throwable $e) {
            $this->record('FAIL', $step, class_basename($e).': '.Str::limit($e->getMessage(), 400).' @'.basename($e->getFile()).':'.$e->getLine());
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();

            return null;
        }
    }

    private function record(string $status, string $step, string $detail = ''): void
    {
        $this->log[] = ['phase' => $this->phase, 'step' => $step, 'status' => $status, 'detail' => $detail];
        $line = "[{$status}] {$this->phase} | {$step}".($detail !== '' ? " — {$detail}" : '');
        $status === 'FAIL' ? $this->error($line) : ($status === 'GAP' ? $this->warn($line) : $this->line($line));
    }

    private function gap(string $step, string $detail): void
    {
        $this->record('GAP', $step, $detail);
    }

    /** Coba satu aksi kecil di dalam fase; catat PASS/FAIL tanpa menghentikan fase. */
    private function sub(string $step, callable $fn): mixed
    {
        try {
            $r = $fn();
            $this->record('PASS', $step, is_string($r) ? $r : '');

            return $r;
        } catch (Throwable $e) {
            $this->record('FAIL', $step, class_basename($e).': '.Str::limit($e->getMessage(), 300));

            return null;
        }
    }

    /** Aksi yang SENGAJA diharapkan ditolak aplikasi (aturan bisnis). */
    private function expectReject(string $step, callable $fn): void
    {
        try {
            $fn();
            $this->record('FAIL', $step, 'Seharusnya ditolak aplikasi, tetapi berhasil.');
        } catch (Throwable $e) {
            $this->record('PASS', $step, 'Ditolak sesuai aturan: '.Str::limit($e->getMessage(), 200));
        }
    }

    private function actAs(?User $u): void
    {
        if ($u) {
            Auth::setUser($u);
        }
    }

    private function now(CarbonImmutable $t): void
    {
        Carbon::setTestNow($t);
        CarbonImmutable::setTestNow($t);
    }

    private function userOf(Tutor $t): User
    {
        return User::query()->findOrFail($t->fresh()->user_id);
    }

    private function pwd(string $key): string
    {
        return $this->passwords[$key] ??= Str::password(16, true, true, false, false);
    }

    // ------------------------------------------------------------------ 1 akun

    private function accounts(): string
    {
        $this->owner = User::query()->create(['email' => 'owner@edukom.test', 'name' => 'Owner Edukom', 'role' => Role::Owner, 'password' => $this->pwd('owner'), 'is_active' => true]);
        $this->admin = User::query()->create(['email' => 'admin@edukom.test', 'name' => 'Admin Edukom', 'role' => Role::Admin, 'password' => $this->pwd('admin'), 'is_active' => true]);
        User::query()->create(['email' => 'krr001@edukom.test', 'name' => 'Kurir Demo', 'role' => Role::Kurir, 'password' => $this->pwd('krr001'), 'is_active' => true]);
        User::query()->create(['email' => 'tkn001@edukom.test', 'name' => 'Teknisi Demo', 'role' => Role::Teknisi, 'password' => $this->pwd('tkn001'), 'is_active' => true]);

        return '4 akun dibuat (tentor dibuat lewat Tutors::create di fase 2).';
    }

    private function writeAccounts(): void
    {
        $lines = ["# Akun demo Edukom (db_edukom_demo, port 8003) — JANGAN dikomit", ''];
        foreach ($this->passwords as $k => $p) {
            $email = in_array($k, ['owner', 'admin'], true) ? "{$k}@edukom.test" : "{$k}@edukom.test";
            $lines[] = sprintf('%-24s %s', $email, $p);
        }
        $path = storage_path('app/demo-accounts.txt');
        file_put_contents($path, implode("\n", $lines)."\n");
        @chmod($path, 0600);
    }

    // ------------------------------------------------------------------ 2 master

    private function master(): string
    {
        $this->programs = [
            'dasar' => Programs::create(['code' => 'TIK-DASAR', 'name' => 'Dasar Komputer', 'min_grade' => 1, 'max_grade' => 4, 'planned_meetings' => 16]),
            'lanjut' => Programs::create(['code' => 'TIK-LANJUT', 'name' => 'Pemrograman Dasar', 'min_grade' => 5, 'max_grade' => 6, 'planned_meetings' => 14]),
            'ketik' => Programs::create(['code' => 'TIK-KETIK', 'name' => 'Mengetik Sepuluh Jari', 'min_grade' => 3, 'max_grade' => 6, 'planned_meetings' => 8]),
        ];
        // koordinat dasar di sekitar Sleman/Yogyakarta; jarak tentor sengaja bervariasi
        $defs = [
            ['SD Negeri 2 Depok (demo)', '20401052', -7.768294, 110.389142, 'Kab. Sleman', 150],
            ['SD Kanisius Kalasan (demo)', '20401107', -7.765110, 110.471230, 'Kab. Sleman', 120],
            ['SD Negeri Ngaglik 1 (demo)', '20401231', -7.714000, 110.389000, 'Kab. Sleman', 150],
            ['SD Muhammadiyah Wirobrajan (demo)', '20403001', -7.800400, 110.350300, 'Kota Yogyakarta', 100],
            ['SD Negeri Banguntapan (demo)', '20402010', -7.832000, 110.409000, 'Kab. Bantul', 200],
            ['SD Tarakanita Gamping (demo)', '20401777', -7.797000, 110.322000, 'Kab. Sleman', 150],
        ];
        foreach ($defs as $i => [$name, $npsn, $lat, $lng, $regency, $radius]) {
            $s = Schools::create(['name' => $name, 'npsn' => $npsn, 'address' => 'Jl. Contoh No. '.($i + 1).', '.$regency, 'regency' => $regency,
                'pic_name' => 'PIC '.($i + 1), 'contact_phone' => '0812-0000-10'.$i.'0', 'latitude' => $lat, 'longitude' => $lng, 'geofence_radius_m' => $radius,
                'requires_physical_sheet' => $i % 2 === 0]);
            SchoolCooperations::create($s, ['academic_year' => $this->year, 'start_date' => '2026-07-13', 'end_date' => '2027-06-20',
                'device_source' => ($i === 1 ? DeviceSource::SchoolComputer : DeviceSource::EdukomLaptop)->value, 'document_number' => $i === 1 ? null : sprintf('%03d/EJA-MOU/VII/2026', 14 + $i)]);
            SchoolHours::replace($s, $this->year, Semester::Odd, collect(range(1, 5))->map(fn ($d) => ['weekday' => $d, 'starts_at' => '07.00', 'ends_at' => $d === 5 ? '12.00' : '13.00'])->all());
            $this->schools[] = $s;
        }
        // Tanggal tidak efektif (ujian kelas 4-6) dan libur nasional di bulan payroll.
        NonEffectiveDates::create($this->schools[0], ['starts_on' => $this->monthStart->addDays(13)->toDateString(), 'ends_on' => $this->monthStart->addDays(13)->toDateString(),
            'description' => 'Ujian sekolah (demo)', 'source' => 'Kalender Akademik', 'scope' => 'whole_school', 'all_day' => true]);
        NonEffectiveDates::create($this->schools[2], ['starts_on' => $this->monthStart->addDays(20)->toDateString(), 'ends_on' => $this->monthStart->addDays(21)->toDateString(),
            'description' => 'Kegiatan sekolah / porseni (demo)', 'source' => 'Surat sekolah', 'scope' => 'whole_school', 'all_day' => true]);
        $holiday = $this->monthStart->addDays(9); // 10 (Hari Pahlawan, Selasa 2026-11-10)
        if (! NationalHoliday::query()->whereDate('date', $holiday)->exists()) {
            NationalHolidays::create(['date' => $holiday->toDateString(), 'name' => 'Libur nasional (demo)']);
        }

        return count($this->schools).' sekolah, 3 program.';
    }

    private function tutorsAndDistances(): string
    {
        $rows = [
            ['Rizky Pratama', -7.7600, 110.3800], ['Nadia Putri', -7.7750, 110.4100], ['Andi Firmansyah', -7.7900, 110.4500],
            ['Dewi Lestari', -7.8000, 110.3700], ['Bagas Dwi Santoso', -7.7500, 110.4300], ['Citra Maharani', -7.8100, 110.3400],
        ];
        foreach ($rows as $i => [$name, $lat, $lng]) {
            $code = sprintf('TNT-%03d', $i + 1);
            $t = Tutors::create(['code' => $code, 'name' => $name, 'phone' => '0812-1111-20'.sprintf('%02d', $i + 1), 'email' => sprintf('tnt%03d@edukom.test', $i + 1),
                'address' => 'Domisili '.$name.', DIY', 'latitude' => $lat, 'longitude' => $lng,
                'bank_name' => 'BRI', 'bank_account_number' => '0123'.sprintf('%03d', $i + 1).'4567', 'bank_account_holder' => $name]);
            $this->tutors[] = $t;
            $u = $this->userOf($t);
            $u->forceFill(['password' => $this->pwd(sprintf('tnt%03d', $i + 1)), 'is_active' => true, 'email_verified_at' => now()])->save();
        }
        $this->writeAccounts();
        $this->actAs($this->admin);
        $n = 0;
        foreach ($this->tutors as $i => $t) {
            $this->sub('Ketersediaan '.$t->code, fn () => TutorAvailabilities::confirm($t, $this->userOf($t), collect(range(1, 5))->map(fn ($d) => [
                'weekday' => $d, 'starts_at' => '07:00', 'ends_at' => '14:00', 'valid_from' => '2026-07-01', 'valid_until' => '2027-06-30', 'note' => 'Demo'])->all()));
            foreach ($this->schools as $j => $s) {
                // GAP disengaja: pasangan tnt003 x sekolah 3 tidak diisi agar alur "jarak belum tersedia" teruji.
                if ($i === 2 && $j === 2) {
                    continue;
                }
                $km = [3.5, 6.0, 8.5, 11.0, 14.5, 22.0][($i + $j) % 6];
                TutorDistances::set($t, $s, $km, $j % 2 ? DistanceSource::Manual : DistanceSource::Manual, 'Demo: diukur lewat peta rute jalan');
                $n++;
            }
        }

        return count($this->tutors)." tentor, {$n} jarak tentor-sekolah (1 sengaja kosong).";
    }

    private function students(): string
    {
        $first = ['Adit', 'Annisa', 'Bima', 'Citra', 'Dafa', 'Dinda', 'Fajar', 'Gita', 'Hana', 'Ilham', 'Kirana', 'Lutfi', 'Maya', 'Naufal', 'Putri', 'Rangga', 'Salsa', 'Tegar', 'Umi', 'Vino', 'Wulan', 'Yoga', 'Zahra', 'Arif', 'Bella'];
        $last = ['Pratama', 'Lestari', 'Saputra', 'Wulandari', 'Nugroho', 'Ramadhani', 'Kusuma', 'Hidayat', 'Santoso', 'Permata'];
        $n = 0;
        $classes = [];
        foreach ($this->schools as $si => $school) {
            $created = [];
            foreach (['4A' => 4, '4B' => 4, '5A' => 5] as $name => $grade) {
                $created[$name] = SchoolClasses::create($school, ['academic_year' => $this->year, 'name' => $name, 'grade' => $grade]);
            }
            $classes[$si] = $created;
            EnrollmentForms::create($school, ['academic_year' => $this->year, 'received_at' => '2026-07-03', 'class_ids' => array_map(fn ($c) => $c->id, array_values($created)),
                'reference' => 'Formulir pendataan '.$school->name]);
            foreach ($created as $cn => $class) {
                for ($i = 0; $i < ($cn === '4A' ? 9 : 8); $i++, $n++) {
                    $nm = $first[$n % count($first)].' '.$last[intdiv($n, count($first)) % count($last)].' '.$cn.'-'.($si + 1);
                    StudentEnrollments::enroll($school, $this->year, $class, ['name' => $nm, 'nis' => sprintf('%02d%03d', $si + 1, $n + 1), 'started_on' => '2026-07-13']);
                }
            }
        }
        $this->gap('Impor siswa CSV', 'StudentImport::run belum diuji karena butuh UploadedFile CSV; siswa didaftarkan lewat StudentEnrollments::enroll (jalur yang sama dipakai impor).');

        return "{$n} siswa terdaftar (25/sekolah).";
    }

    // ------------------------------------------------------------------ 3 jadwal

    private function scheduling(): string
    {
        $this->actAs($this->admin);
        $semStart = CarbonImmutable::parse('2026-07-13');
        // Aplikasi membuang tanggal yang sudah lewat saat jadwal disusun, sehingga penyusunan disimulasikan
        // pada tanggal mundur (12 hari sebelum bulan payroll). Dicatat sebagai GAP di laporan.
        $this->now($this->monthStart->subDays(12)->setTime(9, 0));
        $agStart = $this->monthStart->startOfWeek()->subWeek(); // Senin sebelum bulan payroll, agar bulan payroll terisi penuh
        $made = 0;
        $tutorCursor = 0;
        foreach ($this->schools as $si => $school) {
            $classes = SchoolClass::query()->where('school_id', $school->id)->where('academic_year', $this->year)->orderBy('name')->get()->keyBy('name');
            $d1 = GroupDivisions::create($school, ['academic_year' => $this->year, 'class_ids' => [$classes['4A']->id, $classes['4B']->id], 'laptops_per_group' => 8, 'students_per_laptop' => 2, 'max_members' => 15]);
            GroupDivisions::finalize($d1, $semStart->toDateString());
            $d2 = GroupDivisions::create($school, ['academic_year' => $this->year, 'class_ids' => [$classes['5A']->id], 'laptops_per_group' => 8, 'students_per_laptop' => 2, 'max_members' => 15]);
            GroupDivisions::finalize($d2, $semStart->toDateString());
            $rows = [];
            $wd = 1 + ($si % 5);
            foreach ($d1->groups()->orderBy('sort_order')->get() as $gi => $g) {
                $rows[] = ['program_id' => $this->programs['dasar']->id, 'learning_group_id' => $g->id, 'weekday' => $wd, 'starts_at' => $gi === 0 ? '07.30' : '09.00'];
                $rows[] = ['program_id' => $this->programs['ketik']->id, 'learning_group_id' => $g->id, 'weekday' => 1 + (($si + 2) % 5), 'starts_at' => $gi === 0 ? '07.30' : '09.00'];
            }
            foreach ($d2->groups()->orderBy('sort_order')->get() as $g) {
                $rows[] = ['program_id' => $this->programs['lanjut']->id, 'learning_group_id' => $g->id, 'weekday' => 1 + (($si + 1) % 5), 'starts_at' => '10.30'];
            }
            $agreement = ScheduleAgreements::create($school, ['academic_year' => $this->year, 'semester' => Semester::Odd->value, 'starts_on' => $agStart->toDateString(),
                'agreed_on' => '2026-07-10', 'school_representative' => $school->pic_name, 'edukom_representative' => 'Admin Edukom', 'rows' => $rows],
                UploadedFile::fake()->create('blanko-kesepakatan.pdf', 24, 'application/pdf'));
            $this->sub('Rencana sesi '.$school->name, fn () => SessionPlans::calculate($school, ['academic_year' => $this->year, 'semester' => 'odd', 'tutors_per_day' => 2, 'tutors_per_session' => 1, 'laptops_available' => 60]));
            $schedule = Schedules::create($agreement);
            foreach ($agreement->rows()->get() as $row) {
                $ok = false;
                for ($try = 0; $try < count($this->tutors) && ! $ok; $try++) {
                    $t = $this->tutors[($tutorCursor + $try) % count($this->tutors)];
                    try {
                        // Tanggal yang sudah lewat memerlukan dasar koordinasi (aturan aplikasi).
                        $sr = Schedules::assignRow($schedule, $row, ['tutor_id' => $t->id, 'coordination_notes' => [$t->id => 'Demo: koordinasi lewat telepon, tentor bersedia.']]);
                        $mids = $sr->meetings()->pluck('id')->map(fn ($i) => (int) $i)->all();
                        $res = ScheduleChecks::forSchedule($schedule->fresh());
                        $bad = [];
                        foreach ($mids as $mid) {
                            foreach ($res[$mid] ?? [] as $chk => $v) {
                                if (($v['result'] ?? '') === 'failed') {
                                    $bad[] = $chk.': '.($v['messages'][0] ?? '');
                                }
                            }
                        }
                        if ($bad === []) {
                            $ok = true;
                            $tutorCursor = ($tutorCursor + $try + 1) % count($this->tutors);
                        } else {
                            $last = 'Tidak Lolos: '.Str::limit(implode(' | ', array_unique($bad)), 220);
                        }
                    } catch (Throwable $e) {
                        $last = $e->getMessage();
                    }
                }
                if (! $ok) {
                    $this->record('GAP', 'Baris '.$row->id.' '.$school->name.' tidak ada tentor yang lolos pemeriksaan', Str::limit($last ?? '', 250));
                    // biarkan tentor terakhir terpasang -> jadwal tidak bisa diselesaikan; hapus baris agar jadwal lain bisa terbit
                    Schedules::clearRow($schedule, $row);
                }
            }
            $this->sub('Selesaikan & terbitkan jadwal '.$school->name, function () use ($schedule) {
                $bad = [];
                foreach (ScheduleChecks::forSchedule($schedule->fresh()) as $mid => $checks) {
                    foreach ($checks as $chk => $v) {
                        if (($v['result'] ?? '') === 'failed') {
                            $bad[$chk.': '.($v['messages'][0] ?? '')] = ($bad[$chk.': '.($v['messages'][0] ?? '')] ?? 0) + 1;
                        }
                    }
                }
                if ($bad) {
                    arsort($bad);
                    throw new \RuntimeException('Pertemuan Tidak Lolos (alasan teratas): '.Str::limit(json_encode(array_slice($bad, 0, 3, true), JSON_UNESCAPED_UNICODE), 420));
                }
                $schedule = Schedules::complete($schedule);
                $schedule = Schedules::publish($schedule, confirmLaptopCheck: true);

                return $schedule->meetings()->count().' Pertemuan.';
            });
            $made++;
        }
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        $this->gap('Penyusunan jadwal untuk bulan lampau', 'Aplikasi sengaja membuang tanggal Pertemuan yang sudah lewat saat jadwal disusun (Schedules::datesFor). Data demo disusun dengan jam sistem dimundurkan 12 hari sebelum bulan payroll. Tidak ada jalur resmi memasukkan Pertemuan lampau (mis. migrasi data).');
        $m = Meeting::query()->whereBetween('date', [$this->monthStart->toDateString(), $this->monthStart->endOfMonth()->toDateString()])->count();

        return "{$made} jadwal; Pertemuan terbit pada bulan payroll: {$m}.";
    }

    private function meetingChanges(): string
    {
        $this->actAs($this->admin);
        $this->now($this->monthStart->subDays(11)->setTime(9, 0)); // sebelum Pertemuan dimulai
        $in = fn () => Meeting::query()->where('status', 'published')->whereBetween('date', [$this->monthStart->toDateString(), $this->monthStart->endOfMonth()->toDateString()])->orderBy('date')->orderBy('id');
        $ms = $in()->get();
        if ($ms->count() < 6) {
            throw new \RuntimeException('Pertemuan bulan payroll terlalu sedikit: '.$ms->count());
        }
        $this->sub('Batalkan Pertemuan lampau (alasan: sekolah)', fn () => MeetingChanges::cancel($ms[3], MeetingCancelCategory::School, 'Sekolah mengadakan kegiatan (demo)', 'Dikonfirmasi PIC sekolah lewat telepon'));
        $this->sub('Batalkan Pertemuan lampau (alasan: Edukom)', fn () => MeetingChanges::cancel($ms[10], MeetingCancelCategory::Edukom, 'Tentor berhalangan, tidak ada pengganti (demo)', 'Dikoordinasikan dengan sekolah'));
        $target = $ms[6];
        $newDate = CarbonImmutable::parse($target->date)->addDay();
        $this->sub('Jadwal ulang Pertemuan ke hari berikutnya', fn () => MeetingChanges::reschedule($target, $newDate->toDateString(), substr((string) $target->starts_at, 0, 5), 'Permintaan sekolah (demo)'));
        // Pertemuan di masa depan, untuk membandingkan perilaku
        $future = Meeting::query()->where('status', 'published')->where('date', '>', $this->monthStart->addDays(24)->toDateString())->orderBy('date')->first();
        if ($future) {
            $this->sub('Jadwal ulang Pertemuan lain (+1 hari)', fn () => MeetingChanges::reschedule($future, CarbonImmutable::parse($future->date)->addDay()->toDateString(), substr((string) $future->starts_at, 0, 5), 'Uji jadwal ulang'));
        }
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        return 'selesai.';
    }

    // ------------------------------------------------------------------ 4 presensi

    private function school(Meeting $m): School
    {
        return $m->school ?? School::query()->findOrFail($m->school_id);
    }

    private function fix(Meeting $m, float $dLat = 0.0, int $acc = 15): array
    {
        $s = $this->school($m);

        return ['lat' => (float) $s->latitude + $dLat + 0.0002, 'lng' => (float) $s->longitude, 'accuracy' => $acc];
    }

    private function startAt(Meeting $m): CarbonImmutable
    {
        return CarbonImmutable::parse($m->date->toDateString().' '.$m->starts_at);
    }

    private function endAt(Meeting $m): CarbonImmutable
    {
        return CarbonImmutable::parse($m->date->toDateString().' '.$m->ends_at);
    }

    private function attendance(): string
    {
        $meetings = Meeting::query()->with('school')->where('status', 'published')->whereBetween('date', [$this->monthStart->toDateString(), $this->monthStart->endOfMonth()->toDateString()])->orderBy('date')->orderBy('id')->get();
        $counts = ['normal' => 0, 'late' => 0, 'outside' => 0, 'absent' => 0, 'no_checkout' => 0, 'rejected' => 0, 'no_assignment' => 0];
        $corrections = [];
        foreach ($meetings as $n => $m) {
            $mt = MeetingTutor::query()->where('meeting_id', $m->id)->where('is_valid_assignment', true)->first();
            if (! $mt) {
                $counts['no_assignment']++;
                continue;
            }
            $tutor = Tutor::query()->findOrFail($mt->tutor_id);
            $this->actAs($this->userOf($tutor));
            $kind = match (true) {
                $n % 19 === 3 => 'late',
                $n % 17 === 5 => 'outside',
                $n % 23 === 7 => 'absent',
                $n % 13 === 4 => 'no_checkout',
                default => 'normal',
            };
            try {
                if ($kind === 'absent') {
                    $counts['absent']++;
                    continue;
                }
                if ($kind === 'outside') {
                    $this->now($this->startAt($m)->subMinutes(5));
                    try {
                        AttendanceCheckIns::checkIn($m, $tutor, $this->fix($m, 0.02));
                        $this->record('FAIL', "Check-in di luar radius Pertemuan #{$m->id}", 'Seharusnya ditolak.');
                    } catch (Throwable $e) {
                        $counts['rejected']++;
                    }
                    $corrections[] = [$m, $tutor, 'location_failed', $n];
                    $counts['outside']++;
                    continue;
                }
                $in = $kind === 'late' ? $this->startAt($m)->addMinutes(50) : $this->startAt($m)->subMinutes(3)->addMinutes($n % 9);
                $this->now($in);
                AttendanceCheckIns::checkIn($m, $tutor, $this->fix($m));
                if ($kind === 'no_checkout') {
                    $corrections[] = [$m, $tutor, 'forgot_check_out', $n];
                    $counts['no_checkout']++;
                    continue;
                }
                $this->now($this->endAt($m)->addMinutes(2));
                AttendanceCheckIns::checkOut($m, $tutor, $this->fix($m));
                $counts[$kind]++;
            } catch (Throwable $e) {
                $this->record('FAIL', "Presensi Pertemuan #{$m->id} ({$kind})", Str::limit($e->getMessage(), 200));
            }
        }
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        // Koreksi tentor
        $subm = [];
        foreach ($corrections as [$m, $tutor, $ckind, $n]) {
            $this->actAs($this->userOf($tutor));
            $this->now($this->endAt($m)->addHours(3));
            $c = $this->sub("Pengajuan koreksi {$ckind} Pertemuan #{$m->id}", fn () => AttendanceCorrections::submit($m, $tutor, ['kind' => $ckind, 'reason' => $ckind === 'location_failed' ? 'GPS tidak akurat di dalam gedung sekolah (demo).' : 'Lupa presensi pulang (demo).', 'school_sheet_attached' => true]));
            if ($c) {
                $subm[] = [$c, $m, $n];
            }
        }
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        $this->actAs($this->admin);
        $i = 0;
        foreach ($subm as [$c, $m, $n]) {
            $i++;
            if ($i % 4 === 0) {
                $this->sub("Koreksi #{$c->id} ditolak Admin", fn () => AttendanceCorrections::decide($c, 'rejected', 'Bukti tidak memadai (demo).'));
            } elseif ($c->kind->value === 'forgot_check_out') {
                $this->sub("Koreksi #{$c->id} diterima Admin (jam pulang dikoreksi)", fn () => AttendanceCorrections::decide($c, 'accepted', 'Sesuai lembar kehadiran sekolah (demo).', $this->endAt($m)->addMinutes(5)->format('H:i')));
            } else {
                $r = $this->sub("Koreksi #{$c->id} (location_failed) diterima Admin", fn () => AttendanceCorrections::decide($c, 'accepted', 'GPS bermasalah, dikonfirmasi sekolah (demo).', $this->endAt($m)->format('H:i')));
                if ($r) {
                    $att = Attendance::query()->where('meeting_id', $m->id)->where('tutor_id', $c->tutor_id)->first();
                    $this->record($att ? 'PASS' : 'GAP', "Koreksi lokasi diterima membuat presensi Pertemuan #{$m->id}", $att ? 'status='.$att->status->value : 'Koreksi diterima tetapi tidak ada baris presensi (check-in tidak terbentuk). Padahal sesi tidak bisa dihitung honor.');
                }
            }
        }

        // Klarifikasi keterlambatan (tentor) lalu validasi
        $late = Attendance::query()->where('status', AttendanceStatus::NeedsClarification)->get();
        foreach ($late as $a) {
            $this->actAs(User::query()->findOrFail(Tutor::query()->findOrFail($a->tutor_id)->user_id));
            $this->sub("Klarifikasi terlambat presensi #{$a->id}", fn () => TutorClarifications::submit($a, 'Kendaraan mogok di jalan (demo).'));
        }
        $this->actAs($this->admin);
        $this->now(CarbonImmutable::today()->setTime(9, 0));
        $auto = $this->sub('Pengesahan otomatis presensi', fn () => json_encode(AttendanceValidation::run()));
        $k = 0;
        foreach (Attendance::query()->whereIn('status', [AttendanceStatus::Pending, AttendanceStatus::NeedsClarification])->get() as $a) {
            $k++;
            $dec = $k % 3 === 0 ? 'invalid' : 'valid';
            $this->sub("Admin memutuskan presensi #{$a->id} ({$a->status->value}) -> {$dec}", fn () => AttendanceValidation::decide($a, $dec, $dec === 'valid' ? 'Klarifikasi diterima (demo).' : 'Tidak memenuhi syarat (demo).'));
        }

        return json_encode($counts).' auto='.$auto;
    }

    // ------------------------------------------------------------------ 5 laporan

    private function reports(): string
    {
        $this->actAs($this->admin);
        $meetings = Meeting::query()->with('school')->where('status', 'published')->whereBetween('date', [$this->monthStart->toDateString(), $this->monthStart->endOfMonth()->toDateString()])->orderBy('date')->get();
        // kegiatan penilaian: satu skor per sekolah-program pada dua Pertemuan
        $acts = [];
        foreach ($this->schools as $s) {
            $ms = $meetings->where('school_id', $s->id)->where('program_id', $meetings->where('school_id', $s->id)->first()?->program_id)->take(2);
            if ($ms->isEmpty()) {
                continue;
            }
            $m0 = $ms->first();
            $acts[$s->id] = $this->sub("Kegiatan penilaian {$s->name}", fn () => AssessmentActivities::create(['name' => 'Kuis Bab 1 (demo)', 'school_id' => $s->id, 'program_id' => $m0->program_id,
                'kind' => 'score', 'is_required' => false, 'meeting_ids' => $ms->pluck('id')->all()]));
        }
        $submitted = 0;
        $notHeld = 0;
        $i = 0;
        foreach ($meetings as $m) {
            $att = Attendance::query()->where('meeting_id', $m->id)->first();
            $mt = MeetingTutor::query()->where('meeting_id', $m->id)->where('is_valid_assignment', true)->first();
            if (! $mt) {
                continue;
            }
            $tutor = Tutor::query()->findOrFail($mt->tutor_id);
            $this->actAs($this->userOf($tutor));
            $this->now($this->endAt($m)->addHours(2));
            $i++;
            try {
                if (! $att || $att->status === AttendanceStatus::Invalid) {
                    // tidak hadir / sesi tidak terlaksana
                    if ($i % 2 === 0) {
                        TutorReports::submit($m, $tutor, ['result' => 'not_held', 'not_held_category' => 'school_issue', 'not_held_reason' => 'Siswa mengikuti kegiatan sekolah (demo).']);
                        $notHeld++;
                    }
                    continue;
                }
                $ids = AssessmentActivities::targetStudents($m)->pluck('id');
                $attendance = [];
                foreach ($ids as $k => $id) {
                    $attendance[(string) $id] = $k % 11 === 4 ? 'sick' : ($k % 13 === 6 ? 'permit' : ($k % 29 === 9 ? 'absent' : 'present'));
                }
                if (isset($acts[$m->school_id]) && $acts[$m->school_id] && $acts[$m->school_id]->meetings()->where('meetings.id', $m->id)->exists()) {
                    $rows = [];
                    foreach ($ids as $k => $id) {
                        if ($attendance[(string) $id] === 'present') {
                            $rows[] = ['student_id' => (int) $id, 'score' => 60 + ($k * 7) % 41];
                        }
                    }
                    $this->sub("Nilai Pertemuan #{$m->id}", fn () => TutorAssessments::save($m, $tutor, $acts[$m->school_id]->id, $rows, null));
                }
                TutorReports::submit($m, $tutor, ['result' => 'held', 'attendance' => $attendance, 'material' => 'Materi bab '.($i % 8 + 1).' (demo)', 'journal' => 'Siswa aktif mengikuti praktik. (demo)']);
                $submitted++;
            } catch (Throwable $e) {
                $this->record('FAIL', "Laporan Pertemuan #{$m->id}", Str::limit($e->getMessage(), 250));
            }
        }
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        // Verifikasi Admin
        $this->actAs($this->admin);
        $crit = MeetingReportReviews::CRITERIA;
        $approved = $rejected = 0;
        foreach (MeetingReport::query()->where('status', 'submitted')->orderBy('id')->get() as $k => $r) {
            $reject = $k % 7 === 3;
            $results = array_map(fn ($c, $idx) => ['criterion' => $c, 'met' => ! ($reject && $idx === 3)], $crit, array_keys($crit));
            $ok = $this->sub("Verifikasi laporan #{$r->id} ".($reject ? '(tolak)' : '(setuju)'), fn () => MeetingReportReviews::decide($r, $results, $reject ? 'Jurnal terlalu singkat, mohon dilengkapi (demo).' : null));
            if ($ok) {
                $reject ? $rejected++ : $approved++;
            }
        }
        // revisi tentor atas laporan ditolak
        foreach (MeetingReport::query()->where('status', 'needs_revision')->get() as $r) {
            $m = Meeting::query()->findOrFail($r->meeting_id);
            $tutor = Tutor::query()->findOrFail($r->tutor_id);
            $this->actAs($this->userOf($tutor));
            $this->now($this->endAt($m)->addDays(1));
            $snap = $r->snapshot ?? [];
            $c = ['result' => 'held', 'attendance' => $snap['attendance'] ?? [], 'material' => $snap['material'] ?? 'Materi (revisi demo)', 'journal' => 'Siswa praktik membuat dokumen dan mendiskusikan hasilnya, dilengkapi catatan perkembangan individu. (revisi demo)'];
            $new = $this->sub("Revisi laporan #{$r->id}", fn () => TutorReports::submit($m, $tutor, $c));
            if ($new) {
                $this->actAs($this->admin);
                Carbon::setTestNow();
                CarbonImmutable::setTestNow();
                $this->sub("Verifikasi revisi laporan #{$new->id}", fn () => MeetingReportReviews::decide($new, array_map(fn ($c) => ['criterion' => $c, 'met' => true], $crit), null));
            }
        }
        $this->gap('Buka kembali laporan terverifikasi', 'Hanya Owner yang boleh (AC), tidak ada kelas domain publik terpisah yang diuji di simulasi ini; belum diuji.');

        return "laporan terlaksana dikirim={$submitted}, tidak terlaksana={$notHeld}, disetujui={$approved}, ditolak={$rejected}.";
    }

    // ------------------------------------------------------------------ 6 dokumen

    private function documents(): string
    {
        $this->actAs($this->admin);
        $created = DocumentObligations::sync();
        $this->record('PASS', 'Sinkronisasi kewajiban dokumen', "{$created} kewajiban baru.");
        $by = [];
        $i = 0;
        foreach (DocumentObligation::query()->with('tutor')->orderBy('id')->get() as $o) {
            $i++;
            // tentor ke-6 sengaja tidak mengunggah apa pun -> tidak lengkap
            if ($o->tutor_id === $this->tutors[5]->id) {
                continue;
            }
            $this->actAs($this->userOf(Tutor::query()->findOrFail($o->tutor_id)));
            $sub = $this->sub("Unggah dokumen kewajiban #{$o->id}", fn () => TutorDocuments::submit($o, UploadedFile::fake()->create('dokumen-'.$o->id.'.pdf', 40, 'application/pdf')));
            if ($sub) {
                $by[] = [$o->id, $i];
            }
        }
        $this->actAs($this->admin);
        $ok = $bad = 0;
        foreach (DocumentSubmission::query()->where('status', 'submitted')->orderBy('id')->get() as $k => $s) {
            $o = DocumentObligation::query()->with('type')->findOrFail($s->document_obligation_id);
            $reject = $k % 9 === 4;
            $results = array_map(fn ($c, $idx) => ['criterion' => $c, 'met' => ! ($reject && $idx === 0)], array_values($o->type->criteria), array_keys(array_values($o->type->criteria)));
            $r = $this->sub("Verifikasi dokumen #{$s->id}".($reject ? ' (tolak)' : ''), fn () => DocumentReviews::decide($s, $results, $reject ? 'Berkas buram (demo).' : null));
            if ($r) {
                $reject ? $bad++ : $ok++;
            }
        }

        return "kewajiban={$i}, diterima={$ok}, ditolak={$bad}.";
    }

    // ------------------------------------------------------------------ 7 inventaris

    private function inventory(): string
    {
        $this->actAs($this->admin);
        app()['env'] = 'local'; // seeder lama memeriksa APP_ENV=local; --env=demo memberi nama lingkungan "demo"
        foreach ([\Database\Seeders\KurirDemoSeeder::class, \Database\Seeders\TeknisiDemoSeeder::class] as $cls) {
            $this->sub('Seeder '.class_basename($cls), function () use ($cls) {
                $s = new $cls;
                $s->setCommand($this);
                $s->run();
            });
        }
        $this->sub('Perangkat Charger & Mouse', function () {
            $made = 0;
            foreach (['Charger', 'Mouse'] as $name) {
                $type = \App\Models\DeviceReferenceItem::query()->where('kind', \App\Enums\DeviceReferenceKind::DeviceType)->where('name', 'like', $name.'%')->first();
                if (! $type) {
                    $this->gap('Jenis perangkat '.$name, 'Tidak ada pada referensi jenis perangkat.');
                    continue;
                }
                foreach ([1, 2, 3] as $i) {
                    \App\Domain\Inventory\Devices::create(['device_type_id' => $type->id, 'brand' => 'Generic', 'model_name' => $name.' Demo', 'serial_number' => 'DEMO-'.strtoupper($name).'-'.$i, 'acquired_on' => '2026-01-01', 'condition' => 'good']);
                    $made++;
                }
            }

            return "{$made} unit aksesori.";
        });
        $this->actAs(User::query()->where('email', 'krr001@edukom.test')->first());
        $a = \App\Models\DistributionAssignment::query()->where('kind', 'delivery')->first();
        if ($a) {
            $this->sub('Kurir memulai pengantaran', fn () => \App\Domain\Distribution\DistributionAssignments::start($a));
            foreach ($a->units()->get() as $u) {
                $this->sub('Kurir scan perangkat #'.$u->device_id, fn () => \App\Domain\Distribution\DistributionAssignments::scan($a->fresh(), $u->device_id, null, true, 'OK'));
            }
            $this->sub('Kurir menyelesaikan pengantaran', fn () => \App\Domain\Distribution\DistributionAssignments::complete($a->fresh()));
        } else {
            $this->gap('Distribusi', 'Tidak ada tugas pengantaran terbentuk.');
        }
        $this->actAs(User::query()->where('email', 'tkn001@edukom.test')->first());
        $t = \App\Models\RepairTicket::query()->whereNotNull('started_at')->whereNull('finished_at')->first();
        if ($t) {
            $this->sub('Teknisi menyelesaikan tiket #'.$t->id, function () use ($t) {
                $t = $t->fresh();
                if (! $t->actions()->exists()) {
                    \App\Domain\Repair\RepairTickets::addAction($t, now()->toDateString(), 'Penggantian komponen (demo)');
                }
                $t = \App\Domain\Repair\RepairTickets::update($t, ['finished_at' => now()->toDateString()]);

                return \App\Domain\Repair\RepairTickets::complete($t->fresh());
            });
        }
        $this->actAs($this->admin);
        $this->gap('Jenis perangkat Charger/Mouse', 'Seeder acuan hanya membuat jenis; unit Charger/Mouse dibuat langsung lewat Devices::create oleh simulasi.');

        return 'perangkat='.\App\Models\Device::query()->count().', tiket='.\App\Models\RepairTicket::query()->count();
    }

    // ------------------------------------------------------------------ 8 payroll

    private function payroll(): void
    {
        $month = $this->monthStart->format('Y-m');
        $period = null;
        $this->actAs($this->admin);
        $period = $this->phase_run('8 Payroll', 'Periode rekap & penutupan', function () use (&$period) {
            $p = PeriodRecap::forMonth($this->monthStart->year, $this->monthStart->month);
            $b = PeriodRecap::blockers($p);
            $this->record('PASS', 'Penghalang penutupan sebelum ditutup', json_encode($b));
            $this->actAs($this->admin);
            PeriodRecap::close($p, 'Penutupan simulasi demo');

            return $p->fresh();
        });
        $period = PeriodRecap::forMonth($this->monthStart->year, $this->monthStart->month);
        $blk = PeriodRecap::blockers($period);
        if (array_sum($blk) > 0) {
            $this->gap('Penutupan periode', 'Masih ada penghalang '.json_encode($blk).'; langkah payroll berikutnya mungkin gagal.');
        }
        $this->expectReject('Presensi periode tertutup tidak dapat diubah', function () {
            $a = Attendance::query()->first();
            AttendanceValidation::decide($a, 'valid', 'uji kunci periode');
        });
        $this->phase_run('8 Payroll', 'Hitung honorarium', function () use ($period) {
            $this->actAs($this->admin);
            $run = PayrollCalculation::calculate($period->fresh());
            $s = PayrollCalculation::summary($period->fresh());

            return 'baris='.PayrollLine::query()->where('payroll_run_id', $run->id)->count().', tentor='.$s['rows']->count().', jarak kosong='.$s['missing_distance'].', bisa diajukan='.var_export($s['can_finalize'], true);
        });
        $s = PayrollCalculation::summary($period->fresh());
        if ($s['missing_distance'] > 0) {
            $this->expectReject('Ajukan ke Owner saat jarak belum lengkap', fn () => PayrollSubmission::submit($period->fresh()));
            $this->phase_run('8 Payroll', 'Isi jarak yang kosong (tnt003 x sekolah 3) dengan alasan', fn () => PayrollCalculation::fillDistance($period->fresh(), $this->tutors[2], $this->schools[2], 9.5, 'Diukur manual lewat peta (demo)'));
        }
        $this->phase_run('8 Payroll', 'Penyesuaian +Rp50.000 tnt001 dan -Rp20.000 tnt002', function () use ($period) {
            PayrollCalculation::adjust($period->fresh(), $this->tutors[0], 50000, 'Tambahan lembur persiapan kelas (demo)');
            PayrollCalculation::adjust($period->fresh(), $this->tutors[1], -20000, 'Koreksi kelebihan transport (demo)');
        });
        $this->expectReject('Penyesuaian yang membuat total negatif', fn () => PayrollCalculation::adjust($period->fresh(), $this->tutors[1], -99000000, 'uji negatif'));

        $this->reconcile($period->fresh());

        $this->phase_run('8 Payroll', 'Ajukan ke Owner', fn () => PayrollSubmission::submit($period->fresh()));
        $this->actAs($this->owner);
        $this->phase_run('8 Payroll', 'Owner menolak pengajuan (alasan)', fn () => PayrollSubmission::decide($period->fresh(), 'rejected', 'Mohon cek ulang selisih tnt002 (demo).'));
        $this->actAs($this->admin);
        $this->phase_run('8 Payroll', 'Admin hitung ulang & ajukan lagi', function () use ($period) {
            PayrollCalculation::calculate($period->fresh());

            return PayrollSubmission::submit($period->fresh());
        });
        $this->actAs($this->owner);
        $ids = array_map(fn ($t) => $t->id, array_slice($this->tutors, 0, 5));
        $this->phase_run('8 Payroll', 'Owner menyetujui 5 dari 6 tentor', fn () => PayrollSubmission::approveTutors($period->fresh(), $ids));
        $this->phase_run('8 Payroll', 'Owner membatalkan persetujuan tnt005 (tanpa pembayaran)', fn () => PayrollSubmission::revokeTutor($period->fresh(), $this->tutors[4], 'Rekening perlu diverifikasi (demo)'));
        $this->actAs($this->admin);
        $this->expectReject('Admin membuka kembali periode yang sudah disetujui sebagian', fn () => PeriodRecap::reopen($period->fresh(), 'uji buka kembali'));
        $this->phase_run('8 Payroll', 'Slip honorarium terbit', fn () => PayrollSlip::query()->count().' slip');

        $this->actAs($this->admin);
        $this->phase_run('8 Payroll', 'Rencana tanggal pembayaran', fn () => PayrollPayments::plan($period->fresh(), today()->toDateString()));
        $pay1 = $this->phase_run('8 Payroll', 'Catat pembayaran tunai tnt001 (penuh)', fn () => PayrollPayments::record($period->fresh(), $this->tutors[0], today()->toDateString(), null, PaymentMethod::Cash, null, 'Tunai (demo)'));
        $this->phase_run('8 Payroll', 'Transfer massal tnt002 & tnt003', fn () => PayrollPayments::bulkTransfer($period->fresh(), today()->toDateString(), [['tutor_id' => $this->tutors[1]->id], ['tutor_id' => $this->tutors[2]->id]], 'Transfer massal (demo)'));
        $pay4 = $this->phase_run('8 Payroll', 'Catat pembayaran sebagian tnt004 (Rp100.000)', fn () => PayrollPayments::record($period->fresh(), $this->tutors[3], today()->toDateString(), 100000, PaymentMethod::Transfer, null, 'Cicilan (demo)'));
        if ($pay4) {
            $this->phase_run('8 Payroll', 'Batalkan (void) catatan pembayaran tnt004', fn () => PayrollPayments::void($pay4, 'Salah nominal (demo)'));
            $this->phase_run('8 Payroll', 'Catat ulang pembayaran tnt004 (penuh)', fn () => PayrollPayments::record($period->fresh(), $this->tutors[3], today()->toDateString(), null, PaymentMethod::Transfer, null, 'Ulang (demo)'));
        }
        $this->expectReject('Pembayaran untuk tentor yang belum disetujui (tnt005)', fn () => PayrollPayments::record($period->fresh(), $this->tutors[4], today()->toDateString(), null, PaymentMethod::Cash));
        $this->expectReject('Batalkan persetujuan tentor yang sudah dibayar (tnt001)', fn () => PayrollSubmission::revokeTutor($period->fresh(), $this->tutors[0], 'uji'));

        // tentor
        $slip = PayrollSlip::query()->where('tutor_id', $this->tutors[0]->id)->latest('id')->first();
        $slip2 = PayrollSlip::query()->where('tutor_id', $this->tutors[1]->id)->latest('id')->first();
        if ($slip) {
            $this->actAs($this->userOf($this->tutors[0]));
            $this->phase_run('8 Payroll', 'Tentor tnt001 membuka slip & konfirmasi terima', function () use ($slip) {
                TutorPayslips::open($slip);

                return TutorPayslips::confirmReceipt($slip->fresh());
            });
        } else {
            $this->gap('Slip tnt001', 'Slip belum terbit.');
        }
        $obj = null;
        if ($slip2) {
            $this->actAs($this->userOf($this->tutors[1]));
            $obj = $this->phase_run('8 Payroll', 'Tentor tnt002 mengajukan sanggahan (jumlah sesi)', fn () => PayrollObjections::submit($slip2, ObjectionSubject::Sessions, 'Satu sesi tanggal 5 belum terhitung (demo).', 'Foto lembar hadir'));
        }
        if ($obj) {
            $this->actAs($this->admin);
            $this->phase_run('8 Payroll', 'Admin meminta info tambahan', fn () => PayrollObjections::respond($obj->fresh(), 'request_info', 'Mohon lampirkan bukti tanda tangan sekolah.'));
            $this->actAs($this->userOf($this->tutors[1]));
            $this->phase_run('8 Payroll', 'Tentor memberi info', fn () => PayrollObjections::provideInfo($obj->fresh(), 'Lembar hadir bertanda tangan terlampir (demo).'));
            $this->actAs($this->admin);
            $this->phase_run('8 Payroll', 'Admin menerima sanggahan (+Rp20.000)', fn () => PayrollObjections::respond($obj->fresh(), 'accept', 'Diterima, ditambahkan satu sesi (demo).', 20000));
            $this->actAs($this->owner);
            $this->phase_run('8 Payroll', 'Owner memutuskan atas sanggahan (setuju)', fn () => PayrollObjections::ownerDecide($obj->fresh(), true, 'Disetujui (demo).'));
        }
        $slip3 = PayrollSlip::query()->where('tutor_id', $this->tutors[2]->id)->latest('id')->first();
        if ($slip3) {
            $this->actAs($this->userOf($this->tutors[2]));
            $o2 = $this->phase_run('8 Payroll', 'Tentor tnt003 mengajukan sanggahan (tarif)', fn () => PayrollObjections::submit($slip3, ObjectionSubject::Rate, 'Tarif transport terasa kurang (demo).'));
            if ($o2) {
                $this->actAs($this->admin);
                $this->phase_run('8 Payroll', 'Admin menolak sanggahan tarif', fn () => PayrollObjections::respond($o2->fresh(), 'reject', 'Tarif sesuai ketentuan tingkat jarak (demo).'));
            }
        }
        $this->actAs($this->admin);
        $this->expectReject('Admin membuka kembali periode setelah Owner menyetujui', fn () => PeriodRecap::reopen($period->fresh(), 'uji buka kembali setelah persetujuan'));
    }

    /** Hitung manual honor 2 tentor dari tarif dan presensi Sah, bandingkan dengan aplikasi. */
    private function reconcile(\App\Models\PayrollPeriod $period): void
    {
        $this->actAs($this->admin);
        $out = [];
        foreach ([0, 3] as $idx) {
            $t = $this->tutors[$idx];
            $valid = Attendance::query()->with('meeting')->where('tutor_id', $t->id)->where('status', AttendanceStatus::Valid)
                ->whereHas('meeting', fn ($q) => $q->whereBetween('date', [$period->starts_on->toDateString(), $period->ends_on->toDateString()]))->get();
            $sessions = $valid->count();
            $visits = $valid->unique(fn ($a) => $a->meeting->school_id.'|'.$a->meeting->date->toDateString());
            $att = 10000 * $sessions;
            $teach = 10000 * $sessions;
            $transport = 0;
            $missing = 0;
            foreach ($visits as $a) {
                $d = \App\Models\TutorSchoolDistance::query()->where('tutor_id', $t->id)->where('school_id', $a->meeting->school_id)->first();
                if (! $d) {
                    $missing++;
                    continue;
                }
                $transport += ((float) $d->km <= 10.0) ? 10000 : 15000; // aturan tingkat jarak seed: <=10 km Rp10.000; >10 km Rp15.000
            }
            $bonus = 0;
            foreach ($valid->unique(fn ($a) => $a->meeting->school_id) as $a) {
                $m = $a->meeting;
                $sc = $m->schedule;
                $st = \App\Domain\Administration\AdministrationCompleteness::status($t, $m->school, $sc->academic_year, $sc->semester)['status'] ?? null;
                if ($st === 'complete') {
                    $bonus += 20000;
                }
            }
            $adj = (int) PayrollAdjustment::query()->where('payroll_period_id', $period->id)->where('tutor_id', $t->id)->sum('amount');
            $manual = $att + $teach + $transport + $bonus + $adj;
            $run = \App\Models\PayrollRun::query()->where('payroll_period_id', $period->id)->first();
            $app = $run ? PayrollCalculation::tutorTotal($period, $run, $t->id) : -1;
            $out[] = ['tutor' => $t->code, 'sesi_sah' => $sessions, 'kunjungan' => $visits->count(), 'kehadiran' => $att, 'mengajar' => $teach, 'transport' => $transport, 'bonus' => $bonus, 'penyesuaian' => $adj, 'manual' => $manual, 'aplikasi' => $app, 'selisih' => $app - $manual, 'jarak_kosong' => $missing];
        }
        foreach ($out as $r) {
            $this->record($r['selisih'] === 0 ? 'PASS' : 'FAIL', 'Rekonsiliasi manual '.$r['tutor'], json_encode($r));
        }
        file_put_contents(storage_path('app/demo-reconcile.json'), json_encode($out, JSON_PRETTY_PRINT));
    }

    // ------------------------------------------------------------------ 9 HTTP smoke

    private function smoke(): string
    {
        $month = $this->monthStart->format('Y-m');
        $pages = [
            [$this->admin, ['/admin/honorarium?month='.$month, '/admin/honorarium/slip?month='.$month, '/admin/pembayaran?month='.$month, '/admin/periode-rekap?month='.$month, '/admin/presensi', '/admin/koreksi-presensi', '/admin/verifikasi-laporan']],
            [$this->owner, ['/owner/honorarium', '/owner/honorarium/'.$month]],
            [$this->userOf($this->tutors[0]), ['/tentor', '/tentor/honorarium', '/tentor/presensi', '/tentor/dokumen', '/tentor/rekap']],
        ];
        $bad = [];
        $n = 0;
        foreach ($pages as [$user, $urls]) {
            foreach ($urls as $u) {
                Auth::guard('web')->setUser($user);
                Auth::shouldUse('web');
                $n++;
                try {
                    $resp = app()->handle(Request::create($u, 'GET'));
                    $code = $resp->getStatusCode();
                    if ($code >= 400) {
                        $bad[] = "{$u} => {$code}";
                    }
                } catch (Throwable $e) {
                    $bad[] = "{$u} => EXC ".Str::limit($e->getMessage(), 120);
                }
            }
        }
        if ($bad) {
            $this->record('FAIL', 'Halaman dengan status >=400 (sebagian mungkin salah URL)', implode(' | ', $bad));
        }

        return "{$n} halaman diperiksa, bermasalah=".count($bad);
    }

    // ------------------------------------------------------------------ ringkasan

    private function summary(): void
    {
        $c = collect($this->log)->groupBy('phase')->map(fn ($g) => $g->countBy('status')->all())->all();
        $this->info(json_encode($c));
        file_put_contents(storage_path('app/demo-flow-log.json'), json_encode($this->log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $tables = ['users', 'schools', 'tutors', 'students', 'student_enrollments', 'meetings', 'attendances', 'attendance_corrections', 'meeting_reports', 'document_submissions', 'devices', 'repair_tickets', 'payroll_lines', 'payroll_slips', 'payroll_payments', 'payroll_objections'];
        foreach ($tables as $t) {
            try {
                $this->line(sprintf('%-26s %d', $t, DB::table($t)->count()));
            } catch (Throwable) {
            }
        }
    }
}
