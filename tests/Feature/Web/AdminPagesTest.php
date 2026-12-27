<?php

use App\Domain\Admin\AdminMenu;
use App\Enums\DeviceSource;
use App\Enums\Role;
use App\Models\School;
use App\Models\SchoolClass;

beforeEach(function () {
    $this->withoutVite();
});

dataset('admin_pages', fn () => array_map(
    fn (string $slug) => "/admin/{$slug}",
    AdminMenu::placeholderSlugs(),
));

it('admin membuka Beranda Admin dengan sidebar sesuai menu referensi', function () {
    actingAsRole(Role::Admin);

    $this->get('/admin')
        ->assertOk()
        // assertSeeInOrder meng-escape teksnya sendiri, jadi "&" ditulis apa adanya.
        ->assertSeeInOrder(['Utama', 'Beranda', 'Tindak Lanjut', 'Data Induk', 'Sekolah Mitra', 'Modul Siswa', 'Penjadwalan', 'Kelompok', 'Jadwal', 'Administrasi', 'Verifikasi Laporan', 'Izin & Pengganti', 'Pengesahan Pengganti', 'Presensi & Honor', 'Honorarium', 'Aset', 'Inventaris', 'Lainnya', 'Pengaturan'])
        ->assertSee('aria-current="page"', false)
        ->assertSee('Akses cepat');
});

it('kartu Akses cepat di Beranda menautkan ke halaman menunya', function () {
    actingAsRole(Role::Admin);

    $this->get('/admin')
        ->assertOk()
        ->assertSee(route('admin.tindak-lanjut'), false)
        ->assertSee(route('admin.verifikasi-laporan'), false);
});

it('admin membuka setiap halaman menu dan melihat kebutuhan SRS-nya', function (string $url) {
    actingAsRole(Role::Admin);

    $slug = mb_substr($url, mb_strlen('/admin/'));
    $item = AdminMenu::items()[$slug];

    $this->get($url)
        ->assertOk()
        ->assertSee($item['title'])
        ->assertSee('Halaman ini belum tersedia.')
        ->assertSee('aria-current="page"', false);
})->with('admin_pages');

it('setiap menu di sidebar punya rute, tidak ada yang nonaktif lagi', function () {
    actingAsRole(Role::Admin);

    $html = $this->get('/admin')->assertOk()->getContent();

    // Hanya daftar menu sidebar (<nav>) yang diperiksa: panel Buat Baru sengaja menampilkan aksi
    // modul yang belum ada (Jadwal, Pengadaan) dalam keadaan redup.
    $nav = str($html)->after('<nav class="flex-1')->before('</nav>')->toString();

    expect($nav)->toContain('Sekolah Mitra')->not->toContain('belum tersedia"');
});

it('sidebar memakai dropdown per grup dan hanya grup halaman aktif yang terbuka', function (string $url, string $openGroup) {
    actingAsRole(Role::Admin);

    $html = $this->get($url)->assertOk()->getContent();

    // Satu <details> per grup, bernama sama agar peramban menutup grup lain saat satu dibuka.
    expect(substr_count($html, '<details'))->toBe(count(AdminMenu::groups()));
    expect(substr_count($html, 'name="admin-nav"'))->toBe(count(AdminMenu::groups()));

    preg_match_all('/<details([^>]*)>\s*<summary.*?<span[^>]*>([^<]+)<\/span>/s', $html, $matches, PREG_SET_ORDER);
    $open = [];

    foreach ($matches as $group) {
        if (str_contains($group[1], ' open')) {
            $open[] = html_entity_decode(trim($group[2]));
        }
    }

    expect($open)->toBe([$openGroup]);
})->with([
    ['/admin', 'Utama'],
    ['/admin/sekolah-mitra', 'Data Induk'],
    ['/admin/jadwal', 'Penjadwalan'],
    ['/admin/honorarium', 'Presensi & Honor'],
    ['/admin/pengaturan', 'Lainnya'],
]);

