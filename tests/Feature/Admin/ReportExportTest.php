<?php

use App\Domain\Administration\DocumentReviews;
use App\Domain\Reporting\MeetingReportReviews;
use App\Domain\Versioning\VersionTimeline;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\DocumentObligation;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
use App\Models\ReportExport;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    Storage::fake();
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'meeting_report_deadline_hours']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->first();
    $this->mt = MeetingTutor::query()->where('meeting_id', $this->meeting->id)->where('is_valid_assignment', true)->with('tutor')->first();
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
});

it('laporan peserta memuat sekolah, tahun ajaran, kelas, kelompok, nama siswa, dan status, tanpa NIS dan NISN (AC-AD-35.1)', function () {
    $d = $this->getJson('/api/v1/reports/participants')->assertOk()->json('data');
    expect($d['headers'])->toBe(['Sekolah', 'Tahun ajaran', 'Kelas', 'Kelompok', 'Nama siswa', 'Status'])
        ->and($d['total'])->toBe(3)->and($d['rows'][0][0])->toBe('SD Negeri 2 Depok')->and($d['rows'][0][2])->toBe('4A')->and($d['rows'][0][3])->toBe('Kelompok A (4A)');
});

it('laporan jadwal memuat sekolah, program, kelompok, tentor, tanggal, jam, status, dan penerbit (AC-AD-35.2)', function () {
    $d = $this->getJson('/api/v1/reports/schedule')->assertOk()->json('data');
    expect($d['headers'])->toBe(['Sekolah', 'Program', 'Kelompok', 'Tentor', 'Tanggal', 'Jam', 'Status', 'Penerbit jadwal'])
        ->and($d['total'])->toBeGreaterThan(0)->and($d['rows'][0][6])->toBe('Terbit')->and($d['rows'][0][7])->toBe($this->admin->name);
});

it('laporan realisasi memuat hasil, status laporan, pemeriksa, dan siswa hadir (AC-AD-35.3)', function () {
    MeetingReportReviews::submit($this->meeting, $this->mt->tutor, ['result' => 'Terlaksana', 'attendance' => ['hadir' => 3]]);
    $d = $this->getJson('/api/v1/reports/realization?from='.$this->meeting->date->toDateString().'&to='.$this->meeting->date->toDateString())->assertOk()->json('data');
    expect($d['headers'])->toContain('Hasil pelaksanaan', 'Status laporan', 'Keterlambatan', 'Pemeriksa', 'Siswa hadir')
        ->and($d['rows'][0][4])->toBe('Terlaksana')->and($d['rows'][0][5])->toBe('Menunggu Verifikasi')->and($d['rows'][0][8])->toBe(3);
});

it('laporan kelengkapan dokumen memuat tentor, jenis, periode, cakupan, tenggat, status, unggah pertama, keterlambatan (AC-AD-35.4)', function () {
    $o = DocumentObligation::query()->whereHas('type', fn ($q) => $q->where('code', 'prosem'))->firstOrFail();
    Storage::put('docs/p.pdf', '%PDF-1.4 x');
    $this->travelTo($o->due_date->addDays(3)->setTime(9, 0));
    DocumentReviews::submit($o, 'docs/p.pdf', 'p.pdf');
    $d = $this->getJson('/api/v1/reports/documents?tutor_id='.$o->tutor_id)->assertOk()->json('data');
    $row = collect($d['rows'])->first(fn ($r) => $r[4] === $o->due_date->translatedFormat('d F Y') && $r[1] === $o->type->name);
    expect($d['headers'])->toBe(['Tentor', 'Jenis dokumen', 'Periode', 'Cakupan', 'Tenggat', 'Status', 'Unggah pertama', 'Keterangan keterlambatan'])
        ->and($row[5])->toBe('Menunggu pemeriksaan')->and($row[7])->toBe('Terlambat 3 hari')->and($row[6])->not->toBe('');
});

it('hasil mengikuti penyaring dan menampilkan Hasil Kosong (AC-AD-35.5)', function () {
    $this->getJson('/api/v1/reports/participants?class_id='.$this->world['group']->division->classes()->first()->id)->assertOk()->assertJsonPath('data.total', 3);
    $this->getJson('/api/v1/reports/participants?academic_year=2030/2031')->assertOk()->assertJsonPath('data.total', 0)->assertJsonPath('data.empty', true);
    $this->getJson('/api/v1/reports/schedule?status=draft')->assertOk()->assertJsonPath('data.empty', true);
    $this->getJson('/api/v1/reports/participants?from=2026-12-31&to=2026-01-01')->assertStatus(422);
    $this->withHeaders($this->html)->get('/admin/laporan-ekspor?jenis=participants&academic_year=2030/2031')->assertOk()->assertSee('Tidak ada data pada penyaring ini');
});

