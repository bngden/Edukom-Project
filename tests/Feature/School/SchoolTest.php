<?php

use App\Domain\School\SchoolDuplicates;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolCooperation;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
});

/**
 * @return array<string, mixed>
 */
function schoolPayload(array $overrides = []): array
{
    return [
        'name' => 'SD Negeri 2 Depok',
        'npsn' => '20401052',
        'address' => 'Jl. Affandi No. 12, Caturtunggal, Kec. Depok',
        'regency' => 'Kab. Sleman',
        'contact_phone' => '0812-7890-4321',
        'pic_name' => 'Dra. Endang Wuryani',
        'latitude' => -7.7682940,
        'longitude' => 110.3891420,
        'geofence_radius_m' => 100,
        'requires_physical_sheet' => true,
        ...$overrides,
    ];
}

function schoolAudits(): array
{
    return AuditLog::query()->where('action', 'like', 'school%')->pluck('action')->all();
}

it('admin menambah sekolah dan perubahannya tercatat', function () {
    actingAsRole(Role::Admin);

    $id = $this->postJson('/api/v1/schools', schoolPayload())
        ->assertCreated()
        ->assertJsonPath('data.name', 'SD Negeri 2 Depok')
        ->assertJsonPath('data.npsn', '20401052')
        ->assertJsonPath('data.pic_name', 'Dra. Endang Wuryani')
        ->assertJsonPath('data.contact_phone', '0812-7890-4321')
        ->assertJsonPath('data.requires_physical_sheet', true)
        ->assertJsonPath('data.has_location', true)
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    expect(School::findOrFail($id)->pic_name)->toBe('Dra. Endang Wuryani');
    expect(schoolAudits())->toContain('school.created');
});

it('menolak NPSN yang sudah terdaftar', function () {
    actingAsRole(Role::Admin);
    School::factory()->create(['npsn' => '20401052']);

    $this->postJson('/api/v1/schools', schoolPayload())
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonPath('errors.npsn.0', 'NPSN sudah terdaftar pada sekolah lain.');
});

it('NPSN wajib dan harus 8 angka', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/schools', schoolPayload(['npsn' => null]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('npsn');
    $this->postJson('/api/v1/schools', schoolPayload(['name' => 'SD Lain', 'npsn' => '123']))
        ->assertStatus(422)
        ->assertJsonPath('errors.npsn.0', 'NPSN harus 8 angka.');
});

it('profil wajib memuat nomor kontak sekolah dan nama penanggung jawab', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/schools', schoolPayload(['contact_phone' => null, 'pic_name' => null]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['contact_phone', 'pic_name']);
});

it('menemukan sekolah mirip walau namanya disingkat', function () {
    $existing = School::factory()->create(['name' => 'SD Negeri 2 Depok', 'regency' => 'Kab. Sleman']);

    $candidates = SchoolDuplicates::candidatesFor('SD N 2 Depok', 'Kab. Sleman');

    expect($candidates->pluck('id')->all())->toContain($existing->id);
    expect($candidates->first()->similarity)->toBeGreaterThanOrEqual(82);
});

it('tidak menandai sekolah yang jelas berbeda sebagai mirip', function () {
    School::factory()->create(['name' => 'SD Muhammadiyah Sapen', 'regency' => 'Kota Yogyakarta']);

    expect(SchoolDuplicates::candidatesFor('SD Kanisius Kalasan', 'Kab. Sleman'))->toBeEmpty();
});

it('nama yang sudah disamakan identik menjadi kandidat walau wilayahnya berbeda', function () {
    $existing = School::factory()->create(['name' => 'SD Negeri 2 Depok', 'regency' => 'Kab. Sleman']);

    $candidates = SchoolDuplicates::candidatesFor('  sd negeri 2, depok ', 'Kota Depok');

    expect($candidates->pluck('id')->all())->toBe([$existing->id]);
    expect($candidates->first()->match_reason)->toBe('same_name');
});

it('nama yang berbeda paling banyak 2 huruf hanya kandidat bila kabupaten/kota sama', function () {
    $existing = School::factory()->create(['name' => 'SD Negeri 2 Depok', 'regency' => 'Kab. Sleman']);

    // "depok" → "depak": beda 1 huruf, salah ketik tepat pada kata terpanjang.
    expect(SchoolDuplicates::candidatesFor('SD Negeri 2 Depak', 'Kab. Sleman')->pluck('id')->all())->toBe([$existing->id]);
    expect(SchoolDuplicates::candidatesFor('SD Negeri 2 Depak', 'Kab. Bantul'))->toBeEmpty();
});

