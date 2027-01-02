<?php

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\DistributionStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DistributionAssignment;
use App\Models\HandoverRecord;
use App\Models\User;
use Database\Seeders\DeviceTypeSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

const TKR3_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    Storage::fake();
    $this->w = scheduleWorld();
    $this->school = $this->w['school'];
    $this->school->forceFill(['latitude' => -7.7500000, 'longitude' => 110.3600000, 'geofence_radius_m' => 150])->save();
    $this->m1 = otherMeeting($this->school, $this->w['group'], $this->w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    $this->admin = User::factory()->role(Role::Admin)->create();
    $this->kurir = User::factory()->role(Role::Kurir)->create();
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
});

function tkr3Make(?User $courier = null, int $units = 2, string $kind = 'delivery'): DistributionAssignment
{
    $devices = collect(range(1, $units))->map(fn ($i) => Devices::create([
        'device_type_id' => test()->type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => 'SN-'.uniqid().$i, 'acquired_on' => '2026-01-01', 'condition' => 'good',
        'school_id' => $kind === 'pickup' ? test()->school->id : null,
    ]));
    if ($kind === 'pickup') {
        $devices->each(fn ($d) => $d->forceFill(['status' => DeviceStatus::Distributed])->save());
    }
    test()->actingAs(test()->admin, 'web');
    $a = DistributionAssignments::create(['kind' => $kind, 'school_id' => test()->school->id, 'courier_id' => ($courier ?? test()->kurir)->id,
        'scheduled_at' => '2026-12-06 15:00', 'meeting_ids' => [test()->m1->id], 'device_ids' => $devices->pluck('id')->all()]);
    auth()->forgetGuards();

    return $a;
}

function tkr3As(?User $u = null): void
{
    auth()->forgetGuards();
    test()->actingAs($u ?? test()->kurir, 'web');
}

function tkr3Codes(DistributionAssignment $a): array
{
    return $a->units()->with('device')->orderBy('id')->get()->pluck('device.asset_code')->all();
}

function tkr3Body(array $codes, array $over = []): array
{
    return ['photo' => UploadedFile::fake()->create('bukti.jpg', 40, 'image/jpeg'), 'latitude' => -7.7500000, 'longitude' => 110.3600000, 'accuracy' => 12,
        'client_token' => 'tok-'.uniqid(), 'scans' => array_map(fn ($c) => ['code' => $c, 'method' => 'qr'], $codes), ...$over];
}

function tkr3Post(DistributionAssignment $a, array $body)
{
    return test()->postJson("/api/v1/courier/assignments/{$a->id}/deliveries", $body);
}

it('AC-KR-02.1: Kurir memindai unit pada tugas pengantaran miliknya dan layar menampilkan daftar unit', function () {
    $a = tkr3Make();
    tkr3As();
    [$c1] = tkr3Codes($a);

    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => url('/p/'.$c1), 'method' => 'qr'])->assertOk()->assertJsonPath('data.code', $c1);
    $this->withHeaders(TKR3_H)->get("/kurir/tugas/{$a->id}/serah-terima")->assertOk()->assertSee('0 dari 2')->assertSee($c1)->assertSee('Pindai unit satu per satu');
    $this->withHeaders(TKR3_H)->get("/kurir/tugas/{$a->id}")->assertOk()->assertSee('Mulai serah terima');

    tkr3As(User::factory()->role(Role::Kurir)->create());
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $c1])->assertForbidden();
});

it('AC-KR-02.2: unit di luar daftar, sudah diserahkan, atau tidak tersedia ditolak dengan alasan dan Admin diberi tahu', function () {
    $a = tkr3Make();
    $stranger = Devices::create(['device_type_id' => $this->type->id, 'brand' => 'Asus', 'model_name' => 'X', 'serial_number' => 'SN-X', 'acquired_on' => '2026-01-01', 'condition' => 'good']);
    [$c1, $c2] = tkr3Codes($a);
    tkr3As();

    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $stranger->asset_code])->assertStatus(422)->assertJsonPath('code', 'NOT_IN_ASSIGNMENT');
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => 'TIDAK-ADA'])->assertStatus(422)->assertJsonPath('code', 'NOT_IN_ASSIGNMENT');

    Device::query()->where('asset_code', $c2)->update(['status' => DeviceStatus::Repair]);
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $c2])->assertStatus(422)->assertJsonPath('code', 'DEVICE_NOT_AVAILABLE');

    tkr3Post($a, tkr3Body([$c1]))->assertOk();
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $c1])->assertStatus(422)->assertJsonPath('code', 'ALREADY_SCANNED');

    expect(HandoverRecord::query()->where('result', 'rejected_scan')->count())->toBe(4)
        ->and($this->admin->notifications()->where('type', 'handover.scan_rejected')->count())->toBe(4)
        ->and(Device::query()->where('asset_code', $stranger->asset_code)->value('status'))->toBe(DeviceStatus::Available);
});

