<?php

use App\Domain\Access\UserAccounts;
use App\Domain\Inventory\DeviceIssues;
use App\Domain\Reference\DeviceReferences;
use App\Domain\Repair\RepairTickets;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\IssueReportStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\DeviceIssueReport;
use App\Models\RepairTicket;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\QueryException;

const TTK3_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

/** Tiket Dikerjakan dengan satu tindakan dan tanggal selesai; siap diselesaikan. */
function ttk3Ready(bool $withAction = true, bool $withDate = true): RepairTicket
{
    $t = ttk1Ticket();
    $tech = actingAsRole(Role::Teknisi);
    RepairTickets::start($t, now()->subDays(2)->toDateString());
    if ($withAction) {
        RepairTickets::addAction($t, now()->toDateString(), 'Ganti panel layar');
    }
    if ($withDate) {
        RepairTickets::update($t, ['finished_at' => now()->toDateString(), 'cost' => 250000]);
    }
    $t->setRelation('tech', $tech);

    return $t->fresh();
}

it('AC-TK-03.1: selesai mengubah perangkat menjadi Tersedia, menutup laporan, dan memberi tahu Admin dan pelapor', function () {
    $admin = User::factory()->role(Role::Admin)->create();
    $t = ttk3Ready();
    expect($t->device->status)->toBe(DeviceStatus::Repair)->and($t->report->status)->toBe(IssueReportStatus::Confirmed);

    $this->withHeaders(TTK3_H)->post('/teknisi/tiket/'.$t->id.'/selesai')->assertRedirect('/teknisi/tiket/'.$t->id)->assertSessionHas('status');

    $t = $t->fresh();
    expect($t->status)->toBe(RepairTicketStatus::Repaired)->and($t->device->fresh()->status)->toBe(DeviceStatus::Available)->and($t->device->fresh()->school_id)->toBeNull()
        ->and($t->report->fresh()->status)->toBe(IssueReportStatus::Closed)
        ->and($t->closed_at)->not->toBeNull()->and($t->active_device_id)->toBeNull()
        ->and($t->statusChanges()->pluck('to_status')->map->value->all())->toBe(['open', 'in_progress', 'repaired'])
        ->and($admin->notifications()->where('data->event', 'repair_ticket.completed')->count())->toBe(1)
        ->and($t->report->events()->where('event', 'closed')->count())->toBe(1);
    foreach (['repair_ticket.completed', 'device.status_changed', 'device_issue.closed'] as $action) {
        expect(AuditLog::query()->where('action', $action)->count())->toBe(1);
    }
});

it('AC-TK-03.1: lama penanganan disimpan saat ditutup dan tidak berubah lagi', function () {
    $t = ttk3Ready();
    $t->update(['arrived_at_office_at' => now()->subDays(6)]);
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/complete')->assertOk()->assertJsonPath('data.status', 'repaired')->assertJsonPath('data.handling_days', 6);
    $t->fresh()->update(['arrived_at_office_at' => now()->subDays(30)]);
    $this->getJson('/api/v1/technician/tickets/'.$t->id)->assertJsonPath('data.handling_days', 6);
});

it('AC-TK-03.1: selesai wajib punya tindakan dan tanggal selesai', function () {
    $noAction = ttk3Ready(withAction: false);
    $this->postJson('/api/v1/technician/tickets/'.$noAction->id.'/complete')->assertUnprocessable()->assertJsonValidationErrors('actions');
    $noDate = ttk3Ready(withDate: false);
    $this->postJson('/api/v1/technician/tickets/'.$noDate->id.'/complete')->assertUnprocessable()->assertJsonValidationErrors('finished_at');
    $this->withHeaders(TTK3_H)->post('/teknisi/tiket/'.$noAction->id.'/selesai', ['_bag' => 'selesai'])->assertSessionHasErrorsIn('selesai', 'actions');
    expect($noAction->fresh()->status)->toBe(RepairTicketStatus::InProgress)->and($noAction->device->fresh()->status)->toBe(DeviceStatus::Repair);
});

