<?php

use App\Domain\Inventory\DeviceLabels;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\School;
use Database\Seeders\DeviceTypeSeeder;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
    $this->admin = actingAsRole(Role::Admin);
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $this->school = School::factory()->create(['name' => 'SMP Harapan']);
});

function devicePayload(array $over = []): array
{
    return [
        'device_type_id' => test()->type->id, 'brand' => 'Acer', 'model_name' => 'Aspire 3', 'serial_number' => 'SN-001',
        'acquired_on' => '2026-01-15', 'condition' => 'good', 'school_id' => null, ...$over,
    ];
}

function makeDevice(array $over = []): Device
{
    return Devices::create(devicePayload($over));
}

function csvFile(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('perangkat.csv', "\u{FEFF}".$content);
}

it('AC-30.1 mendaftarkan perangkat satu per satu dengan kode aset yang dibuat sistem', function () {
    $a = $this->postJson('/api/v1/devices', devicePayload())->assertCreated()->json('data');
    $b = $this->postJson('/api/v1/devices', devicePayload(['serial_number' => 'SN-002', 'school_id' => $this->school->id]))->assertCreated()->json('data');

    expect($a['asset_code'])->toBe(sprintf('EDK-%06d', $a['id']))->and($b['asset_code'])->not->toBe($a['asset_code'])
        ->and($a['status'])->toBe('available')->and($a['location']['label'])->toBe('Kantor Edukom')
        ->and($b['location']['label'])->toBe('SMP Harapan');
    expect(AuditLog::query()->where('action', 'device.created')->count())->toBe(2);
});

it('AC-30.1 unggah berkas menyimpan baris benar dan melaporkan baris bermasalah beserta alasan', function () {
    makeDevice(['serial_number' => 'SN-ADA']);
    $csv = "jenis_perangkat;merek;tipe;nomor_seri;tanggal_perolehan;kondisi;lokasi;catatan\n"
        ."Laptop;Acer;Aspire;SN-100;2026-02-01;Baik;Kantor Edukom;\n"
        ."laptop;Asus;Vivo;SN-101;15/02/2026;Cukup;SMP Harapan;baru\n"
        ."Laptop;Asus;Vivo;sn-100;;Baik;Kantor Edukom;\n"
        ."Proyektor;Epson;X;SN-103;;Baik;Kantor Edukom;\n"
        ."Laptop;Asus;Vivo;SN-104;;Rusak parah;Sekolah Entah;\n"
        ."Laptop;Asus;Vivo;;;Baik;Kantor Edukom;\n"
        ."Laptop;Acer;Aspire;SN-ADA;;Baik;Kantor Edukom;\n";

    $r = $this->postJson('/api/v1/devices/import', ['file' => csvFile($csv)])->assertOk()->json('data');

    expect($r['saved'])->toBe(2)->and($r['rejected'])->toHaveCount(5);
    $byRow = collect($r['rejected'])->keyBy('row');
    expect($byRow[4]['reasons'][0])->toContain('Nomor seri')
        ->and($byRow[5]['reasons'][0])->toContain('Proyektor')
        ->and(implode(' ', $byRow[6]['reasons']))->toContain('Kondisi')->toContain('Lokasi')
        ->and(implode(' ', $byRow[7]['reasons']))->toContain('nomor_seri')
        ->and($byRow[8]['reasons'][0])->toContain('Nomor seri');
    expect(Device::query()->where('serial_number', 'SN-101')->first()->acquired_on->toDateString())->toBe('2026-02-15');

    $this->postJson('/api/v1/devices/import', ['file' => csvFile("merek;tipe\nA;B\n")])->assertUnprocessable()->assertJsonValidationErrors('file');
    $this->postJson('/api/v1/devices/import', [])->assertUnprocessable();
    $this->get('/api/v1/devices/import-template')->assertOk()->assertSee('nomor_seri');
});

it('AC-30.2 nomor seri wajib dan tidak boleh sama dengan perangkat mana pun, termasuk yang nonaktif', function () {
    $d = makeDevice();
    Devices::deactivate($d);

    $this->postJson('/api/v1/devices', devicePayload(['serial_number' => '']))->assertUnprocessable()->assertJsonValidationErrors('serial_number');
    $this->postJson('/api/v1/devices', devicePayload(['serial_number' => 'sn-001']))->assertUnprocessable()->assertJsonValidationErrors('serial_number');

    $other = makeDevice(['serial_number' => 'SN-009']);
    $this->patchJson("/api/v1/devices/{$other->id}", ['serial_number' => 'SN-001'])->assertUnprocessable()->assertJsonValidationErrors('serial_number');
    $this->patchJson("/api/v1/devices/{$other->id}", ['serial_number' => 'SN-009'])->assertOk();
});

