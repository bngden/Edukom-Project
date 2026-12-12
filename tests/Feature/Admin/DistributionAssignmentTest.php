<?php

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\Devices;
use App\Domain\Readiness\DeviceCounts;
use App\Domain\Reference\DeviceReferences;
use App\Domain\Scheduling\ScheduleBoard;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceSource;
use App\Enums\DeviceStatus;
use App\Enums\DistributionStatus;
use App\Enums\DistributionUnitStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DistributionAssignment;
use App\Models\Meeting;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    $this->admin = actingAsRole(Role::Admin);
    $this->courier = User::factory()->role(Role::Kurir)->create(['name' => 'Budi Kurir']);
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $this->w = scheduleWorld();
    $this->school = $this->w['school'];
    $this->m1 = otherMeeting($this->school, $this->w['group'], $this->w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    $this->m2 = otherMeeting($this->school, $this->w['group'], $this->w['tutor2'], '2026-12-07', '08:00:00', '10:00:00');
});

function dev(string $sn): Device
{
    return Devices::create(['device_type_id' => test()->type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => $sn, 'acquired_on' => '2026-01-01', 'condition' => 'good']);
}

function assignPayload(array $devices, array $over = []): array
{
    return ['kind' => 'delivery', 'school_id' => test()->school->id, 'courier_id' => test()->courier->id, 'scheduled_at' => '2026-12-06 15:00',
        'meeting_ids' => [test()->m1->id], 'device_ids' => collect($devices)->pluck('id')->all(), ...$over];
}

function assignment(array $devices = [], array $over = []): DistributionAssignment
{
    $devices = $devices ?: [dev('A-'.uniqid())];

    return DistributionAssignments::create(assignPayload($devices, $over));
}

it('AC-31.1/31.4 membuat penugasan: Ditugaskan, bernomor, rentang waktu dari Pertemuan, Kurir diberi tahu', function () {
    Notification::fake();
    $d = dev('S1');

    $r = $this->postJson('/api/v1/distribution-assignments', assignPayload([$d], ['meeting_ids' => [$this->m1->id, $this->m2->id]]))->assertCreated()->json('data');

    expect($r['status'])->toBe('assigned')->and($r['number'])->toBe(sprintf('DST-%06d', $r['id']))->and($r['courier']['name'])->toBe('Budi Kurir')
        ->and($r['meetings'])->toHaveCount(2)->and($r['units'][0]['asset_code'])->toBe($d->asset_code)
        ->and(substr($r['window_starts_at'], 0, 16))->toBe('2026-12-07T07:30')->and(substr($r['window_ends_at'], 0, 16))->toBe('2026-12-07T10:00');
    Notification::assertSentTo($this->courier, EdukomNotification::class);
    expect(AuditLog::query()->where('action', 'distribution.created')->count())->toBe(1);
});

it('AC-31.2 hanya unit Tersedia yang tidak bertumpang tindih waktu yang dapat dipilih', function () {
    $free = dev('F');
    $busy = dev('B');
    $damaged = dev('D');
    Devices::changeStatus($damaged, DeviceStatus::Damaged);
    assignment([$busy]);

    $ids = fn (array $meetings) => collect($this->getJson('/api/v1/distribution-assignments/eligible-devices?kind=delivery&school_id='.$this->school->id.'&'.http_build_query(['meeting_ids' => $meetings]))->assertOk()->json('data'))->pluck('id')->all();
    expect($ids([$this->m1->id]))->toBe([$free->id]);

    // Pertemuan di hari lain tidak bertumpang tindih, jadi unit yang sama boleh dialokasikan lagi.
    $later = otherMeeting($this->school, $this->w['group'], $this->w['tutor'], '2026-12-14', '07:30:00', '09:00:00');
    expect($ids([$later->id]))->toContain($busy->id)->and($ids([$later->id]))->not->toContain($damaged->id);

    $this->postJson('/api/v1/distribution-assignments', assignPayload([$busy]))->assertUnprocessable()->assertJsonValidationErrors('device_ids');
    $this->postJson('/api/v1/distribution-assignments', assignPayload([$damaged]))->assertUnprocessable()->assertJsonValidationErrors('device_ids');
});

