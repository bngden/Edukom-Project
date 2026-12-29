<?php

use App\Domain\Administration\AssessmentActivities;
use App\Domain\Students\StudentGrades;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\Student;
use App\Models\StudentPortfolio;
use App\Models\StudentScore;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    $this->withoutVite();
    $this->travelTo('2026-11-25 10:00:00');
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'meeting_report_deadline_hours']);
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->withHeaders(spaHeaders())->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->orderBy('starts_at')->firstOrFail();
    foreach (Student::factory()->count(3)->create() as $s) {
        GroupMembership::query()->create(['learning_group_id' => $this->meeting->learning_group_id, 'student_id' => $s->id, 'effective_from' => '2020-01-01']);
    }
    $this->students = AssessmentActivities::targetStudents($this->meeting)->values();
    $this->user = tutorAccount($this->world['tutor']);
    $this->other = tutorAccount($this->world['tutor2']);
    $this->week = StudentGrades::weekStart($this->meeting->date);
    $this->gid = $this->meeting->learning_group_id;
    $this->pid = $this->meeting->program_id;
    auth()->forgetGuards();
    $this->as = function ($u) { auth()->forgetGuards(); $this->actingAs($u, 'web'); return $this; };
    $this->save = fn ($rows, $kind = 'weekly', $extra = []) => ($this->as)($this->user)->post(route('tentor.siswa.nilai.simpan'), [
        'kelompok' => $this->gid, 'modul' => $this->pid, 'jenis' => $kind, 'minggu' => $this->week->toDateString(), 'rows' => $rows] + $extra);
});

it('huruf nilai: A di atas 86, B di atas 64, C di atas 50, D di atas 36, selain itu E; kosong tidak jadi nol', function () {
    expect(StudentGrades::letter(87))->toBe('A')->and(StudentGrades::letter(86))->toBe('B')->and(StudentGrades::letter(65))->toBe('B')->and(StudentGrades::letter(64))->toBe('C')
        ->and(StudentGrades::letter(51))->toBe('C')->and(StudentGrades::letter(50))->toBe('D')->and(StudentGrades::letter(37))->toBe('D')->and(StudentGrades::letter(36))->toBe('E')
        ->and(StudentGrades::letter(null))->toBe('')->and(StudentGrades::fmt(80.2))->toBe('80,2')->and(StudentGrades::fmt(91.25))->toBe('91,25')->and(StudentGrades::fmt(null))->toBe('');
});