it('AC-KR-02.3: foto di luar area sekolah atau ketelitian buruk ditolak dan status unit tidak berubah', function () {
    $a = tkr3Make(units: 1);
    [$c1] = tkr3Codes($a);
    tkr3As();

    tkr3Post($a, tkr3Body([$c1], ['latitude' => -7.7600000]))->assertStatus(422)->assertJsonPath('code', 'OUTSIDE_GEOFENCE');
    tkr3Post($a, tkr3Body([$c1], ['accuracy' => 80]))->assertStatus(422)->assertJsonPath('code', 'LOCATION_ACCURACY');
    tkr3Post($a, tkr3Body([$c1], ['photo' => null]))->assertStatus(422)->assertJsonValidationErrors('photo');

    expect(Device::query()->where('asset_code', $c1)->value('status'))->toBe(DeviceStatus::Available)
        ->and(HandoverRecord::query()->where('result', 'rejected_location')->count())->toBe(2)
        ->and($a->fresh()->status)->toBe(DistributionStatus::Assigned);
});

it('AC-KR-02.4: unit dengan foto sah menjadi Terdistribusi di sekolah tujuan beserta bukti serah terima', function () {
    $a = tkr3Make();
    [$c1] = tkr3Codes($a);
    tkr3As();

    tkr3Post($a, tkr3Body([$c1]))->assertOk()->assertJsonPath('data.delivered', 1)->assertJsonPath('data.completed', false);

    $d = Device::query()->where('asset_code', $c1)->first();
    $r = HandoverRecord::query()->where('device_id', $d->id)->where('result', 'delivered')->first();
    expect($d->status)->toBe(DeviceStatus::Distributed)->and($d->school_id)->toBe($this->school->id)
        ->and($r->recipient_name)->toBeNull()->and($r->recipient_role)->toBeNull()->and($r->location_ok)->toBeTrue()->and($r->distance_m)->toBe(0)->and($r->photo_path)->not->toBeNull()
        ->and($r->client_info)->toHaveKey('user_agent')->and($a->fresh()->status)->toBe(DistributionStatus::InProgress);
    Storage::assertExists($r->photo_path);

    // Riwayat perangkat memuat serah terima ini (isi QR → riwayat transaksi).
    $this->withHeaders(TKR3_H)->get('/p/'.$c1)->assertOk()->assertSee('Serah terima dipindai');
});

it('serah terima berhasil tanpa penerima; isian penerima yang masih terkirim diabaikan dan tidak tercatat', function () {
    $a = tkr3Make(units: 1);
    [$c1] = tkr3Codes($a);
    tkr3As();

    tkr3Post($a, tkr3Body([$c1], ['recipient_name' => 'Bu Sari', 'recipient_role' => 'Guru TIK']))->assertOk()->assertJsonPath('data.completed', true);

    $r = HandoverRecord::query()->where('result', 'delivered')->first();
    $unit = $a->units()->first();
    expect($r->recipient_name)->toBeNull()->and($r->recipient_role)->toBeNull()->and($unit->check_note)->toBeNull();
    $audit = AuditLog::query()->where('action', 'handover.unit_delivered')->first();
    expect(json_encode($audit?->getAttributes()))->not->toContain('Penerima')->not->toContain('Sari');
});

