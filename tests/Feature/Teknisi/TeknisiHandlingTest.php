<?php

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\DeviceIssues;
use App\Domain\Reference\DeviceReferences;
use App\Domain\Repair\RepairTickets;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\AuditLog;
use App\Models\DeviceIssueReport;
use App\Models\RepairTicket;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

const TTK2_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

/** Tiket Dibuka dan perangkat di kantor (alur Admin sebenarnya); `$atSchool` memindahkan perangkat ke sekolah. */
function ttk2Ticket(bool $atSchool = false): RepairTicket
{
    $t = ttk1Ticket();
    if ($atSchool) {
        $t->device->update(['school_id' => School::factory()->create()->id]);
        $t->update(['arrived_at_office_at' => null]);
    }

    return $t->fresh();
}

function ttk2Working(): RepairTicket
{
    $t = ttk2Ticket();
    actingAsRole(Role::Teknisi);
    RepairTickets::start($t);

    return $t->fresh();
}

it('AC-TK-02.1: mulai dikerjakan mengubah Dibuka menjadi Dikerjakan, mencatat Teknisi, tanggal, riwayat, audit, dan memberi tahu Admin', function () {
    $t = ttk2Ticket();
    $admin = User::factory()->role(Role::Admin)->create();
    $tech = actingAsRole(Role::Teknisi);

    $this->withHeaders(TTK2_H)->post('/teknisi/tiket/'.$t->id.'/mulai', ['started_at' => now()->subDay()->toDateString()])->assertRedirect('/teknisi/tiket/'.$t->id);

    $t = $t->fresh();
    expect($t->status)->toBe(RepairTicketStatus::InProgress)->and($t->handled_by)->toBe($tech->id)->and($t->started_at->toDateString())->toBe(now()->subDay()->toDateString())
        ->and($t->statusChanges()->pluck('to_status')->map->value->all())->toBe(['open', 'in_progress'])
        ->and(AuditLog::query()->where('action', 'repair_ticket.started')->count())->toBe(1)
        ->and($admin->notifications()->where('data->event', 'repair_ticket.in_progress')->count())->toBe(1);
    $this->withHeaders(TTK2_H)->get('/teknisi/tiket/'.$t->id)->assertSee('Tambah tindakan');
});

it('AC-TK-02.1: tanggal mulai bawaan hari ini; tidak boleh di masa depan', function () {
    $t = ttk2Ticket();
    actingAsRole(Role::Teknisi);

    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/start', ['started_at' => now()->addDay()->toDateString()])->assertUnprocessable();
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/start')->assertOk()->assertJsonPath('data.status', 'in_progress')->assertJsonPath('data.started_at', now()->toDateString());
});

it('AC-TK-02.1: tidak dapat dimulai selama perangkat di sekolah (DEVICE_NOT_AT_OFFICE) dan tombol dinonaktifkan', function () {
    $t = ttk2Ticket(atSchool: true);
    actingAsRole(Role::Teknisi);

    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/start')->assertUnprocessable()->assertJsonPath('code', 'DEVICE_NOT_AT_OFFICE');
    $this->withHeaders(TTK2_H)->post('/teknisi/tiket/'.$t->id.'/mulai')->assertSessionHasErrors('general');
    $this->withHeaders(TTK2_H)->get('/teknisi/tiket/'.$t->id)->assertSee('Belum bisa dikerjakan')->assertSee('disabled', false);
    expect($t->fresh()->status)->toBe(RepairTicketStatus::Open);
});

it('AC-TK-02.1: mulai dari status selain Dibuka ditolak 422', function () {
    $t = ttk2Working();
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/start')->assertUnprocessable()->assertJsonPath('code', 'TICKET_NOT_OPEN');
    $t->update(['status' => RepairTicketStatus::Repaired]);
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/start')->assertUnprocessable()->assertJsonPath('code', 'TICKET_NOT_OPEN');
});