it('AC-31.2 jumlah unit harus memenuhi kebutuhan laptop Pertemuan', function () {
    $w = $this->w;
    $w['school']->cooperations()->update(['device_source' => DeviceSource::EdukomLaptop->value]);
    $need = max(array_values(ScheduleBoard::meetingNeeds(collect([$this->m1]))));
    expect($need)->toBeGreaterThan(1);

    $this->postJson('/api/v1/distribution-assignments', assignPayload([dev('N1')]))->assertUnprocessable()->assertJsonValidationErrors('device_ids');
    $units = collect(range(1, $need))->map(fn ($i) => dev("NN$i"))->all();
    $this->postJson('/api/v1/distribution-assignments', assignPayload($units))->assertCreated();
});

it('AC-31.3 penjemputan hanya untuk unit Terdistribusi di sekolah tujuan', function () {
    $d = dev('P1');
    $other = dev('P2');
    $a = assignment([$d]);
    DistributionAssignments::start($a);
    DistributionAssignments::scan($a, $d->id);
    expect($d->fresh()->status)->toBe(DeviceStatus::Distributed)->and($d->fresh()->school_id)->toBe($this->school->id);

    $pick = fn (Device $x) => assignPayload([$x], ['kind' => 'pickup', 'scheduled_at' => '2026-12-20 10:00']);
    $this->postJson('/api/v1/distribution-assignments', $pick($other))->assertUnprocessable();
    $r = $this->postJson('/api/v1/distribution-assignments', $pick($d))->assertCreated()->json('data');
    $this->postJson('/api/v1/distribution-assignments', $pick($d))->assertUnprocessable();

    $row = DistributionAssignment::query()->find($r['id']);
    DistributionAssignments::start($row);
    DistributionAssignments::scan($row, $d->id);
    expect($d->fresh()->status)->toBe(DeviceStatus::Available)->and($d->fresh()->school_id)->toBeNull();
});

it('AC-31.4 hanya pengguna Kurir aktif yang dapat ditunjuk dan Kurir dapat diganti', function () {
    $off = User::factory()->role(Role::Kurir)->create(['is_active' => false]);
    $tentor = User::factory()->role(Role::Tentor)->create();
    foreach ([$off, $tentor] as $u) {
        $this->postJson('/api/v1/distribution-assignments', assignPayload([dev('K'.$u->id)], ['courier_id' => $u->id]))->assertUnprocessable()->assertJsonValidationErrors('courier_id');
    }
    $a = assignment();
    $new = User::factory()->role(Role::Kurir)->create(['name' => 'Cici Kurir']);

    $this->postJson("/api/v1/distribution-assignments/{$a->id}/courier", ['courier_id' => $a->courier_id])->assertUnprocessable();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/courier", ['courier_id' => $new->id, 'reason' => 'Sakit'])->assertOk()->assertJsonPath('data.courier.name', 'Cici Kurir');
    expect(AuditLog::query()->where('action', 'distribution.courier_changed')->first()->reason)->toBe('Sakit');

    DistributionAssignments::start($a);
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/courier", ['courier_id' => $this->courier->id])->assertOk();
});

it('AC-31.5 daftar menyaring status, jenis, sekolah, Kurir, dan tanggal', function () {
    $a = assignment();
    $b = assignment([dev('L')], ['scheduled_at' => '2026-12-20 09:00', 'kind' => 'spare_delivery']);
    DistributionAssignments::cancel($b, 'Batal');
    $n = fn (string $q) => count($this->getJson("/api/v1/distribution-assignments?$q")->assertOk()->json('data'));

    expect($n(''))->toBe(2)->and($n('status=cancelled'))->toBe(1)->and($n('kind=delivery'))->toBe(1)->and($n('school_id='.$this->school->id))->toBe(2)
        ->and($n('courier_id='.$this->courier->id))->toBe(2)->and($n('from=2026-12-10'))->toBe(1)->and($n('to=2026-12-10'))->toBe(1);
    $this->getJson('/api/v1/distribution-assignments?status=x')->assertUnprocessable();
});