it('nama yang berbeda lebih dari 2 huruf bukan kandidat', function () {
    School::factory()->create(['name' => 'SD Negeri 2 Depok', 'regency' => 'Kab. Sleman']);

    // "2 depok" → "5 dapuk": beda 3 huruf.
    expect(SchoolDuplicates::candidatesFor('SD Negeri 5 Dapuk', 'Kab. Sleman'))->toBeEmpty();
});

it('menolak profil baru tanpa alasan bila ada sekolah mirip, termasuk lewat API langsung', function () {
    actingAsRole(Role::Admin);
    School::factory()->create(['name' => 'SD Negeri 2 Depok', 'regency' => 'Kab. Sleman', 'npsn' => '20401999']);

    $this->postJson('/api/v1/schools', schoolPayload(['name' => 'SD N 2 Depok']))
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['duplicate_override_reason']);

    expect(School::query()->count())->toBe(1);
});

it('endpoint duplikat mengembalikan kandidat mirip', function () {
    actingAsRole(Role::Admin);
    School::factory()->create(['name' => 'SD Negeri 2 Depok', 'regency' => 'Kab. Sleman']);

    $this->getJson('/api/v1/schools/duplicates?search=SD+N+2+Depok&regency=Kab.+Sleman')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'SD Negeri 2 Depok');
});

it('mencatat alasan bila admin tetap membuat sekolah walau ada yang mirip', function () {
    actingAsRole(Role::Admin);
    School::factory()->create(['name' => 'SD Negeri 2 Depok', 'regency' => 'Kab. Sleman', 'npsn' => '20401999']);

    $this->postJson('/api/v1/schools', schoolPayload([
        'duplicate_override_reason' => 'Sekolah berbeda, satu gedung dua NPSN.',
    ]))->assertCreated();

    $audit = AuditLog::query()->where('action', 'school.created')->latest('id')->firstOrFail();
    expect($audit->reason)->toBe('Sekolah berbeda, satu gedung dua NPSN.');
});

it('mencatat perubahan titik lokasi dan batas area tersendiri', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create(['geofence_radius_m' => 100]);

    $this->patchJson("/api/v1/schools/{$school->id}", schoolPayload([
        'npsn' => $school->npsn,
        'geofence_radius_m' => 150,
        'latitude' => -7.7700000,
        'longitude' => 110.3900000,
    ]))->assertOk()->assertJsonPath('data.geofence_radius_m', 150);

    expect(schoolAudits())->toContain('school.location_changed');
});

it('tidak mencatat perubahan lokasi bila hanya nama yang berubah', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    $this->patchJson("/api/v1/schools/{$school->id}", schoolPayload([
        'name' => 'SD Negeri 2 Depok Baru',
        'npsn' => $school->npsn,
        'latitude' => $school->latitude,
        'longitude' => $school->longitude,
        'geofence_radius_m' => $school->geofence_radius_m,
    ]))->assertOk();

    expect(schoolAudits())->not->toContain('school.location_changed');
});

it('lintang dan bujur harus diisi berpasangan dan dalam rentang wajar', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/schools', schoolPayload(['npsn' => null, 'longitude' => null]))
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR');

    $this->postJson('/api/v1/schools', schoolPayload(['npsn' => null, 'latitude' => -200]))
        ->assertStatus(422);
});

it('menonaktifkan sekolah dengan alasan wajib, lalu mengaktifkan kembali', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    $this->postJson("/api/v1/schools/{$school->id}/deactivate", [])
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR');

    $this->postJson("/api/v1/schools/{$school->id}/deactivate", ['reason' => 'Kerja sama tidak dilanjutkan.'])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status_label', 'Nonaktif');

    $this->postJson("/api/v1/schools/{$school->id}/deactivate", ['reason' => 'Sudah nonaktif.'])
        ->assertStatus(409);

    $this->postJson("/api/v1/schools/{$school->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    expect(schoolAudits())->toContain('school.deactivated')->toContain('school.activated');
});

it('sekolah tanpa kerja sama dapat dihapus, yang sudah dipakai tidak', function () {
    actingAsRole(Role::Admin);

    $unused = School::factory()->create();
    $this->deleteJson("/api/v1/schools/{$unused->id}")->assertNoContent();
    expect(School::find($unused->id))->toBeNull();

    $used = School::factory()->create();
    SchoolCooperation::factory()->for($used)->create();

    $this->deleteJson("/api/v1/schools/{$used->id}")
        ->assertStatus(409)
        ->assertJsonPath('code', 'REFERENCE_IN_USE');

    expect(School::find($used->id))->not->toBeNull();
});