it('ekspor tersedia sebagai lembar kerja dan dokumen siap cetak dengan judul, penyaring, pengekspor, dan waktu (AC-AD-35.6)', function () {
    $csv = $this->get('/api/v1/reports/participants/export?format=csv&academic_year=2026/2027')->assertOk()->streamedContent();
    expect($csv)->toContain('Laporan Peserta')->toContain('"Tahun ajaran";2026/2027')->toContain('"Diekspor oleh"')->toContain($this->admin->name)->toContain('"Waktu ekspor";"25/11/2026 10:00"')->toContain('Nama siswa');

    $html = $this->get('/api/v1/reports/participants/export?format=print')->assertOk()->getContent();
    expect($html)->toContain('<h1>Laporan Peserta</h1>')->toContain('Diekspor oleh '.$this->admin->name)->toContain('25/11/2026 10:00');
    $this->get('/api/v1/reports/unknown')->assertNotFound();
});

it('ekspor hanya untuk Admin dan berkas siap hanya dapat diunduh pemiliknya (AC-AD-35.7)', function () {
    $export = ReportExport::query()->findOrFail($this->postJson('/api/v1/reports/schedule/exports', ['format' => 'csv'])->assertStatus(202)->json('data.id'));
    expect($export->user_id)->toBe($this->admin->id);

    actingAsRole(Role::Admin);
    $this->getJson("/api/v1/report-exports/{$export->id}/download")->assertForbidden();

    foreach ([Role::Owner, Role::Tentor, Role::Kurir, Role::Teknisi] as $role) {
        actingAsRole($role);
        $this->getJson('/api/v1/reports/participants')->assertForbidden();
        $this->get('/api/v1/reports/participants/export')->assertForbidden();
        $this->postJson('/api/v1/reports/schedule/exports')->assertForbidden();
        $this->getJson('/api/v1/report-exports')->assertForbidden();
        $this->withHeaders($this->html)->get('/admin/laporan-ekspor')->assertForbidden();
    }
});

it('melebihi batas ekspor langsung ditolak dan berkas dapat disiapkan lalu diunduh dengan notifikasi (AC-AD-35.8)', function () {
    (new PolicyParameterSeeder)->run(['export_row_limit']);
    $p = PolicyParameter::query()->where('key', 'export_row_limit')->firstOrFail();
    VersionTimeline::add((new PolicyParameterVersion(['policy_parameter_id' => $p->id, 'value' => 2, 'effective_from' => config('edukom.policy_base_date')]))->setRelation('parameter', $p), 'Uji');
    $this->getJson('/api/v1/reports/participants/export')->assertStatus(409)->assertJsonPath('code', 'EXPORT_TOO_LARGE');

    $id = $this->postJson('/api/v1/reports/participants/exports', ['format' => 'csv'])->assertStatus(202)->json('data.id');
    $e = ReportExport::query()->findOrFail($id);
    expect($e->status)->toBe('ready')->and($e->row_count)->toBe(3);
    expect($this->admin->notifications()->where('data->event', 'report.export_ready')->count())->toBe(1);

    $r = $this->get("/api/v1/report-exports/{$id}/download")->assertOk();
    expect($r->getContent())->toContain('Laporan Peserta')->toContain('Nama siswa');
    $this->getJson('/api/v1/report-exports')->assertOk()->assertJsonPath('data.0.status', 'ready');

    $printId = $this->postJson('/api/v1/reports/participants/exports', ['format' => 'print'])->json('data.id');
    $this->get("/api/v1/report-exports/{$printId}/download")->assertOk()->assertSee('<h1>Laporan Peserta</h1>', false);
    $this->postJson('/api/v1/reports/participants/exports', ['format' => 'xls'])->assertStatus(422);
});

it('setiap ekspor tercatat pada riwayat perubahan (AC-AD-35.9)', function () {
    $this->get('/api/v1/reports/schedule/export')->assertOk();
    $this->postJson('/api/v1/reports/schedule/exports', ['format' => 'csv'])->assertStatus(202);

    $log = AuditLog::query()->where('action', 'report.exported')->sole();
    expect($log->actor_id ?? $log->user_id)->toBe($this->admin->id)->and($log->subject_label ?? 'Laporan Jadwal')->toBe('Laporan Jadwal');
    expect(AuditLog::query()->where('action', 'report.prepared')->count())->toBe(1);
});

