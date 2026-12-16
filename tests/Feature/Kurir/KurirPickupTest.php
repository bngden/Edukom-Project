<?php

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\DistributionStatus;
use App\Enums\DistributionUnitStatus;
use App\Enums\Role;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DistributionAssignment;
use App\Models\HandoverRecord;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

const TKR5_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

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

function tkr5Make(int $units = 2, string $kind = 'pickup', ?User $courier = null): DistributionAssignment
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

function tkr5As(?User $u = null): void
{
    auth()->forgetGuards();
    test()->actingAs($u ?? test()->kurir, 'web');
}

function tkr5Codes(DistributionAssignment $a): array
{
    return $a->units()->with('device')->orderBy('id')->get()->pluck('device.asset_code')->all();
}

function tkr5Body(array $codes, array $over = []): array
{
    return ['photo' => UploadedFile::fake()->create('kondisi.jpg', 40, 'image/jpeg'), 'latitude' => -7.7500000, 'longitude' => 110.3600000, 'accuracy' => 12,
        'client_token' => 'tok-'.uniqid(), 'scans' => array_map(fn ($c) => ['code' => $c, 'method' => 'qr'], $codes), ...$over];
}

function tkr5Post(DistributionAssignment $a, array $body)
{
    return test()->postJson("/api/v1/courier/assignments/{$a->id}/pickups", $body);
}

function tkr5Dev(string $code): Device
{
    return Device::query()->where('asset_code', $code)->firstOrFail();
}

it('AC-KR-03.1: Kurir memindai unit satu per satu hanya pada tugas penjemputan miliknya', function () {
    $a = tkr5Make();
    [$c1] = tkr5Codes($a);
    $other = User::factory()->role(Role::Kurir)->create();
    tkr5As();

    $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$a->id}/penjemputan")->assertOk()->assertSee('0 dari 2')->assertSee($c1)->assertSee('Pindai unit satu per satu')->assertSee('Belum dipindai');
    $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$a->id}")->assertOk()->assertSee('Mulai penjemputan');
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $c1])->assertOk()->assertJsonPath('data.code', $c1);

    tkr5As($other);
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $c1])->assertForbidden();
    $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$a->id}/penjemputan")->assertForbidden();
});

it('AC-KR-03.2: unit di luar daftar atau bukan di sekolah ditolak, dan peringatan unit belum dipindai muncul saat menyelesaikan', function () {
    $a = tkr5Make();
    [$c1, $c2] = tkr5Codes($a);
    $stranger = Devices::create(['device_type_id' => $this->type->id, 'brand' => 'Asus', 'model_name' => 'X', 'serial_number' => 'SN-X', 'acquired_on' => '2026-01-01', 'condition' => 'good']);
    Device::query()->where('asset_code', $c2)->update(['school_id' => null]);
    tkr5As();

    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $stranger->asset_code])->assertStatus(422)->assertJsonPath('code', 'NOT_IN_ASSIGNMENT');
    $this->postJson("/api/v1/courier/assignments/{$a->id}/scans", ['code' => $c2])->assertStatus(422)->assertJsonPath('code', 'NOT_AT_SCHOOL');
    expect($this->admin->notifications()->where('type', 'handover.scan_rejected')->count())->toBe(2);

    $this->postJson("/api/v1/courier/assignments/{$a->id}/finish")->assertStatus(409)->assertJsonPath('code', 'UNITS_PENDING')->assertJsonPath('errors.units', [$c1, $c2]);
    expect($a->fresh()->status)->not->toBe(DistributionStatus::Completed);
});

it('AC-KR-03.3: foto kondisi dari kamera wajib dan lokasi di luar sekolah ditolak', function () {
    $a = tkr5Make(1);
    [$c1] = tkr5Codes($a);
    tkr5As();

    tkr5Post($a, tkr5Body([$c1], ['photo' => null]))->assertStatus(422)->assertJsonValidationErrors('photo');
    tkr5Post($a, tkr5Body([$c1], ['latitude' => -7.8, 'longitude' => 110.5]))->assertStatus(422);
    expect(HandoverRecord::query()->where('result', 'rejected_location')->count())->toBe(1)->and(tkr5Dev($c1)->status)->toBe(DeviceStatus::Distributed);

    tkr5Post($a, tkr5Body([$c1]))->assertOk();
    $r = HandoverRecord::query()->where('result', 'picked_up')->first();
    expect($r->direction)->toBe('pickup')->and($r->photo_path)->not->toBeNull()->and($r->location_ok)->toBeTrue()->and($r->recipient_name)->toBeNull();
    Storage::assertExists($r->photo_path);
});