it('tentor mengisi nilai teori, praktik, dan catatan; kosong tetap kosong dan 0 adalah nilai', function () {
    ($this->save)([
        ['student_id' => $this->students[0]->id, 'theory' => '88', 'practical' => '0', 'note' => 'Aktif'],
        ['student_id' => $this->students[1]->id, 'theory' => '', 'practical' => '', 'note' => ''],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $a = StudentScore::query()->where('student_id', $this->students[0]->id)->firstOrFail();
    $b = StudentScore::query()->where('student_id', $this->students[1]->id)->firstOrFail();
    expect($a->theory_score)->toBe(88)->and($a->practical_score)->toBe(0)->and($a->note)->toBe('Aktif')->and($b->theory_score)->toBeNull()->and($b->practical_score)->toBeNull();

    ($this->as)($this->user)->get(route('tentor.siswa.nilai', ['minggu' => $this->week->toDateString()]))->assertOk()->assertSee('Aktif')->assertSee('1 dari '.$this->students->count().' siswa sudah dinilai');
});

it('nilai di luar 0-100 atau bukan bilangan bulat ditolak dan tidak ada yang tersimpan', function () {
    foreach (['101', '-1', '7.5', 'abc'] as $bad) {
        ($this->save)([['student_id' => $this->students[0]->id, 'theory' => $bad, 'practical' => '50']])->assertSessionHasErrors();
    }
    expect(StudentScore::query()->count())->toBe(0);
});

it('siswa di luar kelompok ditolak, dan kelompok bukan penugasan tentor lain dijawab 404', function () {
    $outsider = Student::factory()->create();
    ($this->save)([['student_id' => $outsider->id, 'theory' => '80', 'practical' => '80']])->assertSessionHasErrors();
    expect(StudentScore::query()->count())->toBe(0);

    ($this->as)($this->other)->post(route('tentor.siswa.nilai.simpan'), ['kelompok' => $this->gid, 'modul' => $this->pid, 'jenis' => 'weekly', 'minggu' => $this->week->toDateString(),
        'rows' => [['student_id' => $this->students[0]->id, 'theory' => '80', 'practical' => '80']]])->assertNotFound();
});

it('nilai satu minggu per tentor per modul: mengisi ulang memperbarui baris yang sama, bukan menggandakan', function () {
    $row = fn ($t) => [['student_id' => $this->students[0]->id, 'theory' => $t, 'practical' => '70']];
    ($this->save)($row('60'))->assertSessionHasNoErrors();
    ($this->save)($row('90'))->assertSessionHasNoErrors();
    expect(StudentScore::query()->count())->toBe(1)->and(StudentScore::query()->first()->theory_score)->toBe(90);
});

it('laporan terverifikasi mengunci nilai pekan itu', function () {
    MeetingReport::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor']->id, 'version' => 1, 'status' => \App\Enums\ReportStatus::Verified, 'snapshot' => [], 'submitted_at' => now()]);
    ($this->save)([['student_id' => $this->students[0]->id, 'theory' => '80', 'practical' => '80']])->assertSessionHasErrors();
    expect(StudentScore::query()->count())->toBe(0);
});

it('rekap: bulanan rata-rata mingguan, nilai akhir rata-rata semua yang terisi, kosong tidak dihitung nol', function () {
    $sid = $this->students[0]->id;
    $mk = fn ($kind, $week, $t, $p) => StudentScore::query()->create(['school_id' => $this->meeting->school_id, 'program_id' => $this->pid, 'learning_group_id' => $this->gid, 'student_id' => $sid,
        'tutor_id' => $this->world['tutor']->id, 'kind' => $kind, 'week_start' => $week, 'theory_score' => $t, 'practical_score' => $p]);
    $mk('weekly', '2026-11-02', 80, 90);
    $mk('weekly', '2026-11-09', 90, null);
    $mk('uts', '2026-11-16', 70, 70);
    $mk('pas', '2026-11-23', 100, 90);

    $r = StudentGrades::recap($this->gid, '2026/2027', Semester::Odd, $this->world['tutor']->id);
    $row = collect($r['rows'])->firstWhere('student_id', $sid);
    // Teori Nov = (80+90)/2 = 85; Praktik Nov = 90 (kosong tidak dihitung nol); UTS 70; PAS 95.
    expect($row['theory']['2026-11'])->toBe(85.0)->and($row['practical']['2026-11'])->toBe(90.0)->and($row['uts'])->toBe(70.0)->and($row['pas'])->toBe(95.0)
        ->and($row['final'])->toBe(85.0)->and($row['final_letter'])->toBe('B')->and($row['prac'])->toBe(90.0)->and($row['prac_letter'])->toBe('A');
    expect($r['lowest']['uts'])->toBe(70.0);
});

it('halaman Nilai, Rekap Nilai, Absen, dan Portofolio tampil untuk tentor', function () {
    ($this->as)($this->user);
    foreach (['tentor.siswa.nilai', 'tentor.siswa.nilai.rekap', 'tentor.siswa.absen', 'tentor.siswa.portofolio'] as $name) {
        $this->get(route($name))->assertOk()->assertSee('Administrasi Siswa');
    }
});

it('menu Siswa hanya menampilkan data penugasan tentor itu', function () {
    ($this->as)($this->user);
    $this->get(route('tentor.siswa.nilai'))->assertOk()->assertSee($this->students[0]->name);
    ($this->as)($this->other);
    $this->get(route('tentor.siswa.nilai'))->assertOk()->assertDontSee($this->students[0]->name);
});

it('rekap absen dibaca dari Laporan pertemuan dan tidak ada halaman isi absen', function () {
    MeetingReport::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor']->id, 'version' => 1, 'status' => \App\Enums\ReportStatus::Submitted ?? 'submitted',
        'snapshot' => ['attendance' => [(string) $this->students[0]->id => 'present', (string) $this->students[1]->id => 'sick']], 'submitted_at' => now()]);
    $a = StudentGrades::attendance($this->gid, '2026/2027', Semester::Odd);
    expect(collect($a['rows'])->firstWhere('student_id', $this->students[0]->id)['cells'])->toBe(['✓'])->and(collect($a['rows'])->firstWhere('student_id', $this->students[1]->id)['cells'])->toBe(['S']);
    ($this->as)($this->user)->post('/tentor/siswa/absen')->assertStatus(405);
});