it('halaman Laporan & Ekspor menampilkan jenis laporan, penyaring, dan berkas saya', function () {
    $this->postJson('/api/v1/reports/schedule/exports', ['format' => 'csv'])->assertStatus(202);
    $this->withHeaders($this->html)->get('/admin/laporan-ekspor?jenis=schedule')->assertOk()
        ->assertSee('Laporan Jadwal')->assertSee('Ekspor lembar kerja')->assertSee('Dokumen siap cetak')->assertSee('Berkas ekspor saya')->assertSee('Unduh');
    $this->withHeaders($this->html)->get('/admin/laporan-ekspor/ekspor?jenis=schedule&format=csv')->assertOk();
});

it('REV-6 laporan realisasi: siswa hadir dihitung dari status present dan hasil berlabel Indonesia', function () {
    MeetingReportReviews::submit($this->meeting, $this->mt->tutor, ['result' => 'held', 'attendance' => ['1' => 'present', '2' => 'present', '3' => 'absent', '4' => 'permit']]);
    $d = $this->getJson('/api/v1/reports/realization?from='.$this->meeting->date->toDateString().'&to='.$this->meeting->date->toDateString())->assertOk()->json('data');
    expect($d['rows'][0][4])->toBe('Terlaksana')->and($d['rows'][0][8])->toBe(2);
});

it('REV-7 filter status berupa pilihan berlabel Indonesia dan kelompok memuat nama sekolah', function () {
    $this->withoutVite();
    $this->withHeaders($this->html)->get('/admin/laporan-ekspor?jenis=realization')->assertOk()
        ->assertSee('<option value="verified"', false)->assertSee('Terverifikasi')->assertSee('Belum dikirim')->assertDontSee('mis. verified')
        ->assertSee($this->world['school']->name.' — '.$this->world['group']->name);
});

it('REV-8 laporan dokumen: cakupan memuat sekolah, semester dan tanggal berbahasa Indonesia', function () {
    $o = DocumentObligation::query()->whereHas('type', fn ($q) => $q->where('code', 'prosem'))->firstOrFail();
    $d = $this->getJson('/api/v1/reports/documents?tutor_id='.$o->tutor_id)->assertOk()->json('data');
    $row = collect($d['rows'])->first(fn ($r) => $r[1] === $o->type->name);
    expect($row[3])->toContain($o->school->name)->and($row[4])->toBe($o->due_date->translatedFormat('d F Y'))->and($row[2])->not->toContain('odd')->not->toContain('even');
});

it('menyediakan Rekap Absen Siswa, Rekap Nilai Siswa, dan Rekap Presensi Tentor dengan kolom yang tetap', function () {
    $this->getJson('/api/v1/reports/student_attendance')->assertOk()->assertJsonPath('data.headers.0', 'Nama');
    $nilai = $this->getJson('/api/v1/reports/scores')->assertOk()->json('data.headers');
    expect($nilai[0])->toBe('Nama siswa')->and(end($nilai))->toBe('Rata-rata');
    expect($this->getJson('/api/v1/reports/tutor_presence')->assertOk()->json('data.headers'))->toBe(['Tentor', 'Sekolah', 'Kelompok', 'Pertemuan', 'Masuk', 'Pulang', 'Status']);
    $this->withHeaders($this->html)->get('/admin/laporan-ekspor?jenis=tutor_presence')->assertOk()->assertSee('Rekap Presensi Tentor');
    $this->get('/api/v1/reports/tutor_presence/export?format=print')->assertOk()->assertSee('<h1>Rekap Presensi Tentor</h1>', false);
});

it('nama kelompok memuat kelasnya, gabungan kelas ditulis berurutan, dan nama di database tidak berubah', function () {
    $g = \App\Models\LearningGroup::query()->firstOrFail();
    expect($g->label())->toBe('Kelompok A (4A)');

    $division = $g->division;
    $class = \App\Models\SchoolClass::factory()->for($division->school)->create(['name' => '4B', 'grade' => 4, 'academic_year' => '2026/2027']);
    $student = \App\Models\Student::factory()->create();
    \App\Models\StudentEnrollment::factory()->for($division->school)->for($class, 'schoolClass')->for($student)
        ->create(['academic_year' => '2026/2027', 'started_on' => '2026-07-13', 'status' => \App\Enums\EnrollmentStatus::Validated]);
    \App\Models\GroupMembership::query()->create(['learning_group_id' => $g->id, 'student_id' => $student->id, 'effective_from' => '2026-07-13']);
    \App\Models\LearningGroup::forgetLabels();

    expect($g->fresh()->label())->toBe('Kelompok A (4A, 4B)')->and($g->fresh()->name)->toBe('Kelompok A');
});

