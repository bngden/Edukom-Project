<?php

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\Role;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DeviceReferenceItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

const TKR4_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    Storage::fake();
    $this->w = scheduleWorld();
    $this->school = $this->w['school'];
    $this->admin = User::factory()->role(Role::Admin)->create();
    $this->kurir = User::factory()->role(Role::Kurir)->create();
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $this->damage = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Unit tidak berfungsi');
    $this->minor = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Kabel pengisi hilang');
    DeviceReferenceItem::query()->whereKey($this->minor->id)->update(['is_damage' => false]);
    DeviceReferenceItem::query()->whereKey($this->damage->id)->update(['is_damage' => true]);
});

function tkr4Device(string $status = 'distributed'): Device
{
    $d = Devices::create(['device_type_id' => test()->type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => 'SN-'.uniqid(), 'acquired_on' => '2026-01-01', 'condition' => 'good']);
    $d->forceFill(['status' => DeviceStatus::from($status), 'school_id' => $status === 'distributed' ? test()->school->id : null])->save();

    return $d;
}

function tkr4As(?User $u = null): void
{
    auth()->forgetGuards();
    test()->actingAs($u ?? test()->kurir, 'web');
}

function tkr4Body(Device $d, array $over = []): array
{
    return ['device_id' => $d->id, 'category_id' => test()->damage->id, 'description' => 'Layar tidak menyala', 'photo' => UploadedFile::fake()->create('f.jpg', 40, 'image/jpeg'),
        'client_token' => 'tok-'.uniqid(), 'client_created_at' => '2026-11-25T09:58:00+08:00', ...$over];
}

function tkr4Post(array $body)
{
    return test()->postJson('/api/v1/courier/device-issues', $body);
}

it('AC-KR-04.1: laporan dibuat dari menu dengan data perangkat dan sekolah terisi otomatis', function () {
    $d = tkr4Device();
    tkr4As();

    $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala')->assertOk()->assertSee('Buat laporan baru');
    $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala/baru')->assertOk()->assertSee('Pilih perangkat');
    $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala/baru?kode='.$d->asset_code)->assertOk()->assertSee($d->asset_code)->assertSee($this->school->name)->assertSee('terisi otomatis')->assertSee('Unit tidak berfungsi');
    $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala/baru?kode='.urlencode(url('/p/'.$d->asset_code)))->assertOk()->assertSee($d->asset_code);
    $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala/baru?kode=TIDAK-ADA')->assertOk()->assertSee('tidak ditemukan');
    $this->withHeaders(TKR4_H)->get('/p/'.$d->asset_code)->assertOk()->assertSee('Laporkan kerusakan perangkat ini');

    tkr4Post(tkr4Body($d))->assertCreated()->assertJsonPath('data.school.id', $this->school->id)->assertJsonPath('data.reporter.id', $this->kurir->id)->assertJsonPath('data.reporter.role', 'kurir');
    $r = DeviceIssueReport::query()->first();
    expect($r->school_id)->toBe($this->school->id)->and($r->reported_at->toDateTimeString())->toBe(now()->toDateTimeString())->and($r->client_created_at)->not->toBeNull();
});