it('portofolio: unggah memakai aturan berkas, hanya pemilik yang bisa membuka, dan tamu ditolak', function () {
    ($this->as)($this->user);
    $this->post(route('tentor.siswa.portofolio.unggah'), ['kelompok' => $this->gid, 'student_id' => $this->students[0]->id, 'bulan' => '2026-11', 'judul' => 'Undangan', 'jenis' => 'final',
        'berkas' => UploadedFile::fake()->create('karya.exe', 10)])->assertSessionHasErrors();
    expect(StudentPortfolio::query()->count())->toBe(0);

    $this->post(route('tentor.siswa.portofolio.unggah'), ['kelompok' => $this->gid, 'student_id' => $this->students[0]->id, 'bulan' => '2026-11', 'judul' => 'Undangan', 'materi' => 'Word', 'jenis' => 'final',
        'berkas' => UploadedFile::fake()->create('karya.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
    $p = StudentPortfolio::query()->firstOrFail();
    $this->get(route('tentor.siswa.portofolio.berkas', $p))->assertOk();
    $this->get(route('tentor.siswa.portofolio.siswa', ['student' => $this->students[0]->id]))->assertOk()->assertSee('Undangan');

    ($this->as)($this->other)->get(route('tentor.siswa.portofolio.berkas', $p))->assertNotFound();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->get(route('tentor.siswa.portofolio.berkas', $p))->assertUnauthorized();
    actingAsRole(Role::Admin);
    $this->get(route('admin.kegiatan-penilaian.portofolio-berkas', $p))->assertOk();
});

it('Admin memantau per kelompok dan melihat detail nilai; Kegiatan tambahan menyimpan data lama', function () {
    ($this->save)([['student_id' => $this->students[0]->id, 'theory' => '88', 'practical' => '92', 'note' => 'Rapi']])->assertSessionHasNoErrors();
    actingAsRole(Role::Admin);
    $this->get('/admin/kegiatan-penilaian?minggu='.$this->week->toDateString())->assertOk()->assertSee('1 dari '.$this->students->count().' siswa')->assertSee('Lihat nilai')->assertSee('Kegiatan tambahan');
    $this->get(route('admin.kegiatan-penilaian.kelompok', ['group' => $this->gid, 'modul' => $this->pid, 'tentor' => $this->world['tutor']->id, 'minggu' => $this->week->toDateString()]))
        ->assertOk()->assertSee('88')->assertSee('92')->assertSee('Rapi');
    $this->get('/admin/kegiatan-penilaian?tab=tambahan')->assertOk()->assertSee('Tambah kegiatan');
});

it('Admin mengunduh Excel detail penilaian: berkas xlsx sah berisi nilai, catatan, dan nama siswa; peran lain ditolak', function () {
    ($this->save)([['student_id' => $this->students[0]->id, 'theory' => '88', 'practical' => '92', 'note' => 'Rapi & <cepat>']])->assertSessionHasNoErrors();
    $q = ['group' => $this->gid, 'modul' => $this->pid, 'tentor' => $this->world['tutor']->id, 'minggu' => $this->week->toDateString()];

    actingAsRole(Role::Admin);
    $this->get(route('admin.kegiatan-penilaian.kelompok', $q))->assertOk()->assertSee('Unduh Excel');
    $res = $this->get(route('admin.kegiatan-penilaian.kelompok.unduh', $q))->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect($res->headers->get('Content-Disposition'))->toContain('attachment')->toContain('.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'x');
    file_put_contents($path, $res->getContent());
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $parsed = simplexml_load_string($sheet);
    $zip->close();
    unlink($path);

    expect($parsed)->not->toBeFalse()
        ->and($sheet)->toContain($this->students[0]->name)->toContain('<v>88</v>')->toContain('<v>92</v>')->toContain('Rapi &amp; &lt;cepat&gt;')->toContain('Penilaian Siswa');

    auth()->forgetGuards();
    actingAsRole(Role::Tentor);
    $this->get(route('admin.kegiatan-penilaian.kelompok.unduh', $q))->assertForbidden();
    $this->get(route('admin.kegiatan-penilaian.kelompok.unduh', ['group' => $this->gid]))->assertForbidden();
});

it('unduhan Excel tanpa modul atau tentor ditolak 404 bagi Admin', function () {
    actingAsRole(Role::Admin);
    $this->get(route('admin.kegiatan-penilaian.kelompok.unduh', ['group' => $this->gid]))->assertNotFound();
});

it('Laporan Pertemuan Tentor memakai nilai mingguan data baru: tampil, tersimpan lewat rute yang sama, dan sinkron dengan menu Siswa', function () {
    $n = $this->students->count();
    $url = '/tentor/jadwal/'.$this->meeting->id.'/laporan';
    $html = ['Accept' => 'text/html', 'X-Requested-With' => ''];

    ($this->as)($this->user)->withHeaders($html)->get($url)->assertOk()->assertSee('Nilai Mingguan')->assertSee($this->students[0]->name)->assertSee('Nilai Mingguan')->assertSee('0 dari '.$n.' siswa sudah dinilai');

    ($this->save)([['student_id' => $this->students[0]->id, 'theory' => '77', 'practical' => '85', 'note' => 'Dari laporan']])->assertSessionHasNoErrors();
    ($this->as)($this->user)->withHeaders($html)->get($url)->assertOk()->assertSee('value="77"', false)->assertSee('value="85"', false)->assertSee('Dari laporan')->assertSee('1 dari '.$n.' siswa sudah dinilai');
    ($this->as)($this->user)->get(route('tentor.siswa.nilai', ['minggu' => $this->week->toDateString()]))->assertOk()->assertSee('value="77"', false);

    // Tentor lain tidak melihat laporan Pertemuan ini.
    ($this->as)($this->other)->withHeaders($html)->get($url)->assertNotFound();
});