it('AC-30.3 lokasi hanya Kantor Edukom atau sekolah mitra aktif', function () {
    $inactive = School::factory()->create(['is_active' => false]);

    $this->postJson('/api/v1/devices', devicePayload(['school_id' => 99999]))->assertUnprocessable()->assertJsonValidationErrors('school_id');
    $this->postJson('/api/v1/devices', devicePayload(['school_id' => $inactive->id]))->assertUnprocessable()->assertJsonValidationErrors('school_id');
    $this->postJson('/api/v1/devices', devicePayload(['school_id' => $this->school->id]))->assertCreated();
});

it('jenis perangkat harus aktif dan berasal dari daftar rujukan (AD-34)', function () {
    $other = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Layar rusak');
    $off = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Tablet');
    DeviceReferences::deactivate($off);

    $this->postJson('/api/v1/devices', devicePayload(['device_type_id' => $other->id]))->assertUnprocessable()->assertJsonValidationErrors('device_type_id');
    $this->postJson('/api/v1/devices', devicePayload(['device_type_id' => $off->id]))->assertUnprocessable()->assertJsonValidationErrors('device_type_id');
});

it('jenis perangkat yang sudah dipakai tidak dapat dihapus, hanya dinonaktifkan (AC-AD-34.2)', function () {
    makeDevice();

    expect($this->type->fresh()->isUsed())->toBeTrue();
    $this->deleteJson("/api/v1/device-references/items/{$this->type->id}")->assertConflict();
    $this->postJson("/api/v1/device-references/items/{$this->type->id}/deactivate")->assertNoContent();
    $this->getJson('/api/v1/devices')->assertJsonPath('data.0.device_type.name', 'Laptop');
});

it('AC-30.5 status dapat diubah; nonaktif tidak menghapus riwayat dan perangkat terdistribusi tidak dapat dinonaktifkan', function () {
    $d = makeDevice();

    foreach (['damaged', 'repair', 'lost', 'available', 'distributed'] as $s) {
        $this->postJson("/api/v1/devices/{$d->id}/status", ['status' => $s])->assertOk()->assertJsonPath('data.status', $s);
    }
    $this->postJson("/api/v1/devices/{$d->id}/status", ['status' => 'distributed'])->assertConflict();
    $this->postJson("/api/v1/devices/{$d->id}/status", ['status' => 'inactive'])->assertUnprocessable();
    $this->postJson("/api/v1/devices/{$d->id}/deactivate")->assertConflict()->assertJsonPath('code', 'DEVICE_DISTRIBUTED');

    $this->postJson("/api/v1/devices/{$d->id}/status", ['status' => 'available', 'note' => 'ditarik'])->assertOk();
    $this->postJson("/api/v1/devices/{$d->id}/deactivate")->assertOk()->assertJsonPath('data.status', 'inactive');
    $this->postJson("/api/v1/devices/{$d->id}/deactivate")->assertConflict();
    $this->patchJson("/api/v1/devices/{$d->id}", ['brand' => 'Lenovo'])->assertConflict();
    $this->postJson("/api/v1/devices/{$d->id}/activate")->assertOk()->assertJsonPath('data.status', 'available');

    expect(Device::query()->find($d->id))->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'device.status_changed')->count())->toBe(6)
        ->and(AuditLog::query()->where('action', 'device.deactivated')->count())->toBe(1);
    $this->deleteJson("/api/v1/devices/{$d->id}")->assertStatus(405);
});

it('mengubah data perangkat tidak mengubah kode aset dan tercatat di riwayat', function () {
    $d = makeDevice();

    $this->patchJson("/api/v1/devices/{$d->id}", ['brand' => 'Lenovo', 'asset_code' => 'EDK-999999'])->assertOk()->assertJsonPath('data.brand', 'Lenovo')->assertJsonPath('data.asset_code', $d->asset_code);
    $log = AuditLog::query()->where('action', 'device.updated')->first();

    expect($log->before)->toBe(['brand' => 'Acer'])->and($log->after)->toBe(['brand' => 'Lenovo']);
});