it('sidebar memuat aksi utama Buat Baru; hanya modul yang sudah ada jadi tautan', function () {
    actingAsRole(Role::Admin);
    $html = $this->get('/admin')->assertOk()->getContent();

    expect($html)->toContain('id="buat-baru"')->toContain('Buat Baru');

    foreach (AdminMenu::createActions() as $action) {
        expect($html)->toContain($action['label']);

        if (in_array($action['slug'], AdminMenu::IMPLEMENTED, true)) {
            // Tautan membuka dialog tambah di halaman tujuan.
            $target = route('admin.'.$action['slug']).($action['fragment'] ? '#'.$action['fragment'] : '');
            expect($html)->toContain($target);
        } else {
            expect($html)->toContain($action['label'].' belum tersedia');
        }
    }
});

it('fragment aksi Buat Baru menunjuk dialog yang benar-benar ada di halaman tujuan', function () {
    actingAsRole(Role::Admin);
    // Dialog tambah siswa/kelas hanya dirender bila sudah ada sekolah aktif dan tahun ajaran.
    SchoolClass::factory()->for(School::factory())->create(['academic_year' => '2026/2027']);

    foreach (AdminMenu::createActions() as $action) {
        if (! in_array($action['slug'], AdminMenu::IMPLEMENTED, true) || $action['fragment'] === null) {
            continue;
        }

        $target = $this->get(route('admin.'.$action['slug']))->assertOk()->getContent();
        expect($target)->toContain('id="'.$action['fragment'].'"');
    }
});

it('menampilkan navigasi bawah di layar HP dengan menu aktif ditandai', function () {
    actingAsRole(Role::Admin);
    $html = $this->get('/admin/jadwal')->assertOk()->getContent();

    expect($html)->toContain('Navigasi utama');

    foreach (AdminMenu::bottomNav() as $item) {
        expect($html)->toContain($item['label']);
    }

    // Menu dibuka dari navigasi bawah, jadi hanya ada satu tombol drawer.
    expect(substr_count($html, 'data-drawer-toggle'))->toBe(1);
    // Isi halaman diberi ruang agar tidak tertutup navigasi bawah.
    expect($html)->toContain('max-md:pb-24');
});

it('setiap grup sidebar menampilkan ikonnya sendiri', function () {
    actingAsRole(Role::Admin);
    $html = $this->get('/admin')->assertOk()->getContent();

    foreach (AdminMenu::groupIcons() as $group => $icon) {
        expect(file_exists(resource_path("svg/icons/{$icon}.svg")))->toBeTrue();
        expect($html)->toContain('>'.e($group).'<');
    }
});

it('setiap ikon yang dipakai menu dan enum Admin punya berkas SVG', function () {
    // x-icon membaca berkas langsung, jadi ikon yang hilang membuat halaman galat 500 hanya bila datanya muncul.
    $names = collect(AdminMenu::items())->pluck('icon')
        ->merge(AdminMenu::groupIcons())
        ->merge(collect(AdminMenu::createActions())->pluck('icon'))
        ->merge(collect(DeviceSource::cases())->map->icon());

    foreach ($names->unique() as $icon) {
        expect(file_exists(resource_path("svg/icons/{$icon}.svg")))->toBeTrue("Ikon {$icon}.svg tidak ada.");
    }
});

it('peran lain tidak dapat membuka halaman Admin', function (Role $role, string $url) {
    actingAsRole($role);

    $this->get($url)->assertForbidden();
})->with('all_roles_except_admin')->with([...['/admin'], ...array_map(fn (string $s) => "/admin/{$s}", AdminMenu::placeholderSlugs())]);

it('tamu diarahkan ke halaman masuk', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with([...['/admin'], ...array_map(fn (string $s) => "/admin/{$s}", AdminMenu::placeholderSlugs())]);

it('slug yang tidak dikenal menghasilkan 404', function () {
    actingAsRole(Role::Admin);

    $this->get('/admin/menu-tidak-ada')->assertNotFound();
});