it('AC-31.6 mengubah dan membatalkan hanya saat Ditugaskan; setelah berjalan unit pending dapat dikeluarkan atau ditambah', function () {
    $d1 = dev('U1');
    $d2 = dev('U2');
    $a = assignment([$d1]);

    $this->patchJson("/api/v1/distribution-assignments/{$a->id}", ['device_ids' => [$d2->id], 'note' => 'Ganti unit'])->assertOk()->assertJsonPath('data.units.0.device_id', $d2->id);
    expect(AuditLog::query()->where('action', 'distribution.updated')->count())->toBe(1);
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/cancel", [])->assertUnprocessable();

    DistributionAssignments::start($a);
    $this->patchJson("/api/v1/distribution-assignments/{$a->id}", ['note' => 'x'])->assertConflict()->assertJsonPath('code', 'ASSIGNMENT_NOT_EDITABLE');
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/cancel", ['reason' => 'x'])->assertConflict();

    $unitId = $a->units()->first()->id;
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/units", ['device_id' => $d1->id])->assertOk();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/units/{$unitId}/remove")->assertOk();
    expect($a->units()->find($unitId)->status)->toBe(DistributionUnitStatus::Removed);

    $scanned = $a->units()->where('device_id', $d1->id)->first();
    DistributionAssignments::scan($a, $d1->id);
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/units/{$scanned->id}/remove")->assertConflict()->assertJsonPath('code', 'UNIT_NOT_PENDING');

    $c = assignment([dev('C1')]);
    $this->postJson("/api/v1/distribution-assignments/{$c->id}/cancel", ['reason' => 'Sekolah libur'])->assertOk()->assertJsonPath('data.status', 'cancelled');
    $this->patchJson("/api/v1/distribution-assignments/{$c->id}", ['note' => 'x'])->assertConflict();
    expect(AuditLog::query()->where('action', 'distribution.cancelled')->first()->reason)->toBe('Sekolah libur');
});

it('AC-31.7 jumlah alokasi dan terdistribusi per Pertemuan tersedia untuk Kesiapan Operasional', function () {
    $d1 = dev('R1');
    $d2 = dev('R2');
    $counts = fn () => app(DeviceCounts::class)->forMeetings(collect([Meeting::query()->find($this->m1->id)]))[$this->m1->id];
    expect($counts())->toBeNull();

    $a = assignment([$d1, $d2]);
    expect($counts())->toBe(['allocated' => 2, 'distributed' => 0]);
    DistributionAssignments::start($a);
    DistributionAssignments::scan($a, $d1->id);
    expect($counts())->toBe(['allocated' => 2, 'distributed' => 1]);
});

it('AC-31.8 perubahan jadwal Pertemuan menghitung ulang rentang waktu dan memberi tahu Admin', function () {
    Notification::fake();
    $a = assignment();
    $this->m1->forceFill(['starts_at' => '09:00:00', 'ends_at' => '11:00:00'])->save();

    DistributionAssignments::meetingChanged($this->m1->fresh(), 'Pertemuan dijadwalkan ulang.');
    $row = $a->fresh();
    expect($row->schedule_changed_at)->not->toBeNull()->and($row->window_starts_at->format('H:i'))->toBe('09:00');
    Notification::assertSentTo($this->admin, EdukomNotification::class);

    $this->getJson("/api/v1/distribution-assignments/{$a->id}")->assertJsonPath('data.schedule_changed', true);
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/schedule-acknowledged")->assertOk()->assertJsonPath('data.schedule_changed', false);
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/schedule-acknowledged")->assertConflict();
});