it('AC-TK-03.2: selesai ditolak bila perangkat tidak berada di kantor', function () {
    $t = ttk3Ready();
    $t->device->update(['school_id' => School::factory()->create()->id]);

    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/complete')->assertUnprocessable()->assertJsonPath('code', 'DEVICE_NOT_AT_OFFICE');
    $this->withHeaders(TTK3_H)->post('/teknisi/tiket/'.$t->id.'/selesai', ['_bag' => 'selesai'])->assertSessionHasErrors('general', null, 'selesai');
    $this->withHeaders(TTK3_H)->get('/teknisi/tiket/'.$t->id)->assertSee('belum dapat diselesaikan');
    expect($t->fresh()->status)->toBe(RepairTicketStatus::InProgress)->and($t->report->fresh()->status)->toBe(IssueReportStatus::Confirmed);
});

it('selesai dari Dibuka atau dari Diajukan ditolak', function () {
    $open = ttk1Ticket();
    actingAsRole(Role::Teknisi);
    $this->postJson('/api/v1/technician/tickets/'.$open->id.'/complete')->assertStatus(409)->assertJsonPath('code', 'TICKET_NOT_IN_PROGRESS');
    $this->postJson('/api/v1/technician/tickets/'.$open->id.'/unrepairable', ['reason' => 'Papan induk rusak total'])->assertStatus(409);

    $t = ttk3Ready();
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/unrepairable', ['reason' => 'Papan induk rusak total'])->assertOk();
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/complete')->assertStatus(409);
});

it('AC-TK-03.3: pengajuan Tidak Dapat Diperbaiki menunggu Admin; perangkat baru Nonaktif setelah konfirmasi', function () {
    $admin = User::factory()->role(Role::Admin)->create();
    $t = ttk3Ready();

    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/unrepairable', ['reason' => ' '])->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/unrepairable', ['reason' => 'abc'])->assertUnprocessable();
    $this->withHeaders(TTK3_H)->post('/teknisi/tiket/'.$t->id.'/tidak-dapat-diperbaiki', ['reason' => 'Papan induk korslet, tidak ekonomis.'])->assertRedirect()->assertSessionHas('status');

    $t = $t->fresh();
    expect($t->status)->toBe(RepairTicketStatus::UnrepairableProposed)->and($t->technician_note)->toBe('Papan induk korslet, tidak ekonomis.')
        ->and($t->device->fresh()->status)->toBe(DeviceStatus::Repair)
        ->and($admin->notifications()->where('data->event', 'repair_ticket.unrepairable_proposed')->count())->toBe(1);
    $this->withHeaders(TTK3_H)->get('/teknisi/tiket/'.$t->id)->assertSee('menunggu konfirmasi Admin');

    actingAsRole(Role::Admin);
    DeviceIssues::confirmUnrepairable($t);
    expect($t->fresh()->status)->toBe(RepairTicketStatus::Unrepairable)->and($t->device->fresh()->status)->toBe(DeviceStatus::Inactive)
        ->and($t->fresh()->active_device_id)->toBeNull();
});

it('AC-TK-03.4: tiket yang selesai atau tidak dapat diperbaiki terkunci dan tidak ada rute buka kembali', function () {
    $t = ttk3Ready();
    $a = $t->actions()->first();
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/complete')->assertOk();
    $u = '/api/v1/technician/tickets/'.$t->id;

    $this->putJson($u, ['cost' => 1])->assertStatus(409);
    $this->postJson($u.'/start')->assertUnprocessable()->assertJsonPath('code', 'TICKET_NOT_OPEN');
    $this->postJson($u.'/actions', ['performed_on' => now()->toDateString(), 'description' => 'Susulan'])->assertStatus(409);
    $this->postJson($u.'/parts', ['name' => 'Kabel', 'quantity' => 1])->assertStatus(409);
    $this->deleteJson($u.'/actions/'.$a->id)->assertStatus(409);
    $this->postJson($u.'/complete')->assertStatus(409);
    $this->postJson($u.'/unrepairable', ['reason' => 'Terlambat mengajukan'])->assertStatus(409);
    foreach (['reopen', 'buka-kembali', 'open'] as $p) {
        $this->postJson($u.'/'.$p)->assertNotFound();
    }
    $this->withHeaders(TTK3_H)->get('/teknisi/tiket/'.$t->id)->assertSee('tidak dapat diubah')->assertDontSee('Selesaikan perbaikan');
    expect($t->fresh()->status)->toBe(RepairTicketStatus::Repaired)->and($t->fresh()->actions)->toHaveCount(1);
});

