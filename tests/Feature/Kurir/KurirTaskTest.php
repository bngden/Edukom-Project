<?php

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Domain\Tutor\TentorNotificationLinks;
use App\Enums\DeviceReferenceKind;
use App\Enums\DistributionStatus;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Models\AccessDenial;
use App\Models\Device;
use App\Models\DistributionAssignment;
use App\Models\User;

const TKR2_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->w = scheduleWorld();
    $this->school = $this->w['school'];
    $this->m1 = otherMeeting($this->school, $this->w['group'], $this->w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    $this->admin = User::factory()->role(Role::Admin)->create(['phone' => '0811 000 111']);
    $this->kurir = User::factory()->role(Role::Kurir)->create(['name' => 'Budi Kurir']);
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
});

function tkr2Assignment(?User $courier = null, int $units = 2, array $over = []): DistributionAssignment
{
    $devices = collect(range(1, $units))->map(fn ($i) => Devices::create([
        'device_type_id' => test()->type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => 'SN-'.uniqid().$i, 'acquired_on' => '2026-01-01', 'condition' => 'good',
    ]));
    test()->actingAs(test()->admin, 'web');
    $a = DistributionAssignments::create(['kind' => 'delivery', 'school_id' => test()->school->id, 'courier_id' => ($courier ?? test()->kurir)->id,
        'scheduled_at' => '2026-12-06 15:00', 'meeting_ids' => [test()->m1->id], 'device_ids' => $devices->pluck('id')->all(), ...$over]);
    auth()->forgetGuards();

    return $a;
}

function tkr2LoginCourier(?User $u = null): User
{
    $u ??= test()->kurir;
    auth()->forgetGuards();
    test()->actingAs($u, 'web');

    return $u;
}

it('AC-KR-01.1: Kurir hanya melihat tugas miliknya dan diberi tahu saat tugas dibuat', function () {
    $mine = tkr2Assignment();
    $other = User::factory()->role(Role::Kurir)->create(['name' => 'Kurir Lain']);
    $theirs = tkr2Assignment($other);

    expect($this->kurir->notifications()->where('type', 'distribution.assigned')->count())->toBe(1);

    tkr2LoginCourier();
    $this->withHeaders(TKR2_H)->get('/kurir/tugas')->assertOk()->assertSee($mine->number)->assertDontSee($theirs->number);
    $api = $this->getJson('/api/v1/courier/assignments')->assertOk()->json('data');
    expect(collect($api)->pluck('id')->all())->toBe([$mine->id]);
});

it('AC-KR-01.1: tugas Kurir lain ditolak 403 dan tercatat (halaman dan API)', function () {
    $theirs = tkr2Assignment(User::factory()->role(Role::Kurir)->create());
    tkr2LoginCourier();

    $this->withHeaders(TKR2_H)->get('/kurir/tugas/'.$theirs->id)->assertForbidden();
    $this->getJson('/api/v1/courier/assignments/'.$theirs->id)->assertForbidden();
    expect(AccessDenial::query()->where('user_id', $this->kurir->id)->count())->toBe(2);
});

it('AC-KR-01.2: tab menyaring status dan menghitung per status', function () {
    $assigned = tkr2Assignment();
    $running = tkr2Assignment();
    $this->actingAs($this->admin, 'web');
    $running->forceFill(['status' => DistributionStatus::InProgress])->save();
    $cancelled = tkr2Assignment();
    $cancelled->forceFill(['status' => DistributionStatus::Cancelled, 'cancel_reason' => 'Sekolah libur'])->save();
    tkr2LoginCourier();

    $this->withHeaders(TKR2_H)->get('/kurir/tugas?tab=akan-datang')->assertSee($assigned->number)->assertSee('Ditugaskan')->assertDontSee($running->number);
    $this->withHeaders(TKR2_H)->get('/kurir/tugas?tab=berjalan')->assertSee($running->number)->assertSee('Sedang Berjalan');
    $this->withHeaders(TKR2_H)->get('/kurir/tugas?tab=dibatalkan')->assertSee($cancelled->number)->assertSee('Dibatalkan');
    $this->getJson('/api/v1/courier/assignments?status=in_progress')->assertOk()->assertJsonCount(1, 'data');
});

it('AC-KR-01.1: rincian memuat jenis, waktu, sekolah, jumlah dan kode aset unit', function () {
    $a = tkr2Assignment();
    $codes = $a->units->map(fn ($u) => Device::find($u->device_id)->asset_code);
    tkr2LoginCourier();

    $r = $this->withHeaders(TKR2_H)->get('/kurir/tugas/'.$a->id)->assertOk()->assertSee('Pengantaran')->assertSee($this->school->name)->assertSee('06 Desember 2026')->assertSee('15:00')->assertSee('Unit (2)');
    foreach ($codes as $c) {
        $r->assertSee($c);
    }
    $this->getJson('/api/v1/courier/assignments/'.$a->id)->assertOk()->assertJsonCount(2, 'data.units')->assertJsonPath('data.kind', 'delivery');
});