it('AC-KR-03.4: unit Terdistribusi kembali Tersedia di kantor; unit Rusak/Perbaikan tetap statusnya dan hanya pindah ke kantor', function () {
    $a = tkr5Make(3);
    [$c1, $c2, $c3] = tkr5Codes($a);
    Device::query()->where('asset_code', $c2)->update(['status' => DeviceStatus::Damaged]);
    Device::query()->where('asset_code', $c3)->update(['status' => DeviceStatus::Repair]);
    tkr5As();

    tkr5Post($a, tkr5Body([$c1, $c2, $c3]))->assertOk()->assertJsonPath('data.picked_up', 3);

    $d1 = tkr5Dev($c1);
    $d2 = tkr5Dev($c2);
    $d3 = tkr5Dev($c3);
    expect($d1->status)->toBe(DeviceStatus::Available)->and($d1->school_id)->toBeNull()->and($d1->arrived_at_office_at)->toBeNull()
        ->and($d2->status)->toBe(DeviceStatus::Damaged)->and($d2->school_id)->toBeNull()->and($d2->arrived_at_office_at)->not->toBeNull()
        ->and($d3->status)->toBe(DeviceStatus::Repair)->and($d3->school_id)->toBeNull()->and($d3->arrived_at_office_at)->not->toBeNull();
    $this->withHeaders(TKR5_H)->get('/p/'.$c1)->assertOk()->assertSee('Serah terima dipindai');
});

it('AC-KR-03.5: kendala dilaporkan dari layar penjemputan, unit Rusak tetap dihitung dijemput dan pindah ke kantor', function () {
    $a = tkr5Make(2);
    [$c1, $c2] = tkr5Codes($a);
    $unit = $a->units()->whereHas('device', fn ($q) => $q->where('asset_code', $c1))->first();
    $cat = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Layar pecah');
    $cat->forceFill(['is_damage' => true])->save();
    tkr5As();

    $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$a->id}/penjemputan")->assertOk()->assertSee('Laporkan kendala')->assertSee("unit={$unit->id}", false);
    $this->withHeaders(TKR5_H)->get("/kurir/laporan-kendala/baru?kode={$c1}&unit={$unit->id}")->assertOk()->assertSee("/kurir/tugas/{$a->id}/penjemputan", false);

    $this->postJson('/api/v1/courier/device-issues', ['device_id' => tkr5Dev($c1)->id, 'category_id' => $cat->id, 'description' => 'Layar retak saat dijemput',
        'photo' => UploadedFile::fake()->create('rusak.jpg', 40, 'image/jpeg'), 'client_token' => 'iss-'.uniqid(), 'assignment_unit_id' => $unit->id])->assertSuccessful();
    expect(tkr5Dev($c1)->status)->toBe(DeviceStatus::Damaged)->and(DeviceIssueReport::query()->where('distribution_assignment_unit_id', $unit->id)->exists())->toBeTrue();

    tkr5Post($a, tkr5Body([$c1, $c2]))->assertOk()->assertJsonPath('data.picked_up', 2)->assertJsonPath('data.completed', true);
    expect(tkr5Dev($c1)->status)->toBe(DeviceStatus::Damaged)->and(tkr5Dev($c1)->school_id)->toBeNull()->and(tkr5Dev($c1)->arrived_at_office_at)->not->toBeNull()
        ->and($unit->fresh()->status)->toBe(DistributionUnitStatus::Scanned);
});