it('AD-32 memantau unit, menolak, menyatakan hilang setelah dikonfirmasi, dan menyelesaikan', function () {
    Notification::fake();
    $ok = dev('M1');
    $gone = dev('M2');
    $bad = dev('M3');
    $a = assignment([$ok, $gone, $bad]);
    DistributionAssignments::start($a);

    DistributionAssignments::scan($a, $ok->id, 'foto.jpg', true, 'Baik');
    DistributionAssignments::reportNotFound($a, $gone->id, 'Tidak ada di rak');
    DistributionAssignments::rejectScan($a, $bad->id, 'Layar retak');
    expect($gone->fresh()->status)->toBe(DeviceStatus::Available);
    Notification::assertSentTo($this->admin, EdukomNotification::class);

    $show = $this->getJson("/api/v1/distribution-assignments/{$a->id}")->assertOk()->json('data');
    expect(collect($show['units'])->pluck('status')->all())->toBe(['scanned', 'not_found', 'rejected'])->and($show['units'][0]['has_photo'])->toBeTrue();

    $unit = $a->units()->where('device_id', $gone->id)->first();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/units/{$unit->id}/lost", [])->assertUnprocessable();
    $okUnit = $a->units()->where('device_id', $ok->id)->first();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/units/{$okUnit->id}/lost", ['reason' => 'x'])->assertConflict();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/units/{$unit->id}/lost", ['reason' => 'Tidak ditemukan setelah dicari'])->assertOk();
    expect($gone->fresh()->status)->toBe(DeviceStatus::Lost);
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/units/{$unit->id}/lost", ['reason' => 'x'])->assertConflict();

    DistributionAssignments::complete($a);
    expect($a->fresh()->status)->toBe(DistributionStatus::Completed);
});

it('selesai ditolak selama masih ada unit belum dipindai', function () {
    $a = assignment();
    DistributionAssignments::start($a);

    expect(fn () => DistributionAssignments::complete($a))->toThrow(ApiException::class);
});

it('halaman Distribusi: daftar, buat, pantau, ganti Kurir, batalkan', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => '']);
    $d = dev('W1');
    $this->get('/admin/distribusi')->assertOk()->assertSee('Belum ada penugasan distribusi.');
    $this->get('/admin/distribusi/buat?kind=delivery&school_id='.$this->school->id.'&meeting_ids[]='.$this->m1->id)->assertOk()->assertSee($d->asset_code);

    $this->post('/admin/distribusi', assignPayload([$d]))->assertRedirect();
    $a = DistributionAssignment::query()->sole();
    $this->get('/admin/distribusi')->assertOk()->assertSee($a->number)->assertSee('Ditugaskan');
    $this->get("/admin/distribusi/{$a->id}")->assertOk()->assertSee($d->asset_code);
    $this->post('/admin/distribusi', [])->assertSessionHasErrors('kind');

    $new = User::factory()->role(Role::Kurir)->create();
    $this->post("/admin/distribusi/{$a->id}/kurir", ['courier_id' => $new->id])->assertRedirect();
    $this->post("/admin/distribusi/{$a->id}/batalkan", ['reason' => 'Batal'])->assertRedirect();
    expect($a->fresh()->status)->toBe(DistributionStatus::Cancelled);
});

it('peran selain Admin ditolak di API dan halaman', function (Role $role) {
    $a = assignment();
    actingAsRole($role);

    $this->getJson('/api/v1/distribution-assignments')->assertForbidden();
    $this->getJson('/api/v1/distribution-assignments/eligible-devices?kind=pickup&school_id='.$this->school->id)->assertForbidden();
    $this->postJson('/api/v1/distribution-assignments', assignPayload([dev('X')]))->assertForbidden();
    $this->getJson("/api/v1/distribution-assignments/{$a->id}")->assertForbidden();
    $this->patchJson("/api/v1/distribution-assignments/{$a->id}", ['note' => 'x'])->assertForbidden();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/courier", ['courier_id' => 1])->assertForbidden();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/cancel", ['reason' => 'x'])->assertForbidden();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/units", ['device_id' => 1])->assertForbidden();
    $this->postJson("/api/v1/distribution-assignments/{$a->id}/schedule-acknowledged")->assertForbidden();
    $this->get('/admin/distribusi')->assertForbidden();
    expect($a->fresh()->status)->toBe(DistributionStatus::Assigned);
})->with('all_roles_except_admin');

it('tamu menerima 401 pada Distribusi', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/distribution-assignments')->assertUnauthorized();
    $this->postJson('/api/v1/distribution-assignments', [])->assertUnauthorized();
});