it('AC-KR-01.3: jadwal Pertemuan berubah menampilkan banner dan memberi tahu Kurir', function () {
    $a = tkr2Assignment();
    $this->kurir->notifications()->delete();
    DistributionAssignments::meetingChanged($this->m1, 'Pertemuan dijadwalkan ulang ke 08/12/2026 07:30.');

    $n = $this->kurir->notifications()->where('type', 'distribution.schedule_changed')->first();
    expect($n)->not->toBeNull()->and($n->data['subject_id'])->toBe($a->id);

    tkr2LoginCourier();
    $this->withHeaders(TKR2_H)->get('/kurir/tugas/'.$a->id)->assertSee('Jadwal berubah')->assertSee('dijadwalkan ulang ke 08/12/2026');
    $this->withHeaders(TKR2_H)->get('/kurir/tugas')->assertSee('Jadwal berubah');
    // tautan notifikasi membuka rincian tugas
    expect(TentorNotificationLinks::resolve($this->kurir, $n->type, $n->data))->toBe('/kurir/tugas/'.$a->id);
    $this->withHeaders(TKR2_H)->get('/kurir/notifikasi')->assertOk()->assertSee('Jadwal tugas berubah');

    // Admin menyesuaikan: banner hilang
    $this->actingAs($this->admin, 'web');
    DistributionAssignments::acknowledgeScheduleChange($a);
    tkr2LoginCourier();
    $this->withHeaders(TKR2_H)->get('/kurir/tugas/'.$a->id)->assertDontSee('Jadwal berubah');
});

it('AC-KR-01.4: tidak ada tombol atau endpoint tolak; Kurir diarahkan menghubungi Admin', function () {
    $a = tkr2Assignment();
    tkr2LoginCourier();

    $this->withHeaders(TKR2_H)->get('/kurir/tugas/'.$a->id)->assertSee('Tugas tidak dapat ditolak')->assertSee('0811 000 111')->assertDontSee('Tolak tugas');
    $this->post('/kurir/tugas/'.$a->id.'/reject')->assertNotFound();
    $this->postJson('/api/v1/courier/assignments/'.$a->id.'/reject')->assertNotFound();
});

it('tugas dibatalkan tetap terlihat baca saja beserta alasan', function () {
    $a = tkr2Assignment();
    $this->actingAs($this->admin, 'web');
    DistributionAssignments::cancel($a, 'Sekolah libur');
    tkr2LoginCourier();

    $this->withHeaders(TKR2_H)->get('/kurir/tugas/'.$a->id)->assertOk()->assertSee('Tugas dibatalkan')->assertSee('Sekolah libur');
});

it('Pertemuan Draf tidak tampil pada rincian tugas', function () {
    $a = tkr2Assignment();
    $this->m1->forceFill(['status' => MeetingStatus::Draft])->save();
    tkr2LoginCourier();

    $this->withHeaders(TKR2_H)->get('/kurir/tugas/'.$a->id)->assertOk()->assertSee('Tidak ada pertemuan terkait yang berlaku');
});

it('AC-KR-06.2: riwayat memuat tugas selesai beserta jumlah unit, sekolah, dan waktu', function () {
    $a = tkr2Assignment(units: 2);
    $running = tkr2Assignment();
    $this->actingAs($this->admin, 'web');
    DistributionAssignments::start($a);
    foreach ($a->units as $u) {
        DistributionAssignments::scan($a, $u->device_id);
    }
    DistributionAssignments::complete($a);
    expect($a->fresh()->status)->toBe(DistributionStatus::Completed);
    tkr2LoginCourier();

    $this->withHeaders(TKR2_H)->get('/kurir/riwayat')->assertOk()->assertSee($a->number)->assertSee($this->school->name)->assertSee('2 unit diserahterimakan')->assertDontSee($running->number);
    $this->withHeaders(TKR2_H)->get('/kurir/akun')->assertSee('Riwayat tugas selesai');
});

it('matriks akses: peran selain Kurir ditolak pada halaman dan API tugas', function (Role $role) {
    $a = tkr2Assignment();
    $this->actingAs(User::factory()->role($role)->create(), 'web');

    $this->withHeaders(TKR2_H)->get('/kurir/tugas')->assertForbidden();
    $this->withHeaders(TKR2_H)->get('/kurir/tugas/'.$a->id)->assertForbidden();
    $this->getJson('/api/v1/courier/assignments')->assertForbidden();
})->with(rolesExcept(Role::Kurir));

it('tamu diarahkan masuk', function () {
    $this->get('/kurir/tugas')->assertRedirect('/login');
    $this->getJson('/api/v1/courier/assignments')->assertUnauthorized();
});
