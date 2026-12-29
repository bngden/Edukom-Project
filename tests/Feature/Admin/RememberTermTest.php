<?php

use App\Enums\Role;
use App\Models\School;

beforeEach(function () {
    $this->withoutVite();
    $this->withHeaders(['Accept' => 'text/html']);
    $this->a = School::factory()->create(['name' => 'Sekolah Alfa', 'is_active' => true]);
    $this->b = School::factory()->create(['name' => 'Sekolah Beta', 'is_active' => true]);
});

it('mengingat sekolah, tahun ajaran, dan semester terakhir per pengguna di semua halaman terkait', function () {
    actingAsRole(Role::Admin);

    $this->get('/admin/kelompok?sekolah='.$this->b->id.'&tahun=2025/2026&semester=even')->assertOk();

    foreach (['/admin/kelompok', '/admin/jadwal', '/admin/kesepakatan-kalender', '/admin/program'] as $path) {
        $this->get($path)->assertOk()
            ->assertSee('<option value="'.$this->b->id.'" selected', false)
            ->assertSee('2025/2026');
    }
    $this->get('/admin/peserta-kelas')->assertOk()->assertSee('<option value="'.$this->b->id.'" selected', false);
});

it('pilihan di URL diutamakan dari pilihan tersimpan', function () {
    actingAsRole(Role::Admin);
    $this->get('/admin/jadwal?sekolah='.$this->b->id)->assertOk();
    $this->get('/admin/jadwal?sekolah='.$this->a->id)->assertOk()
        ->assertSee('<option value="'.$this->a->id.'" selected', false)
        ->assertDontSee('<option value="'.$this->b->id.'" selected', false);
});

it('sekolah tersimpan yang sudah nonaktif kembali ke pilihan bawaan', function () {
    actingAsRole(Role::Admin);
    $this->get('/admin/kelompok?sekolah='.$this->b->id)->assertOk();
    $this->b->forceFill(["is_active" => false, "deactivated_at" => now()])->save();
    $this->get('/admin/kelompok')->assertOk()->assertDontSee('<option value="'.$this->b->id.'" selected', false);
});

it('Kesiapan Operasional tetap boleh Semua sekolah', function () {
    actingAsRole(Role::Admin);
    $this->get('/admin/kelompok?sekolah='.$this->b->id)->assertOk();
    $this->get('/admin/kesiapan-operasional')->assertOk();
});