it('AC-TK-03.4: kerusakan baru pada perangkat yang sama membentuk tiket baru dan tiket lama tetap utuh', function () {
    $t = ttk3Ready();
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/complete')->assertOk();

    $admin = actingAsRole(Role::Admin);
    $cat = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Baterai '.uniqid());
    $r = DeviceIssueReport::query()->create(['number' => 'LK-'.uniqid(), 'device_id' => $t->device_id, 'category_id' => $cat->id, 'reporter_id' => $admin->id, 'reporter_role' => 'admin',
        'description' => 'Baterai kembung', 'status' => 'submitted', 'previous_device_status' => 'available', 'reported_at' => now()]);
    DeviceIssues::confirmDamage($r);
    $second = RepairTicket::query()->where('device_id', $t->device_id)->latest('id')->firstOrFail();
    expect($second->id)->not->toBe($t->id)->and($second->status)->toBe(RepairTicketStatus::Open)->and($second->active_device_id)->toBe($t->device_id)
        ->and($t->fresh()->status)->toBe(RepairTicketStatus::Repaired);
    actingAsRole(Role::Teknisi);
    $this->withHeaders(TTK3_H)->get('/teknisi/tiket/'.$second->id)->assertSee($t->number);
});

it('AC-TK-03.5: riwayat tetap tampil walau Teknisi dinonaktifkan atau berganti, dan tidak ada yang dihapus', function () {
    $t = ttk3Ready();
    $name = auth()->user()->name;
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/complete')->assertOk();

    actingAsRole(Role::Admin);
    UserAccounts::deactivate(User::query()->findOrFail($t->handled_by));
    $other = actingAsRole(Role::Teknisi);

    $this->withHeaders(TTK3_H)->get('/teknisi/tiket/'.$t->id)->assertOk()->assertSee($name)->assertSee('Ganti panel layar');
    expect($other->id)->not->toBe($t->handled_by);
    expect(fn () => User::query()->whereKey($t->handled_by)->delete())->toThrow(QueryException::class);
    expect(RepairTicket::query()->whereKey($t->id)->exists())->toBeTrue()->and($t->fresh()->actions)->toHaveCount(1);
});

it('matriks akses: selesai dan ajukan hanya untuk Teknisi', function () {
    $t = ttk3Ready();
    foreach ([Role::Kurir, Role::Tentor, Role::Admin, Role::Owner] as $role) {
        actingAsRole($role);
        $this->withHeaders(TTK3_H)->post('/teknisi/tiket/'.$t->id.'/selesai')->assertForbidden();
        $this->withHeaders(TTK3_H)->post('/teknisi/tiket/'.$t->id.'/tidak-dapat-diperbaiki', ['reason' => 'Rusak berat sekali'])->assertForbidden();
        $this->postJson('/api/v1/technician/tickets/'.$t->id.'/complete')->assertForbidden();
        $this->postJson('/api/v1/technician/tickets/'.$t->id.'/unrepairable', ['reason' => 'Rusak berat sekali'])->assertForbidden();
    }
    auth()->forgetGuards();
    $this->postJson('/api/v1/technician/tickets/'.$t->id.'/complete')->assertUnauthorized();
    expect($t->fresh()->status)->toBe(RepairTicketStatus::InProgress);
});

it('halaman detail Dikerjakan menampilkan dialog Selesaikan dan Ajukan', function () {
    $t = ttk3Ready();
    $this->withHeaders(TTK3_H)->get('/teknisi/tiket/'.$t->id)->assertSee('id="selesai"', false)->assertSee('id="tidak"', false)->assertSee('Ajukan Tidak Dapat Diperbaiki');
});
