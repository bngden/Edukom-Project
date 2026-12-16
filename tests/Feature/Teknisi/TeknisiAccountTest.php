<?php

use App\Domain\Access\UserAccounts;
use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\DeviceIssues;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\Role;
use App\Models\AccessDenial;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\RepairTicket;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Illuminate\Support\Facades\Password;

const TTK0_H = ['Accept' => 'text/html', 'X-Requested-With' => ''];

function ttk0Device(): Device
{
    $type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');

    return Devices::create(['device_type_id' => $type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => 'SN-T0-'.uniqid(), 'acquired_on' => '2026-01-01', 'condition' => 'good']);
}

/** Tiket Dibuka lewat alur Admin yang sebenarnya (konfirmasi kerusakan). */
function ttk0Ticket(?Device $d = null): RepairTicket
{
    $d ??= ttk0Device();
    $cat = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Layar rusak '.uniqid());
    $admin = actingAsRole(Role::Admin);
    $r = DeviceIssueReport::query()->create(['number' => 'LK-'.uniqid(), 'device_id' => $d->id, 'category_id' => $cat->id, 'reporter_id' => $admin->id, 'reporter_role' => 'admin',
        'description' => 'Layar retak', 'status' => 'submitted', 'previous_device_status' => 'available', 'reported_at' => now()]);
    DeviceIssues::confirmDamage($r);

    return RepairTicket::query()->where('device_id', $d->id)->firstOrFail();
}

it('AC-TK-04.1: undangan mengaktifkan akun Teknisi, token sekali pakai, lalu masuk ke beranda Teknisi', function () {
    $user = User::factory()->role(Role::Teknisi)->create(['activated_at' => null, 'email' => 'teknisi.baru@edukom.test']);
    $token = Password::broker('invitations')->createToken($user);

    expect(UserAccounts::activate($user->email, $token, 'Rahasia-Baru-123'))->not->toBeNull()->and($user->fresh()->activated_at)->not->toBeNull();
    expect(UserAccounts::activate($user->email, $token, 'Lain-Lagi-12345'))->toBeNull();

    auth()->forgetGuards();
    $this->withHeaders(TTK0_H)->post('/login', ['email' => $user->email, 'password' => 'Rahasia-Baru-123'])->assertRedirect();
    $this->get('/beranda')->assertRedirect('/teknisi');
    $this->withHeaders(TTK0_H)->get('/teknisi')->assertOk()->assertSee('Pindai QR perangkat');
});

it('AC-TK-04.1: Teknisi hanya mengubah kontak sendiri dan dapat membuka ganti kata sandi', function () {
    $u = actingAsRole(Role::Teknisi);
    $name = $u->name;
    $this->withHeaders(TTK0_H)->get('/teknisi/akun')->assertOk()->assertSee($u->email)->assertSee(route('akun.kata-sandi'), false);
    $this->withHeaders(TTK0_H)->put('/teknisi/akun', ['phone' => '0812 555 000', 'name' => 'Hacker'])->assertRedirect('/teknisi/akun');
    expect($u->fresh()->phone)->toBe('0812 555 000')->and($u->fresh()->name)->toBe($name);
    $this->withHeaders(TTK0_H)->from('/teknisi/akun')->put('/teknisi/akun', ['phone' => 'abc'])->assertSessionHasErrors('phone');
    $this->withHeaders(TTK0_H)->get('/akun/kata-sandi')->assertOk();
});

it('AC-TK-04.2: pemindaian QR membuka profil perangkat beserta riwayat perbaikan; Kurir tidak melihat riwayat perbaikan', function () {
    $ticket = ttk0Ticket();
    $code = $ticket->device->asset_code;

    actingAsRole(Role::Teknisi);
    $this->withHeaders(TTK0_H)->get('/teknisi/pindai')->assertOk()->assertSee('Atau ketik kode aset');
    $this->withHeaders(TTK0_H)->post('/teknisi/pindai', ['code' => url('/p/'.$code)])->assertRedirect('/p/'.$code);
    $this->withHeaders(TTK0_H)->post('/teknisi/pindai', ['code' => 'XXX-1'])->assertSessionHasErrors('code');
    $this->withHeaders(TTK0_H)->get('/p/'.$code)->assertOk()->assertSee('Tiket perbaikan '.$ticket->number)->assertSee('Layar retak')->assertDontSee('Laporkan kerusakan perangkat ini');

    actingAsRole(Role::Kurir);
    $this->withHeaders(TTK0_H)->get('/p/'.$code)->assertOk()->assertDontSee('Tiket perbaikan '.$ticket->number);
});

it('AC-TK-04.2: Teknisi ditolak (403 + access_denials) di rute Owner, Admin, Tentor, dan Kurir', function () {
    actingAsRole(Role::Teknisi);
    foreach (['/owner', '/admin', '/tentor', '/tentor/honorarium', '/kurir', '/kurir/tugas'] as $path) {
        $this->withHeaders(TTK0_H)->get($path)->assertForbidden();
    }
    expect(AccessDenial::query()->where('role', 'teknisi')->count())->toBe(6);
    $this->getJson('/api/v1/courier/assignments')->assertForbidden();
});