it('AC-KR-04.2: kategori, uraian, dan foto wajib diisi', function () {
    $d = tkr4Device();
    tkr4As();

    tkr4Post(['device_id' => $d->id, 'client_token' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['category_id', 'description', 'photo']);
    tkr4Post(tkr4Body($d, ['category_id' => 999999]))->assertStatus(422)->assertJsonValidationErrors(['category_id']);
    tkr4Post(tkr4Body($d, ['photo' => UploadedFile::fake()->create('f.pdf', 10, 'application/pdf')]))->assertStatus(422)->assertJsonValidationErrors(['photo']);
    DeviceReferenceItem::query()->whereKey($this->minor->id)->update(['is_active' => false]);
    tkr4Post(tkr4Body($d, ['category_id' => $this->minor->id]))->assertStatus(422)->assertJsonValidationErrors(['category_id']);

    expect(DeviceIssueReport::query()->count())->toBe(0)->and($d->fresh()->status)->toBe(DeviceStatus::Distributed);
});

it('AC-KR-04.3: kategori kerusakan menandai perangkat Rusak dan menyimpan status semula; kategori lain tidak mengubah status', function () {
    $a = tkr4Device();
    $b = tkr4Device('available');
    tkr4As();

    tkr4Post(tkr4Body($a))->assertCreated();
    tkr4Post(tkr4Body($b, ['category_id' => $this->minor->id]))->assertCreated();

    expect($a->fresh()->status)->toBe(DeviceStatus::Damaged)
        ->and(DeviceIssueReport::query()->where('device_id', $a->id)->value('previous_device_status'))->toBe(DeviceStatus::Distributed)
        ->and($b->fresh()->status)->toBe(DeviceStatus::Available);

    // Perangkat yang sudah Rusak tidak dapat dilaporkan lagi.
    tkr4Post(tkr4Body($a))->assertStatus(409);
});

it('AC-KR-04.4: laporan diteruskan ke Admin dan kirim ulang token yang sama tidak menggandakan laporan', function () {
    $d = tkr4Device();
    tkr4As();

    tkr4Post(tkr4Body($d, ['client_token' => 'sama-1']))->assertCreated();
    tkr4Post(tkr4Body($d, ['client_token' => 'sama-1']))->assertOk();

    expect(DeviceIssueReport::query()->count())->toBe(1)
        ->and($this->admin->notifications()->where('type', 'device_issue.reported')->count())->toBe(1)
        ->and(count(Storage::allFiles('device-issues')))->toBe(1);
});

it('antrean luring: halaman memuat penyimpanan IndexedDB, kompresi foto, dan status Menunggu dikirim', function () {
    $d = tkr4Device();
    tkr4As();

    $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala/baru?kode='.$d->asset_code)->assertOk()->assertSee('indexedDB.open', false)->assertSee("addEventListener('online'", false)->assertSee('capture="environment"', false);
    $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala')->assertOk()->assertSee('Menunggu dikirim');
});

it('kiriman melalui halaman web memakai logika yang sama dan mengembalikan JSON', function () {
    $d = tkr4Device();
    tkr4As();

    $this->post('/kurir/laporan-kendala', tkr4Body($d), ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.status', 'submitted');
    $this->post('/kurir/laporan-kendala', tkr4Body($d), ['Accept' => 'application/json'])->assertStatus(409)->assertJsonPath('code', 'DEVICE_NOT_REPORTABLE');
});

it('Kurir hanya melihat laporan miliknya sendiri', function () {
    $d1 = tkr4Device();
    $d2 = tkr4Device();
    $other = User::factory()->role(Role::Kurir)->create();
    tkr4As();
    tkr4Post(tkr4Body($d1))->assertCreated();
    tkr4As($other);
    tkr4Post(tkr4Body($d2))->assertCreated();

    $this->getJson('/api/v1/courier/device-issues')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.device.id', $d2->id);
    $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala')->assertOk()->assertSee($d2->asset_code)->assertDontSee($d1->asset_code);
});

it('laporan dari penjemputan tertaut ke unit tugas milik Kurir; unit milik orang lain ditolak', function () {
    $d = tkr4Device('available');
    $m = otherMeeting($this->school, $this->w['group'], $this->w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    test()->actingAs($this->admin, 'web');
    $a = DistributionAssignments::create(['kind' => 'delivery', 'school_id' => $this->school->id, 'courier_id' => $this->kurir->id, 'scheduled_at' => '2026-12-06 15:00', 'meeting_ids' => [$m->id], 'device_ids' => [$d->id]]);
    $unit = $a->units()->first();

    tkr4As(User::factory()->role(Role::Kurir)->create());
    tkr4Post(tkr4Body($d, ['assignment_unit_id' => $unit->id]))->assertStatus(422)->assertJsonValidationErrors(['assignment_unit_id']);

    tkr4As();
    tkr4Post(tkr4Body($d, ['assignment_unit_id' => $unit->id, 'category_id' => $this->minor->id]))->assertCreated();
    expect(DeviceIssueReport::query()->first()->distribution_assignment_unit_id)->toBe($unit->id)->and($unit->fresh()->status->value)->toBe('pending');
});

it('matriks akses: peran lain 403, tamu 401', function () {
    $d = tkr4Device();

    foreach ([Role::Owner, Role::Admin, Role::Tentor, Role::Teknisi] as $role) {
        tkr4As(User::factory()->role($role)->create());
        tkr4Post(tkr4Body($d))->assertForbidden();
        $this->getJson('/api/v1/courier/device-issues')->assertForbidden();
        $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala')->assertForbidden();
        $this->withHeaders(TKR4_H)->get('/kurir/laporan-kendala/baru')->assertForbidden();
    }

    auth()->forgetGuards();
    $this->app['auth']->forgetGuards();
    tkr4Post(tkr4Body($d))->assertUnauthorized();
    expect(DeviceIssueReport::query()->count())->toBe(0);
});