it('AC-30.6 mencari dan menyaring berdasarkan jenis, status, dan lokasi', function () {
    $tablet = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Tablet');
    makeDevice(['serial_number' => 'AAA-1']);
    $b = makeDevice(['serial_number' => 'BBB-2', 'school_id' => $this->school->id, 'brand' => 'Samsung', 'device_type_id' => $tablet->id]);
    Devices::changeStatus($b, DeviceStatus::Damaged);

    $count = fn (string $q) => count($this->getJson("/api/v1/devices?{$q}")->assertOk()->json('data'));

    expect($count(''))->toBe(2)->and($count('search=bbb'))->toBe(1)->and($count('search=samsung'))->toBe(1)
        ->and($count("device_type_id={$tablet->id}"))->toBe(1)->and($count('status=damaged'))->toBe(1)->and($count('status=available'))->toBe(1)
        ->and($count('location=office'))->toBe(1)->and($count("location={$this->school->id}"))->toBe(1)
        ->and($count('search=zzz'))->toBe(0);
    $this->getJson('/api/v1/devices?status=bogus')->assertUnprocessable();
    $this->getJson('/api/v1/devices?location=abc')->assertUnprocessable();
});

it('AC-30.7 label QR memuat kode aset dan cetak ulang tidak mengubah identitas', function () {
    $a = makeDevice();
    $b = makeDevice(['serial_number' => 'SN-002']);

    $first = $this->getJson("/api/v1/devices/labels?ids[]={$a->id}&ids[]={$b->id}")->assertOk()->json('data');
    $again = $this->getJson("/api/v1/devices/labels?ids[]={$a->id}")->assertOk()->json('data');

    expect($first)->toHaveCount(2)->and($first[0]['asset_code'])->toBe($a->asset_code)
        ->and($first[0]['qr_svg'])->toStartWith('<?xml')->toContain('<svg')
        ->and($again[0]['asset_code'])->toBe($a->asset_code)->and($again[0]['qr_svg'])->toBe($first[0]['qr_svg'])
        ->and($a->fresh()->asset_code)->toBe($a->asset_code);
    expect(AuditLog::query()->where('action', 'device.label_printed')->count())->toBe(2);
    expect(DeviceLabels::svg('EDK-000001'))->not->toBe(DeviceLabels::svg('EDK-000002'));

    $this->getJson('/api/v1/devices/labels')->assertUnprocessable();
    $this->getJson('/api/v1/devices/labels?ids[]=99999')->assertUnprocessable();
});

it('halaman Inventaris: daftar, daftarkan, ubah, status, nonaktifkan, unggah, dan cetak label', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => '']);
    $d = makeDevice();

    $this->get('/admin/inventaris')->assertOk()->assertSee($d->asset_code)->assertSee('SN-001')->assertSee('Kantor Edukom');
    $this->get('/admin/inventaris?status=lost')->assertOk()->assertSee('Tidak ada perangkat yang cocok.');
    $this->post('/admin/inventaris', devicePayload(['serial_number' => 'SN-777']))->assertRedirect('/admin/inventaris');
    $this->post('/admin/inventaris', devicePayload(['serial_number' => 'SN-777']))->assertSessionHasErrors('serial_number');
    $this->patch("/admin/inventaris/{$d->id}", ['brand' => 'HP'])->assertRedirect();
    $this->post("/admin/inventaris/{$d->id}/status", ['status' => 'repair'])->assertRedirect();
    $this->post("/admin/inventaris/{$d->id}/nonaktifkan")->assertRedirect();
    $this->get('/admin/inventaris')->assertOk()->assertSee('Aktifkan');
    $this->post("/admin/inventaris/{$d->id}/aktifkan")->assertRedirect();
    $this->post('/admin/inventaris/impor', ['file' => csvFile("jenis_perangkat;merek;tipe;nomor_seri;lokasi\nLaptop;A;B;SN-555;Kantor Edukom\nLaptop;A;B;SN-555;Kantor Edukom\n")])
        ->assertRedirect('/admin/inventaris')->assertSessionHas('importResult');
    $this->get('/admin/inventaris/templat')->assertOk()->assertSee('nomor_seri');
    $this->get("/admin/inventaris/label?ids={$d->id}")->assertOk()->assertSee($d->asset_code)->assertSee('<svg', false);
    expect($d->fresh()->brand)->toBe('HP')->and($d->fresh()->status)->toBe(DeviceStatus::Available);
});

