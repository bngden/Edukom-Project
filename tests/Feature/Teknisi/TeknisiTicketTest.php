<?php

use App\Domain\Inventory\DeviceIssues;
use App\Domain\Inventory\Devices;
use App\Domain\Tutor\TentorNotificationLinks;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\Role;
use App\Models\AccessDenial;
use App\Models\Device;
use App\Models\DeviceReferenceItem;
use App\Models\RepairTicket;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

const TTK1_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

/** Perangkat baru dengan jenis dipakai bersama, agar beberapa tiket dalam satu tes tidak bentrok pada nama jenis. */
function ttk1Device(): Device
{
    $type = DeviceReferenceItem::query()->firstOrCreate(['kind' => DeviceReferenceKind::DeviceType, 'name' => 'Laptop'], ['is_active' => true, 'sort_order' => 1]);

    return Devices::create(['device_type_id' => $type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => 'SN-T1-'.uniqid(), 'acquired_on' => '2026-01-01', 'condition' => 'good']);
}

function ttk1Ticket(?Device $d = null): RepairTicket
{
    return ttk0Ticket($d ?? ttk1Device());
}

it('AC-TK-01.1: daftar bawaan hanya tiket aktif, terlama dulu; filter status, tanggal, dan perangkat bekerja', function () {
    $open = ttk1Ticket();
    $done = ttk1Ticket();
    $done->update(['status' => RepairTicketStatus::Repaired]);
    $prog = ttk1Ticket();
    $prog->update(['status' => RepairTicketStatus::InProgress]);
    actingAsRole(Role::Teknisi);

    $this->withHeaders(TTK1_H)->get('/teknisi/tiket')->assertOk()->assertSee($open->number)->assertSee($prog->number)->assertDontSee($done->number);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket?status=all')->assertOk()->assertSee($done->number);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket?status=repaired')->assertOk()->assertSee($done->number)->assertDontSee($open->number);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket?status=ngawur')->assertSessionHasErrors('status');

    $this->withHeaders(TTK1_H)->get('/teknisi/tiket?device='.$open->device->asset_code)->assertSee($open->number)->assertDontSee($prog->number);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket?from='.now()->addDay()->toDateString())->assertOk()->assertDontSee($open->number)->assertSee('Tidak ada tiket');
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket?from=2026-12-10&to=2026-12-01')->assertSessionHasErrors('to');
});

it('AC-TK-01.1: karakter khusus LIKE pada filter perangkat diperlakukan sebagai teks', function () {
    ttk1Ticket();
    actingAsRole(Role::Teknisi);

    $this->withHeaders(TTK1_H)->get('/teknisi/tiket?device=%25')->assertOk()->assertSee('Tidak ada tiket');
});

it('AC-TK-01.2: rincian memuat perangkat, laporan, pelapor, lokasi, riwayat status, dan perbaikan sebelumnya', function () {
    $first = ttk1Ticket();
    $first->update(['status' => RepairTicketStatus::Repaired, 'technician_note' => 'Ganti panel layar', 'decided_at' => now()]);
    $first->device->update(['status' => DeviceStatus::Available]);
    $second = ttk1Ticket($first->device->fresh());
    actingAsRole(Role::Teknisi);

    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$second->id)->assertOk()
        ->assertSee($second->number)->assertSee($second->device->asset_code)->assertSee('Layar retak')
        ->assertSee('Admin')->assertSee('Kantor Edukom')->assertSee('Tiket dibuka')
        ->assertSee($first->number)->assertSee('Ganti panel layar')->assertSee('Selesai Diperbaiki');
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/999999')->assertNotFound();
});

it('AC-TK-01.2: foto laporan tampil dan dapat diunduh hanya oleh Teknisi; tanpa foto 404', function () {
    $t = ttk1Ticket();
    actingAsRole(Role::Teknisi);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id.'/foto')->assertNotFound();
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id)->assertSee('Tidak ada foto');

    Storage::put('device-issues/ttk1.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
    $t->report->update(['photo_path' => 'device-issues/ttk1.png']);

    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id)->assertSee('/teknisi/tiket/'.$t->id.'/foto', false);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id.'/foto')->assertOk()->assertHeader('Cache-Control');
    $this->getJson('/api/v1/technician/tickets/'.$t->id.'/photo')->assertOk();

    actingAsRole(Role::Tentor);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id.'/foto')->assertForbidden();
    Storage::delete('device-issues/ttk1.png');
});