it('AC-TK-02.2: tindakan, suku cadang, tanggal, dan biaya tercatat dan tampil', function () {
    $t = ttk2Working();

    $this->withHeaders(TTK2_H)->post('/teknisi/tiket/'.$t->id.'/tindakan', ['performed_on' => now()->toDateString(), 'description' => 'Ganti panel layar'])->assertRedirect();
    $this->withHeaders(TTK2_H)->post('/teknisi/tiket/'.$t->id.'/suku-cadang', ['name' => 'Panel LCD 14', 'quantity' => 1, 'note' => 'Original'])->assertRedirect();
    $this->withHeaders(TTK2_H)->put('/teknisi/tiket/'.$t->id, ['started_at' => now()->subDays(2)->toDateString(), 'finished_at' => now()->toDateString(), 'cost' => '350.000'])->assertRedirect();

    $t = $t->fresh();
    expect($t->cost)->toBe(350000)->and($t->actions)->toHaveCount(1)->and($t->parts)->toHaveCount(1)->and($t->finished_at->toDateString())->toBe(now()->toDateString());
    $this->withHeaders(TTK2_H)->get('/teknisi/tiket/'.$t->id)->assertSee('Ganti panel layar')->assertSee('Panel LCD 14 × 1')->assertSee('Rp 350.000');
    $this->getJson('/api/v1/technician/tickets/'.$t->id)->assertJsonPath('data.cost', 350000)->assertJsonCount(1, 'data.actions')->assertJsonCount(1, 'data.parts');
});

it('AC-TK-02.2: validasi biaya, jumlah, dan tanggal', function () {
    $t = ttk2Working();
    $u = '/api/v1/technician/tickets/'.$t->id;

    $this->putJson($u, ['cost' => -1])->assertUnprocessable()->assertJsonValidationErrors('cost');
    $this->putJson($u, ['cost' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors('cost');
    $this->putJson($u, ['cost' => 10.5])->assertUnprocessable();
    $this->putJson($u, ['finished_at' => now()->addDay()->toDateString()])->assertUnprocessable()->assertJsonValidationErrors('finished_at');
    $this->putJson($u, ['started_at' => now()->toDateString(), 'finished_at' => now()->subDay()->toDateString()])->assertUnprocessable();
    $this->putJson($u, ['finished_at' => now()->subYear()->toDateString()])->assertUnprocessable();
    $this->postJson($u.'/parts', ['name' => 'Baterai', 'quantity' => 0])->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->postJson($u.'/parts', ['name' => 'Baterai', 'quantity' => -2])->assertUnprocessable();
    $this->postJson($u.'/parts', ['quantity' => 1])->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson($u.'/actions', ['performed_on' => now()->toDateString(), 'description' => ''])->assertUnprocessable();
    $this->postJson($u.'/actions', ['performed_on' => now()->addDay()->toDateString(), 'description' => 'Tes tindakan'])->assertUnprocessable();
    expect($t->fresh()->cost)->toBeNull();
});

it('AC-TK-02.2: biaya dapat dikosongkan kembali dan nol diterima', function () {
    $t = ttk2Working();
    $u = '/api/v1/technician/tickets/'.$t->id;
    $this->putJson($u, ['cost' => 0])->assertOk()->assertJsonPath('data.cost', 0);
    $this->putJson($u, ['cost' => null])->assertOk()->assertJsonPath('data.cost', null);
});

it('AC-TK-02.2: pencatatan hanya saat Dikerjakan; tiket Dibuka dan tiket terkunci ditolak 409', function () {
    $open = ttk2Ticket();
    actingAsRole(Role::Teknisi);
    $u = '/api/v1/technician/tickets/'.$open->id;
    $this->postJson($u.'/actions', ['performed_on' => now()->toDateString(), 'description' => 'Belum boleh'])->assertStatus(409)->assertJsonPath('code', 'TICKET_NOT_IN_PROGRESS');
    $this->putJson($u, ['cost' => 1000])->assertStatus(409);
    $this->postJson($u.'/parts', ['name' => 'Kabel', 'quantity' => 1])->assertStatus(409);

    $t = ttk2Working();
    $t->update(['status' => RepairTicketStatus::Repaired]);
    $this->putJson('/api/v1/technician/tickets/'.$t->id, ['cost' => 1000])->assertStatus(409);
    $this->withHeaders(TTK2_H)->get('/teknisi/tiket/'.$t->id)->assertDontSee('Tambah tindakan')->assertDontSee('Mulai dikerjakan');
});

it('AC-TK-02.2: hapus tindakan dan suku cadang hanya milik tiket itu dan tercatat di audit', function () {
    $other = ttk2Ticket();
    $t = ttk2Working();
    RepairTickets::start($other);
    $a = RepairTickets::addAction($t, now()->toDateString(), 'Bersihkan kipas');
    $p = RepairTickets::addPart($t, 'Pasta termal', 1);
    $foreign = RepairTickets::addAction($other, now()->toDateString(), 'Tindakan tiket lain');

    $this->deleteJson('/api/v1/technician/tickets/'.$t->id.'/actions/'.$foreign->id)->assertNotFound();
    $this->deleteJson('/api/v1/technician/tickets/'.$t->id.'/actions/'.$a->id)->assertOk()->assertJsonCount(0, 'data.actions');
    $this->withHeaders(TTK2_H)->delete('/teknisi/tiket/'.$t->id.'/suku-cadang/'.$p->id)->assertRedirect();
    expect($t->fresh()->parts)->toHaveCount(0)->and($foreign->fresh())->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'repair_ticket.updated')->get()->pluck('before')->filter()->count())->toBeGreaterThanOrEqual(2);
});