it('Rekap Nilai Siswa memakai data nilai baru: bulanan, UTS, PAS, nilai akhir, dan ringkasan; cetak berheader kelompok', function () {
    $m = $this->meeting;
    $tutor = $this->mt->tutor;
    $students = \App\Domain\Administration\AssessmentActivities::targetStudents($m)->values();
    $week = \App\Domain\Students\StudentGrades::weekStart($m->date)->toDateString();
    $base = ['school_id' => $m->school_id, 'program_id' => $m->program_id, 'learning_group_id' => $m->learning_group_id, 'tutor_id' => $tutor->id, 'week_start' => $week];
    \App\Models\StudentScore::query()->create($base + ['student_id' => $students[0]->id, 'kind' => 'weekly', 'theory_score' => 80, 'practical_score' => 90]);
    \App\Models\StudentScore::query()->create($base + ['student_id' => $students[0]->id, 'kind' => 'uts', 'theory_score' => 70, 'practical_score' => 70]);
    \App\Models\StudentScore::query()->create($base + ['student_id' => $students[1]->id, 'kind' => 'weekly', 'theory_score' => 60, 'practical_score' => null]);

    $q = '?group_id='.$m->learning_group_id.'&academic_year=2026/2027&from=2026-11-01';
    $d = $this->getJson('/api/v1/reports/scores'.$q)->assertOk()->json('data');
    expect($d['headers'][0])->toBe('Nama siswa')->and(end($d['headers']))->toBe('Rata-rata')->and($d['headers'])->toContain('UTS', 'PAS', 'Huruf akhir');

    $row = collect($d['rows'])->first(fn ($r) => $r[0] === $students[0]->name);
    // Nilai akhir = rata-rata teori bulanan 80, praktik bulanan 90, UTS 70 = 80; huruf B.
    expect(end($row))->toBe('80')->and($row)->toContain('B');

    $html = $this->getJson('/api/v1/reports/scores/export'.$q.'&format=print')->assertOk()->getContent();
    expect($html)->toContain('Ulangan harian')->toContain('Nilai praktik')->toContain('Nilai tertinggi')->toContain('Nilai terendah')->toContain('Kepala Sekolah')->toContain('Pimpinan Edukom');
});

it('Rekap Portofolio Siswa menghitung karya per bulan dan menandai bulan tanpa karya', function () {
    $m = $this->meeting;
    $s = \App\Domain\Administration\AssessmentActivities::targetStudents($m)->values()[0];
    foreach (['2026-09-01', '2026-09-01', '2026-10-01'] as $month) {
        \App\Models\StudentPortfolio::query()->create(['school_id' => $m->school_id, 'program_id' => $m->program_id, 'learning_group_id' => $m->learning_group_id, 'student_id' => $s->id,
            'tutor_id' => $this->mt->tutor_id, 'month' => $month, 'title' => 'Karya uji', 'kind' => 'final', 'file_path' => 'x/y.png', 'file_name' => 'y.png']);
    }
    $d = $this->getJson('/api/v1/reports/portfolio_recap?group_id='.$m->learning_group_id.'&academic_year=2026/2027&from=2026-11-01')->assertOk()->json('data');
    $row = collect($d['rows'])->first(fn ($r) => $r[0] === $s->name);

    expect($d['headers'])->toContain('September', 'Oktober', 'Jumlah')->and($row[array_search('September', $d['headers'])])->toBe(2)
        ->and($row[array_search('Oktober', $d['headers'])])->toBe(1)->and($row[array_search('Agustus', $d['headers'])])->toBe('Belum ada')->and(end($row))->toBe(3);

    $list = $this->getJson('/api/v1/reports/portfolios?group_id='.$m->learning_group_id.'&from=2026-09-01')->assertOk()->json('data');
    expect($list['headers'])->toBe(['Nama siswa', 'Kelompok', 'Bulan', 'Karya', 'Jenis', 'Tentor'])->and($list['total'])->toBe(3);
});
