<?php

use App\Domain\Audit\AuditLabels;
use App\Domain\School\Regencies;
use App\Enums\Role;
use App\Models\School;
use App\Models\Tutor;
use App\Models\TutorSchoolDistance;

beforeEach(function () {
    $this->withoutVite();
});

// --- 1. Jarak tentor ke sekolah ---

it('jarak manual wajib beralasan dan terisi otomatis dari garis lurus', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create(['latitude' => -7.76, 'longitude' => 110.38]);
    $school = School::factory()->create(['latitude' => -7.79, 'longitude' => 110.38]);

    $this->get("/admin/tentor/{$tutor->id}")->assertOk()->assertSee('value="3,3"', false)->assertSee('Alasan');

    $this->post("/admin/tentor/{$tutor->id}/jarak", ['school_id' => $school->id, 'km' => '5,9'])
        ->assertSessionHasErrors('note', errorBag: 'distance');
    expect(TutorSchoolDistance::count())->toBe(0);

    $this->post("/admin/tentor/{$tutor->id}/jarak", ['school_id' => $school->id, 'km' => '5,9', 'note' => 'Lewat jalan raya'])
        ->assertSessionHasNoErrors();
    expect(TutorSchoolDistance::firstOrFail()->note)->toBe('Lewat jalan raya');
});

it('jarak tempuh jalan tidak boleh lebih kecil dari garis lurus', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create(['latitude' => -7.70, 'longitude' => 110.38]);
    $school = School::factory()->create(['latitude' => -7.76, 'longitude' => 110.40]);

    $response = $this->post("/admin/tentor/{$tutor->id}/jarak", ['school_id' => $school->id, 'km' => '5.9', 'note' => 'Perkiraan']);
    $response->assertSessionHasErrors('km', errorBag: 'distance');
    expect(session('errors')->getBag('distance')->first('km'))->toContain('tidak boleh lebih kecil dari jarak garis lurus');
    expect(TutorSchoolDistance::count())->toBe(0);
});

// --- 2-4. Sekolah Mitra ---

it('regency dinormalkan: Sleman dan Kab. Sleman menjadi satu wilayah', function () {
    expect(Regencies::normalize('Sleman'))->toBe('Kab. Sleman')
        ->and(Regencies::normalize('kabupaten  sleman'))->toBe('Kab. Sleman')
        ->and(Regencies::normalize('Kab Gunung Kidul'))->toBe('Kab. Gunungkidul')
        ->and(Regencies::normalize('Yogyakarta'))->toBe('Kota Yogyakarta')
        ->and(Regencies::normalize('Kota Magelang'))->toBe('Kota Magelang')
        ->and(Regencies::normalize('Klaten'))->toBe('Klaten');
});

it('menyimpan sekolah dengan kabupaten/kota yang sudah dinormalkan', function () {
    actingAsRole(Role::Admin);

    $this->post('/admin/sekolah-mitra', [
        'name' => 'SD Contoh Baru', 'npsn' => '12345678', 'regency' => 'Sleman', 'address' => 'Jl. Contoh 1',
        'pic_name' => 'Bu Ani', 'contact_phone' => '081234567890',
    ])->assertSessionHasNoErrors();

    expect(School::where('npsn', '12345678')->value('regency'))->toBe('Kab. Sleman');
});

it('total sekolah aktif terpisah dari hasil pencarian dan data uji disembunyikan', function () {
    actingAsRole(Role::Admin);
    School::factory()->count(2)->create(['is_active' => true]);
    School::factory()->create(['name' => 'UJI Katalon 1', 'is_active' => true]);

    $this->get('/admin/sekolah-mitra?search=zzzz')
        ->assertOk()
        ->assertSee('2 sekolah aktif terdaftar')
        ->assertSee('Tidak ada sekolah yang cocok dengan pencarian')
        ->assertDontSee('0 sekolah aktif terdaftar');

    $this->get('/admin/sekolah-mitra')->assertOk()->assertDontSee('UJI Katalon 1');
    $this->get('/admin/sekolah-mitra?show_test=1')->assertOk()->assertSee('UJI Katalon 1')->assertSee('3 sekolah aktif terdaftar');
});

it('form Tambah Sekolah memakai judul dan tombol Simpan yang menempel', function () {
    actingAsRole(Role::Admin);

    $this->get('/admin/sekolah-mitra?search=a')->assertOk()->assertSee('sticky top-0', false)->assertSee('sticky bottom-0', false);
});

// --- 5. Label riwayat dan notifikasi ---

it('seluruh kode aksi dan notifikasi yang dicatat kode punya label Indonesia', function () {
    $codes = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Domain')));

    foreach ($files as $file) {
        if (! str_ends_with((string) $file, '.php')) {
            continue;
        }

        $source = file_get_contents((string) $file);
        preg_match_all("/(?:Audit::record\(\s*|new EdukomNotification\(\s*)'([a-z_]+\.[a-z_]+)'/", $source, $m);
        $codes = [...$codes, ...$m[1]];
    }

    $missing = array_values(array_filter(array_unique($codes), fn (string $c) => AuditLabels::action($c) === 'Pembaruan sistem' || AuditLabels::action($c) === $c));

    expect($codes)->not->toBeEmpty()->and($missing)->toBe([]);
});

it('label riwayat dan notifikasi tidak menampilkan kode Inggris', function () {
    expect(AuditLabels::action('school.created'))->toBe('Menambah sekolah mitra')
        ->and(AuditLabels::event('calendar.verified'))->toBe('Kalender Akademik terverifikasi')
        ->and(AuditLabels::field('starts_on'))->toBe('Tanggal mulai')
        ->and(AuditLabels::action('school.something_new'))->not->toContain('school.')
        ->and(AuditLabels::event(null))->toBe('Notifikasi');
});

// --- 6. Jadwal ---

it('Jadwal: label Sudah Mengisi dan Belum Mengisi berbeda warna dan teks lama dihapus', function () {
    $view = file_get_contents(resource_path('views/admin/jadwal.blade.php'));

    expect($view)->not->toContain('sampai fitur itu ada')->and($view)->toContain("'Sudah Mengisi' ? 'success' : 'danger'");
});

// --- 7. Verifikasi dokumen ---

it('status dokumen Ditolak tampil sebagai Perlu Perbaikan', function () {
    expect(App\Enums\SubmissionStatus::Rejected->label())->toBe('Perlu Perbaikan')
        ->and(App\Enums\SubmissionStatus::Rejected->value)->toBe('rejected');
});

// --- 8. Beranda Admin ---

it('Beranda Admin tanpa teks placeholder dan kode kebutuhan SRS', function () {
    actingAsRole(Role::Admin);

    $this->get('/admin')->assertOk()
        ->assertDontSee('akan tampil di sini')
        ->assertDontSee('Kebutuhan AD-')
        ->assertSee('Pintasan lain');
});