it('daftar sekolah menyaring status, wilayah, dan pencarian', function () {
    actingAsRole(Role::Admin);

    School::factory()->create(['name' => 'SD Negeri 2 Depok', 'regency' => 'Kab. Sleman']);
    School::factory()->create(['name' => 'SD Muhammadiyah Sapen', 'regency' => 'Kota Yogyakarta']);
    School::factory()->inactive()->create(['name' => 'SD Nonaktif', 'regency' => 'Kab. Bantul']);

    $this->getJson('/api/v1/schools')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/schools?status=all')->assertOk()->assertJsonCount(3, 'data');
    $this->getJson('/api/v1/schools?status=inactive')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/schools?regency=Kota+Yogyakarta')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/schools?search=Depok')->assertOk()->assertJsonCount(1, 'data');
});

it('pencarian mencocokkan NPSN sama persis atau nama yang mengandung kata', function () {
    actingAsRole(Role::Admin);
    School::factory()->create(['name' => 'SD Negeri 2 Depok', 'npsn' => '20401052', 'regency' => 'Kab. Sleman']);
    School::factory()->create(['name' => 'SD Kanisius Kalasan', 'npsn' => '20401107', 'regency' => 'Kab. Sleman']);

    $this->getJson('/api/v1/schools?search=20401052')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.npsn', '20401052');
    // Sebagian NPSN tidak dicocokkan; nama tidak mengandung angka itu.
    $this->getJson('/api/v1/schools?search=20401')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/schools?search=kanisius')->assertOk()->assertJsonCount(1, 'data');
    // Kabupaten/kota bukan kunci pencarian (cukup lewat saringan regency).
    $this->getJson('/api/v1/schools?search=Sleman')->assertOk()->assertJsonCount(0, 'data');
});

it('owner dapat melihat tetapi tidak dapat mengubah sekolah', function () {
    actingAsRole(Role::Owner);
    $school = School::factory()->create();

    $this->getJson('/api/v1/schools')->assertOk();
    $this->getJson("/api/v1/schools/{$school->id}")->assertOk();

    $this->postJson('/api/v1/schools', schoolPayload())->assertForbidden();
    $this->patchJson("/api/v1/schools/{$school->id}", schoolPayload())->assertForbidden();
    $this->getJson("/api/v1/schools/{$school->id}/upcoming-meetings")->assertForbidden();
    $this->deleteJson("/api/v1/schools/{$school->id}")->assertForbidden();
});

it('peran selain owner dan admin tidak dapat melihat sekolah', function (Role $role) {
    actingAsRole($role);

    $this->getJson('/api/v1/schools')->assertForbidden();
})->with('all_roles_except_owner_admin');

it('tamu menerima 401', function () {
    $school = School::factory()->create();

    $this->getJson('/api/v1/schools')->assertUnauthorized();
    $this->postJson('/api/v1/schools', schoolPayload())->assertUnauthorized();
    $this->getJson("/api/v1/schools/{$school->id}")->assertUnauthorized();
});

it('batas area sekolah baru memakai nilai awal dari parameter kebijakan', function () {
    actingAsRole(Role::Admin);
    (new PolicyParameterSeeder)->run();

    $id = $this->postJson('/api/v1/schools', schoolPayload(['geofence_radius_m' => null]))
        ->assertCreated()
        ->json('data.id');

    // AC-ADM-01.12: nilai awal 150 meter dari default_school_radius_meters.
    expect(School::findOrFail($id)->geofence_radius_m)->toBe(150);
});

it('halaman Sekolah Mitra menampilkan profil, kerja sama, dan penanda MoU Belum Diunggah', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create(['name' => 'SD Negeri 2 Depok', 'pic_name' => 'Dra. Endang Wuryani']);
    SchoolCooperation::factory()->for($school)->schoolComputer()->create(['document_number' => '014/EJA-MOU/VII/2026']);

    $this->get('/admin/sekolah-mitra?search=Depok')
        ->assertOk()
        ->assertSee('SD Negeri 2 Depok');

    $this->get("/admin/sekolah-mitra/{$school->id}")
        ->assertOk()
        ->assertSee('Dra. Endang Wuryani')
        ->assertSee('Komputer Sekolah')
        ->assertSee('014/EJA-MOU/VII/2026')
        ->assertSee('MoU Belum Diunggah')
        ->assertSee('data-location-picker', false)
        ->assertSee('Pertemuan yang belum berlangsung (0)')
        ->assertDontSee('Batalkan kerja sama');
});

it('form web menambah sekolah dan kerja sama dengan isian revisi', function () {
    actingAsRole(Role::Admin);

    $this->post('/admin/sekolah-mitra', [...schoolPayload(), '_bag' => 'create'])->assertRedirect();
    $school = School::query()->where('npsn', '20401052')->firstOrFail();

    $this->post("/admin/sekolah-mitra/{$school->id}/kerja-sama", [
        '_bag' => 'cooperation',
        'academic_year' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'device_source' => 'edukom_laptop',
        'document_number' => 'MOU-01',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($school->cooperations()->sole()->document_number)->toBe('MOU-01');
});