it('AC-TK-01.3: tiket untuk perangkat yang masih di sekolah diberi keterangan menunggu dijemput; di kantor tidak', function () {
    $t = ttk1Ticket();
    $school = School::factory()->create();
    $t->device->update(['school_id' => $school->id]);
    actingAsRole(Role::Teknisi);

    $this->withHeaders(TTK1_H)->get('/teknisi/tiket')->assertSee('menunggu dijemput Kurir');
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id)->assertSee('menunggu dijemput Kurir')->assertSee($school->name);
    $this->getJson('/api/v1/technician/tickets/'.$t->id)->assertJsonPath('data.awaiting_pickup', true);

    $t->device->update(['school_id' => null]);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id)->assertDontSee('menunggu dijemput Kurir');
    $this->getJson('/api/v1/technician/tickets/'.$t->id)->assertJsonPath('data.awaiting_pickup', false);

    $t->device->update(['school_id' => $school->id]);
    $t->update(['status' => RepairTicketStatus::UnrepairableProposed]);
    $this->getJson('/api/v1/technician/tickets/'.$t->id)->assertJsonPath('data.awaiting_pickup', false);
});

it('semua Teknisi melihat semua tiket, termasuk yang ditangani Teknisi lain', function () {
    $t = ttk1Ticket();
    actingAsRole(Role::Teknisi);
    $this->getJson('/api/v1/technician/tickets')->assertOk()->assertJsonPath('data.0.number', $t->number);
    actingAsRole(Role::Teknisi);
    $this->getJson('/api/v1/technician/tickets/'.$t->id)->assertOk()->assertJsonPath('data.number', $t->number);
});

it('API: daftar dan rincian tidak membocorkan data di luar kebutuhan Teknisi', function () {
    $t = ttk1Ticket();
    actingAsRole(Role::Teknisi);

    $list = $this->getJson('/api/v1/technician/tickets?status=all')->assertOk()->json('data.0');
    expect($list)->not->toHaveKeys(['report', 'timeline', 'previous_repairs'])->and($list['device'])->not->toHaveKey('serial_number');

    $d = $this->getJson('/api/v1/technician/tickets/'.$t->id)->assertOk()->json('data');
    expect($d['report']['reporter'])->toBe(['name' => $d['report']['reporter']['name'], 'role' => 'Admin'])
        ->and($d['timeline'])->toHaveCount(1)->and($d['previous_repairs'])->toBe([])
        ->and(json_encode($d))->not->toContain('email')->not->toContain('phone');
    $this->getJson('/api/v1/technician/tickets?status=ngawur')->assertUnprocessable();
});

it('peran selain Teknisi ditolak dan dicatat; tamu diarahkan masuk', function () {
    $t = ttk1Ticket();
    foreach ([Role::Kurir, Role::Tentor, Role::Admin, Role::Owner] as $role) {
        actingAsRole($role);
        $this->withHeaders(TTK1_H)->get('/teknisi/tiket')->assertForbidden();
        $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id)->assertForbidden();
        $this->getJson('/api/v1/technician/tickets')->assertForbidden();
    }
    expect(AccessDenial::query()->count())->toBeGreaterThan(0);

    auth()->forgetGuards();
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket')->assertRedirect('/login');
    $this->getJson('/api/v1/technician/tickets')->assertUnauthorized();
});

it('halaman Teknisi hanya baca: tidak ada rute ubah status', function () {
    $t = ttk1Ticket();
    actingAsRole(Role::Teknisi);

    $this->withHeaders(TTK1_H)->post('/teknisi/tiket/'.$t->id)->assertStatus(405);
    $this->withHeaders(TTK1_H)->put('/teknisi/tiket/'.$t->id, ['status' => 'repaired'])->assertStatus(405);
    expect($t->fresh()->status)->toBe(RepairTicketStatus::Open);
});

it('notifikasi tiket baru Teknisi menautkan ke rincian tiket', function () {
    $t = ttk1Ticket();
    $tech = User::factory()->role(Role::Teknisi)->create();
    $link = TentorNotificationLinks::resolve($tech, 'repair_ticket.created', ['subject_type' => 'repair_ticket', 'subject_id' => $t->id]);

    expect($link)->toBe('/teknisi/tiket/'.$t->id);
});

it('AC-TK-01.2: riwayat status mencatat pengajuan Tidak Dapat Diperbaiki dan keputusan Admin lengkap dengan pelaku', function () {
    $t = ttk1Ticket();
    $tech = actingAsRole(Role::Teknisi);
    DeviceIssues::proposeUnrepairable($t, 'Motherboard mati total');
    actingAsRole(Role::Admin);
    DeviceIssues::confirmUnrepairable($t->fresh());

    $rows = $t->fresh()->statusChanges()->get();
    expect($rows->pluck('to_status')->map->value->all())->toBe(['open', 'unrepairable_proposed', 'unrepairable'])
        ->and($rows[1]->actor_id)->toBe($tech->id)->and($rows[1]->note)->toBe('Motherboard mati total');

    actingAsRole(Role::Teknisi);
    $this->withHeaders(TTK1_H)->get('/teknisi/tiket/'.$t->id)->assertSee('Motherboard mati total')->assertSee('Tidak Dapat Diperbaiki');
    $this->getJson('/api/v1/technician/tickets/'.$t->id)->assertJsonCount(3, 'data.timeline');
});