it('AC-TK-04.2: tamu memindai QR diarahkan masuk tanpa data perangkat; peran lain tidak masuk /teknisi', function () {
    $d = ttk0Device();
    $this->withHeaders(TTK0_H)->get('/p/'.$d->asset_code)->assertRedirect('/login');
    $this->withHeaders(TTK0_H)->get('/teknisi')->assertRedirect('/login');
    foreach ([Role::Owner, Role::Admin, Role::Tentor, Role::Kurir] as $role) {
        actingAsRole($role);
        foreach (['/teknisi', '/teknisi/akun', '/teknisi/notifikasi', '/teknisi/pindai'] as $path) {
            $this->withHeaders(TTK0_H)->get($path)->assertForbidden();
        }
    }
});

it('AC-TK-04.3: notifikasi tampil dengan status baca, tandai satu dan semua, hanya milik sendiri', function () {
    $u = actingAsRole(Role::Teknisi);
    $other = User::factory()->role(Role::Teknisi)->create();
    $u->notify(new EdukomNotification('repair_ticket.created', 'Tiket perbaikan baru', 'RPR-1: EDK-1', 'repair_ticket', 1));
    $u->notify(new EdukomNotification('repair_ticket.device_arrived', 'Perangkat sudah tiba', 'RPR-2'));
    $other->notify(new EdukomNotification('repair_ticket.created', 'Milik orang lain', 'x'));

    $this->withHeaders(TTK0_H)->get('/teknisi/notifikasi')->assertOk()->assertSee('Tiket perbaikan baru')->assertSee('Perangkat sudah tiba')->assertDontSee('Milik orang lain')->assertSee('Belum Dibaca');
    $first = $u->notifications()->first();
    $this->withHeaders(TTK0_H)->post(route('notifikasi.baca', $first->id))->assertRedirect();
    expect($u->unreadNotifications()->count())->toBe(1);
    $this->withHeaders(TTK0_H)->post('/notifikasi/baca-semua')->assertRedirect();
    expect($u->unreadNotifications()->count())->toBe(0)->and($other->unreadNotifications()->count())->toBe(1);
    $this->withHeaders(TTK0_H)->get('/teknisi/notifikasi?status=read')->assertOk()->assertSee('Sudah Dibaca');
});

it('AC-TK-04.3: tiket baru, perangkat tiba, dan keputusan Tidak Dapat Diperbaiki sampai ke semua Teknisi aktif saja', function () {
    $this->travelTo('2026-11-25 10:00:00');
    $t1 = User::factory()->role(Role::Teknisi)->create();
    $t2 = User::factory()->role(Role::Teknisi)->create();
    $off = User::factory()->role(Role::Teknisi)->create(['is_active' => false]);

    // Unit sudah di sekolah dan dijadwalkan dijemput; lalu dilaporkan rusak dan dikonfirmasi Admin (tiket Dibuka).
    $w = scheduleWorld();
    $school = $w['school'];
    $school->forceFill(['latitude' => -7.75, 'longitude' => 110.36, 'geofence_radius_m' => 150])->save();
    $m = otherMeeting($school, $w['group'], $w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    $dev = ttk0Device();
    $dev->forceFill(['status' => DeviceStatus::Distributed, 'school_id' => $school->id])->save();
    $courier = User::factory()->role(Role::Kurir)->create();
    actingAsRole(Role::Admin);
    $a = DistributionAssignments::create(['kind' => 'pickup', 'school_id' => $school->id, 'courier_id' => $courier->id, 'scheduled_at' => '2026-12-06 15:00', 'meeting_ids' => [$m->id], 'device_ids' => [$dev->id]]);

    $ticket = ttk0Ticket($dev);
    foreach ([$t1, $t2] as $t) {
        expect($t->notifications()->where('type', 'repair_ticket.created')->count())->toBe(1);
    }
    expect($off->notifications()->count())->toBe(0);

    // Perangkat tiba di kantor lewat penjemputan KR-03.
    DistributionAssignments::start($a->fresh());
    DistributionAssignments::scan($a->fresh(), $dev->id);
    expect($dev->fresh()->status)->toBe(DeviceStatus::Repair)->and($dev->fresh()->arrived_at_office_at)->not->toBeNull();
    foreach ([$t1, $t2] as $t) {
        $n = $t->notifications()->where('type', 'repair_ticket.device_arrived')->first();
        expect($n)->not->toBeNull()->and($n->data['subject_id'])->toBe($ticket->id);
    }
    expect($off->notifications()->count())->toBe(0);

    // Admin menyetujui Tidak Dapat Diperbaiki.
    DeviceIssues::proposeUnrepairable($ticket, 'Papan induk mati');
    DeviceIssues::confirmUnrepairable($ticket->fresh());
    foreach ([$t1, $t2] as $t) {
        expect($t->notifications()->where('type', 'repair_ticket.unrepairable_decided')->count())->toBe(1);
    }
    expect($off->notifications()->count())->toBe(0);
});