it('AC-KR-02.5: tugas Selesai setelah seluruh unit diserahkan dan Admin diberi tahu', function () {
    $a = tkr3Make();
    $codes = tkr3Codes($a);
    tkr3As();

    tkr3Post($a, tkr3Body([$codes[0]]))->assertOk();
    expect($a->fresh()->status)->toBe(DistributionStatus::InProgress);
    tkr3Post($a, tkr3Body([$codes[1]]))->assertOk()->assertJsonPath('data.completed', true);

    expect($a->fresh()->status)->toBe(DistributionStatus::Completed)
        ->and($this->admin->notifications()->where('type', 'distribution.completed')->count())->toBe(1)
        ->and(HandoverRecord::query()->where('result', 'delivered')->count())->toBe(2);
    tkr3Post($a, tkr3Body([$codes[0]]))->assertStatus(409);
});

it('AC-KR-02.6: kode ketikan manual ditandai sebagai pemindaian manual', function () {
    $a = tkr3Make(units: 1);
    [$c1] = tkr3Codes($a);
    tkr3As();

    tkr3Post($a, tkr3Body([$c1], ['scans' => [['code' => strtolower($c1), 'method' => 'manual']]]))->assertOk();
    expect(HandoverRecord::query()->where('result', 'delivered')->value('scan_method'))->toBe('manual');
});

it('AC-KR-02.7: layar memuat panduan izin kamera dan lokasi, lokasi dibaca hanya saat mengirim', function () {
    $a = tkr3Make();
    tkr3As();

    $this->withHeaders(TKR3_H)->get("/kurir/tugas/{$a->id}/serah-terima")->assertOk()->assertSee('Izinkan lokasi dan kamera')->assertSee('Chrome Android')->assertSee('Safari iPhone')
        ->assertSee('enableHighAccuracy: true', false)->assertSee('capture="environment"', false)
        ->assertSee('2. Foto hasil pemasangan')->assertDontSee('Nama penerima')->assertDontSee('Jabatan penerima')->assertDontSee('data-recipient', false);
});

it('kirim ulang dengan client_token sama tidak menggandakan catatan', function () {
    $a = tkr3Make();
    [$c1] = tkr3Codes($a);
    tkr3As();
    $body = tkr3Body([$c1], ['client_token' => 'sama-123']);

    tkr3Post($a, $body)->assertOk();
    tkr3Post($a, tkr3Body([$c1], ['client_token' => 'sama-123']))->assertOk();

    expect(HandoverRecord::query()->where('result', 'delivered')->count())->toBe(1);
});

it('waktu pencatatan memakai jam server walau klien mengirim waktu lain', function () {
    $a = tkr3Make(units: 1);
    [$c1] = tkr3Codes($a);
    tkr3As();

    tkr3Post($a, tkr3Body([$c1], ['scanned_at' => '2020-01-01 00:00:00']))->assertOk();
    expect(HandoverRecord::query()->where('result', 'delivered')->first()->scanned_at->toDateTimeString())->toBe(now()->toDateTimeString());
});

it('matriks akses: peran lain 403, tamu 401, tugas penjemputan ditolak', function () {
    $a = tkr3Make();
    [$c1] = tkr3Codes($a);

    foreach ([Role::Owner, Role::Admin, Role::Tentor, Role::Teknisi] as $role) {
        tkr3As(User::factory()->role($role)->create());
        $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $c1])->assertForbidden();
        $this->postJson("/api/v1/courier/assignments/{$a->id}/deliveries", tkr3Body([$c1]))->assertForbidden();
        $this->withHeaders(TKR3_H)->get("/kurir/tugas/{$a->id}/serah-terima")->assertForbidden();
    }

    auth()->forgetGuards();
    $this->app['auth']->forgetGuards();
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $c1])->assertUnauthorized();

    $pickup = tkr3Make(kind: 'pickup');
    tkr3As();
    $this->withHeaders(TKR3_H)->get("/kurir/tugas/{$pickup->id}/serah-terima")->assertNotFound();
    // Pemindaian dipakai bersama; pengiriman bukti pengantaran tetap menolak tugas penjemputan (penjemputan: KurirPickupTest).
    tkr3Post($pickup, tkr3Body([tkr3Codes($pickup)[0]]))->assertStatus(422);
});