it('AC-KR-03.6: unit Tidak Ditemukan wajib beralasan, status perangkat tidak berubah, dan Admin diberi tahu', function () {
    $a = tkr5Make(2);
    [$c1, $c2] = tkr5Codes($a);
    $unit = $a->units()->whereHas('device', fn ($q) => $q->where('asset_code', $c1))->first();
    tkr5As();

    $this->postJson("/api/v1/courier/assignments/{$a->id}/items/{$unit->id}/not-found", [])->assertStatus(422)->assertJsonValidationErrors('reason');
    $this->postJson("/api/v1/courier/assignments/{$a->id}/items/{$unit->id}/not-found", ['reason' => 'Sekolah tidak menemukan unit'])->assertOk()
        ->assertJsonPath('data.not_found', 1)->assertJsonPath('data.pending', 1)->assertJsonPath('data.completed', false);

    expect($unit->fresh()->status)->toBe(DistributionUnitStatus::NotFound)->and($unit->fresh()->check_note)->toBe('Sekolah tidak menemukan unit')
        ->and(tkr5Dev($c1)->status)->toBe(DeviceStatus::Distributed)
        ->and($this->admin->notifications()->where('type', 'distribution.unit_not_found')->count())->toBe(1)
        ->and(HandoverRecord::query()->where('result', 'not_found')->where('direction', 'pickup')->count())->toBe(1);
    $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$a->id}/penjemputan")->assertOk()->assertSee('Alasan: Sekolah tidak menemukan unit');

    // Unit milik tugas lain tidak dapat ditandai lewat tugas ini.
    $b = tkr5Make(1);
    $ub = $b->units()->first();
    tkr5As();
    $this->postJson("/api/v1/courier/assignments/{$a->id}/items/{$ub->id}/not-found", ['reason' => 'Coba silang'])->assertForbidden();
});

it('AC-KR-03.7: tugas Selesai setelah setiap unit dijemput atau ditandai Tidak Ditemukan dan Admin diberi tahu', function () {
    $a = tkr5Make(2);
    [$c1, $c2] = tkr5Codes($a);
    $u2 = $a->units()->whereHas('device', fn ($q) => $q->where('asset_code', $c2))->first();
    tkr5As();

    tkr5Post($a, tkr5Body([$c1]))->assertOk()->assertJsonPath('data.completed', false);
    expect($a->fresh()->status)->toBe(DistributionStatus::InProgress);
    $this->postJson("/api/v1/courier/assignments/{$a->id}/finish")->assertStatus(409)->assertJsonPath('code', 'UNITS_PENDING');

    $this->postJson("/api/v1/courier/assignments/{$a->id}/items/{$u2->id}/not-found", ['reason' => 'Tidak ada di ruang lab'])->assertOk()->assertJsonPath('data.completed', true);
    expect($a->fresh()->status)->toBe(DistributionStatus::Completed)->and($this->admin->notifications()->where('type', 'distribution.completed')->count())->toBe(1);
    tkr5Post($a, tkr5Body([$c1]))->assertStatus(409);
});

it('pengiriman ulang dengan client_token yang sama idempoten dan tugas pengantaran tidak dapat memakai endpoint penjemputan', function () {
    $a = tkr5Make(2);
    [$c1] = tkr5Codes($a);
    tkr5As();

    $body = tkr5Body([$c1]);
    tkr5Post($a, $body)->assertOk();
    tkr5Post($a, [...$body, 'photo' => UploadedFile::fake()->create('lagi.jpg', 40, 'image/jpeg')])->assertOk();
    expect(HandoverRecord::query()->where('result', 'picked_up')->count())->toBe(1);

    $d = tkr5Make(1, 'delivery');
    [$dc] = tkr5Codes($d);
    tkr5As();
    tkr5Post($d, tkr5Body([$dc]))->assertStatus(422);
    $this->postJson("/api/v1/courier/assignments/{$d->id}/finish")->assertStatus(422);
    $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$d->id}/penjemputan")->assertNotFound();
    $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$a->id}/serah-terima")->assertNotFound();
});

it('matriks akses: peran lain dan tamu tidak dapat memakai layar maupun endpoint penjemputan', function () {
    $a = tkr5Make(1);
    [$c1] = tkr5Codes($a);
    $unit = $a->units()->first();

    $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$a->id}/penjemputan")->assertRedirect('/login');
    $this->postJson("/api/v1/courier/assignments/{$a->id}/pickups", tkr5Body([$c1]))->assertUnauthorized();
    $this->postJson("/api/v1/courier/assignments/{$a->id}/finish")->assertUnauthorized();

    foreach ([Role::Admin, Role::Owner, Role::Tentor, Role::Teknisi] as $role) {
        tkr5As(User::factory()->role($role)->create());
        $this->withHeaders(TKR5_H)->get("/kurir/tugas/{$a->id}/penjemputan")->assertForbidden();
        $this->postJson("/api/v1/courier/assignments/{$a->id}/pickups", tkr5Body([$c1]))->assertForbidden();
        $this->postJson("/api/v1/courier/assignments/{$a->id}/items/{$unit->id}/not-found", ['reason' => 'Coba'])->assertForbidden();
        $this->postJson("/api/v1/courier/assignments/{$a->id}/finish")->assertForbidden();
    }
    expect(tkr5Dev($c1)->status)->toBe(DeviceStatus::Distributed);
});