it('AC-TK-02.3: perangkat yang sudah di kantor tercatat tiba saat tiket dibentuk', function () {
    $t = ttk2Ticket();
    expect($t->arrived_at_office_at)->not->toBeNull()->and($t->arrived_at_office_at->diffInSeconds(now(), true))->toBeLessThan(30);
});

it('AC-TK-02.3: perangkat di sekolah baru tercatat tiba saat penjemputan Kurir dipindai', function () {
    $this->travelTo('2026-11-25 10:00:00');
    $w = scheduleWorld();
    $meeting = otherMeeting($w['school'], $w['group'], $w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    $device = ttk1Device();
    $device->forceFill(['status' => DeviceStatus::Distributed, 'school_id' => $w['school']->id])->save();
    $admin = User::factory()->role(Role::Admin)->create();
    $courier = User::factory()->role(Role::Kurir)->create();
    $this->actingAs($admin, 'web');
    $a = DistributionAssignments::create(['kind' => 'pickup', 'school_id' => $w['school']->id, 'courier_id' => $courier->id, 'scheduled_at' => '2026-12-06 15:00',
        'meeting_ids' => [$meeting->id], 'device_ids' => [$device->id]]);
    auth()->forgetGuards();
    // Perangkat dilaporkan rusak dan dikonfirmasi Admin saat masih di sekolah (jadwal penjemputan sudah ada).
    $t = ttk1Ticket($device);
    expect($t->fresh()->arrived_at_office_at)->toBeNull();
    auth()->forgetGuards();
    $this->actingAs($courier, 'web');
    DistributionAssignments::start($a);
    DistributionAssignments::scan($a->fresh(), $device->id);

    $t = $t->fresh();
    expect($t->arrived_at_office_at)->not->toBeNull()->and($t->device->fresh()->school_id)->toBeNull();

    actingAsRole(Role::Teknisi);
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/start')->assertOk();
});

it('AC-TK-02.3: lama penanganan dihitung dari tanggal tiba hingga tanggal selesai, bukan diketik', function () {
    $t = ttk2Working();
    $t->update(['arrived_at_office_at' => now()->subDays(5)->setTime(23, 30)]);
    $u = '/api/v1/technician/tickets/'.$t->id;

    $this->getJson($u)->assertJsonPath('data.handling_days', null);
    $this->putJson($u, ['started_at' => now()->subDays(3)->toDateString(), 'finished_at' => now()->subDay()->toDateString()])->assertOk()->assertJsonPath('data.handling_days', 4);
    $this->putJson($u, ['handling_days' => 99])->assertOk()->assertJsonPath('data.handling_days', 4);
    $this->withHeaders(TTK2_H)->get('/teknisi/tiket/'.$t->id)->assertSee('4 hari');
});

it('AC-TK-02.4: satu perangkat hanya punya satu tiket aktif; indeks basis data menjadi pengaman', function () {
    $t = ttk2Ticket();
    expect($t->active_device_id)->toBe($t->device_id);

    expect(fn () => RepairTicket::query()->create(['number' => 'DUP-1', 'device_issue_report_id' => $t->device_issue_report_id, 'device_id' => $t->device_id, 'status' => RepairTicketStatus::Open]))
        ->toThrow(UniqueConstraintViolationException::class);

    $t->update(['status' => RepairTicketStatus::Repaired]);
    expect($t->fresh()->active_device_id)->toBeNull();
    ttk1Ticket($t->device->fresh());
    expect(RepairTicket::query()->where('device_id', $t->device_id)->whereNotNull('active_device_id')->count())->toBe(1)
        ->and(RepairTicket::query()->where('device_id', $t->device_id)->count())->toBe(2);
});

it('AC-TK-02.4: konfirmasi kerusakan kedua pada perangkat yang tiketnya masih aktif ditolak', function () {
    $t = ttk2Ticket();
    $admin = actingAsRole(Role::Admin);
    $cat = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Keyboard '.uniqid());
    $r = DeviceIssueReport::query()->create(['number' => 'LK-'.uniqid(), 'device_id' => $t->device_id, 'category_id' => $cat->id, 'reporter_id' => $admin->id, 'reporter_role' => 'admin',
        'description' => 'Tombol macet', 'status' => 'submitted', 'previous_device_status' => 'available', 'reported_at' => now()]);

    expect(fn () => DeviceIssues::confirmDamage($r))->toThrow(ApiException::class, 'masih memiliki tiket');
    expect(RepairTicket::query()->where('device_id', $t->device_id)->count())->toBe(1);
});

it('AC-TK-02.4: setiap perubahan menghasilkan audit dengan nilai sebelum dan sesudah', function () {
    $t = ttk2Working();
    $u = '/api/v1/technician/tickets/'.$t->id;
    $this->putJson($u, ['cost' => 100000])->assertOk();
    $this->putJson($u, ['cost' => 250000])->assertOk();
    $this->putJson($u, ['cost' => 250000])->assertOk();
    RepairTickets::addPart($t, 'Engsel', 2);

    $updates = AuditLog::query()->where('action', 'repair_ticket.updated')->orderBy('id')->get();
    expect($updates)->toHaveCount(3)
        ->and($updates[1]->before)->toBe(['cost' => 100000])->and($updates[1]->after)->toBe(['cost' => 250000]);
});

it('matriks akses: selain Teknisi ditolak untuk semua rute penanganan, tamu diarahkan masuk', function () {
    $t = ttk2Working();
    $a = RepairTickets::addAction($t, now()->toDateString(), 'Tindakan awal');
    $routes = [['post', '/mulai'], ['put', ''], ['post', '/tindakan'], ['delete', '/tindakan/'.$a->id], ['post', '/suku-cadang']];

    foreach ([Role::Kurir, Role::Tentor, Role::Admin, Role::Owner] as $role) {
        actingAsRole($role);
        foreach ($routes as [$m, $p]) {
            $this->withHeaders(TTK2_H)->{$m}('/teknisi/tiket/'.$t->id.$p)->assertForbidden();
        }
        $this->postJson('/api/v1/technician/tickets/'.$t->id.'/start')->assertForbidden();
        $this->putJson('/api/v1/technician/tickets/'.$t->id, ['cost' => 1])->assertForbidden();
        $this->postJson('/api/v1/technician/tickets/'.$t->id.'/actions', [])->assertForbidden();
        $this->deleteJson('/api/v1/technician/tickets/'.$t->id.'/actions/'.$a->id)->assertForbidden();
    }
    auth()->forgetGuards();
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/start')->assertUnauthorized();
    expect($t->fresh()->cost)->toBeNull()->and($t->fresh()->actions)->toHaveCount(1);
});