it('Kurir lain tidak dapat mengirim serah terima tugas orang lain', function () {
    $a = tkr3Make();
    [$c1] = tkr3Codes($a);
    tkr3As(User::factory()->role(Role::Kurir)->create());

    tkr3Post($a, tkr3Body([$c1]))->assertForbidden();
    $this->withHeaders(TKR3_H)->get("/kurir/tugas/{$a->id}/serah-terima")->assertForbidden();
});

it('REV-9: tombol Periksa memberi pesan hasil — cocok, tidak ditemukan, dan unit salah — lewat rute web', function () {
    $this->withoutVite();
    $a = tkr3Make();
    $stranger = Devices::create(['device_type_id' => $this->type->id, 'brand' => 'Asus', 'model_name' => 'X', 'serial_number' => 'SN-R9', 'acquired_on' => '2026-01-01', 'condition' => 'good']);
    [$c1] = tkr3Codes($a);
    tkr3As();
    $url = "/kurir/tugas/{$a->id}/serah-terima/pindai";

    $this->postJson($url, ['code' => $c1, 'method' => 'manual'])->assertOk()->assertJsonPath('data.code', $c1);
    $this->postJson($url, ['code' => 'TIDAK-ADA', 'method' => 'manual'])->assertStatus(422)->assertJsonPath('code', 'NOT_IN_ASSIGNMENT')->assertJsonPath('message', 'Unit ini tidak ada dalam daftar tugas. Jangan diserahkan.');
    $this->postJson($url, ['code' => $stranger->asset_code, 'method' => 'manual'])->assertStatus(422)->assertJsonPath('code', 'NOT_IN_ASSIGNMENT');

    $this->withHeaders(TKR3_H)->get("/kurir/tugas/{$a->id}/serah-terima")->assertOk()->assertSee('data-msg', false)->assertSee('Memeriksa…')->assertSee('tidak dapat diserahkan', false);
});

it('REV-3 kode aset LAP dan KBD ditemukan dan diserahkan saat Kurir pindai pada tugas pengantaran', function () {
    $this->seed(DeviceTypeSeeder::class);

    // Buat perangkat LAP dan KBD
    $lapType = DeviceReferences::listing(DeviceReferenceKind::DeviceType)->firstWhere('name', 'Laptop');
    $kbdType = DeviceReferences::listing(DeviceReferenceKind::DeviceType)->firstWhere('name', 'Keyboard Eksternal');

    $lap = Devices::create([
        'device_type_id' => $lapType->id,
        'brand' => 'Dell',
        'model_name' => 'XPS',
        'serial_number' => 'LAP-TKR3-001',
        'acquired_on' => '2026-01-01',
        'condition' => 'good',
    ]);

    $kbd = Devices::create([
        'device_type_id' => $kbdType->id,
        'brand' => 'Corsair',
        'model_name' => 'K95',
        'serial_number' => 'KBD-TKR3-001',
        'acquired_on' => '2026-01-01',
        'condition' => 'good',
    ]);

    // Buat tugas pengantaran dengan LAP dan KBD
    $this->actingAs($this->admin, 'web');
    $a = DistributionAssignments::create([
        'kind' => 'delivery',
        'school_id' => $this->school->id,
        'courier_id' => $this->kurir->id,
        'scheduled_at' => '2026-12-06 15:00',
        'meeting_ids' => [$this->m1->id],
        'device_ids' => [$lap->id, $kbd->id],
    ]);
    auth()->forgetGuards();

    tkr3As();

    // Pindai LAP
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $lap->asset_code])
        ->assertOk()
        ->assertJsonPath('data.code', $lap->asset_code);

    // Pindai KBD
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $kbd->asset_code])
        ->assertOk()
        ->assertJsonPath('data.code', $kbd->asset_code);

    // Serahkan LAP
    tkr3Post($a, tkr3Body([$lap->asset_code]))->assertOk()->assertJsonPath('data.delivered', 1);

    // Serahkan KBD (lengkap)
    tkr3Post($a, tkr3Body([$kbd->asset_code]))->assertOk()->assertJsonPath('data.completed', true);

    expect($a->fresh()->status)->toBe(DistributionStatus::Completed)
        ->and($lap->fresh()->status)->toBe(DeviceStatus::Distributed)
        ->and($kbd->fresh()->status)->toBe(DeviceStatus::Distributed);
});