it('peran selain Admin ditolak di API dan halaman', function (Role $role) {
    $d = makeDevice();
    actingAsRole($role);

    $this->getJson('/api/v1/devices')->assertForbidden();
    $this->postJson('/api/v1/devices', devicePayload(['serial_number' => 'SN-X']))->assertForbidden();
    $this->patchJson("/api/v1/devices/{$d->id}", ['brand' => 'X'])->assertForbidden();
    $this->postJson("/api/v1/devices/{$d->id}/status", ['status' => 'lost'])->assertForbidden();
    $this->postJson("/api/v1/devices/{$d->id}/deactivate")->assertForbidden();
    $this->postJson('/api/v1/devices/import', [])->assertForbidden();
    $this->getJson("/api/v1/devices/labels?ids[]={$d->id}")->assertForbidden();
    $this->get('/admin/inventaris')->assertForbidden();
    $this->get("/admin/inventaris/label?ids={$d->id}")->assertForbidden();
    expect($d->fresh()->status)->toBe(DeviceStatus::Available)->and(Device::query()->count())->toBe(1);
})->with('all_roles_except_admin');

it('tamu menerima 401 pada Inventaris', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/devices')->assertUnauthorized();
    $this->postJson('/api/v1/devices', [])->assertUnauthorized();
    $this->getJson('/api/v1/devices/labels')->assertUnauthorized();
});

it('REV-3 jenis bawaan Laptop, Charger, Mouse, Keyboard Eksternal tersedia dan perangkat dapat didaftarkan', function () {
    $this->seed(DeviceTypeSeeder::class);
    $this->seed(DeviceTypeSeeder::class); // idempoten
    $opts = DeviceReferences::options(DeviceReferenceKind::DeviceType);
    expect($opts->pluck('name')->all())->toBe(['Laptop', 'Charger', 'Mouse', 'Keyboard Eksternal']);
    actingAsRole(Role::Admin);
    foreach (['Charger', 'Mouse', 'Keyboard Eksternal'] as $i => $name) {
        $this->postJson('/api/v1/devices', ['device_type_id' => $opts->firstWhere('name', $name)->id, 'brand' => 'Logi', 'model_name' => 'X', 'serial_number' => "REV3-$i"])->assertCreated();
    }
});

it('REV-3 keempat jenis bawaan punya awalan kode yang sesuai: LAP, CHG, MSE, KBD', function () {
    $this->seed(DeviceTypeSeeder::class);

    $prefixes = DeviceReferences::listing(DeviceReferenceKind::DeviceType, 'active')
        ->pluck('code_prefix', 'name')
        ->all();

    expect($prefixes)
        ->toHaveKeys(['Laptop', 'Charger', 'Mouse', 'Keyboard Eksternal'])
        ->and($prefixes['Laptop'])->toBe('LAP')
        ->and($prefixes['Charger'])->toBe('CHG')
        ->and($prefixes['Mouse'])->toBe('MSE')
        ->and($prefixes['Keyboard Eksternal'])->toBe('KBD');
});

it('REV-3 jenis perangkat tanpa awalan memakai EDK sebagai fallback', function () {
    $noPrefix = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Proyektor');
    actingAsRole(Role::Admin);

    $d = $this->postJson('/api/v1/devices', [
        'device_type_id' => $noPrefix->id,
        'brand' => 'Epson',
        'model_name' => 'X300',
        'serial_number' => 'PROJ-001',
    ])->assertCreated()->json('data');

    expect($d['asset_code'])->toMatch('/^EDK-\d{6}$/');
});

it('REV-3 unggah CSV dengan perangkat yang punya awalan menggunakan format AWALAN-NOMOR', function () {
    $this->seed(DeviceTypeSeeder::class);
    $opts = DeviceReferences::options(DeviceReferenceKind::DeviceType);

    $csv = "jenis_perangkat;merek;tipe;nomor_seri;tanggal_perolehan;kondisi;lokasi;catatan\n"
        ."Laptop;Dell;XPS;LAPCSV-001;2026-02-01;Baik;Kantor Edukom;\n"
        ."Charger;Lenovo;65W;CHGCSV-001;2026-02-02;Baik;Kantor Edukom;\n"
        ."Mouse;Logitech;M100;MSECSV-001;2026-02-03;Baik;Kantor Edukom;\n"
        ."Keyboard Eksternal;Corsair;K95;KBDCSV-001;2026-02-04;Baik;Kantor Edukom;\n";

    actingAsRole(Role::Admin);
    $r = $this->postJson('/api/v1/devices/import', ['file' => csvFile($csv)])->assertOk()->json('data');

    expect($r['saved'])->toBe(4)->and($r['rejected'])->toHaveCount(0);

    $codes = Device::query()->orderBy('id')->pluck('asset_code')->all();
    expect($codes[0])->toMatch('/^LAP-\d{6}$/')
        ->and($codes[1])->toMatch('/^CHG-\d{6}$/')
        ->and($codes[2])->toMatch('/^MSE-\d{6}$/')
        ->and($codes[3])->toMatch('/^KBD-\d{6}$/');
});
