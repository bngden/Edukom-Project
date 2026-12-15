<?php

use App\Domain\Access\UserAccounts;
use App\Enums\Role;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
});

function tkr0Courier(): User
{
    return actingAsRole(Role::Kurir);
}

it('AC-KR-06.1: undangan mengaktifkan akun Kurir, token sekali pakai, lalu masuk ke beranda Kurir', function () {
    $user = User::factory()->role(Role::Kurir)->create(['activated_at' => null, 'email' => 'kurir.baru@edukom.test']);
    $token = Password::broker('invitations')->createToken($user);

    expect(UserAccounts::activate($user->email, $token, 'Rahasia-Baru-123'))->not->toBeNull();
    expect($user->fresh()->activated_at)->not->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['action' => 'user.activated']);
    // token sekali pakai
    expect(UserAccounts::activate($user->email, $token, 'Lain-Lagi-12345'))->toBeNull();

    auth()->forgetGuards();
    $this->withHeaders($this->html)->post('/login', ['email' => $user->email, 'password' => 'Rahasia-Baru-123'])->assertRedirect();
    $this->get('/beranda')->assertRedirect('/kurir');
});

it('AC-KR-06.1: Kurir mengubah nomor kontak sendiri, nama dan surel tidak berubah, tercatat di audit', function () {
    $u = tkr0Courier();
    $name = $u->name;
    $email = $u->email;
    $this->withHeaders($this->html)->get('/kurir/akun')->assertOk()->assertSee($email);
    $this->withHeaders($this->html)->put('/kurir/akun', ['phone' => '0812 3456 789', 'name' => 'Hacker', 'email' => 'x@x.test'])->assertRedirect('/kurir/akun');
    $u->refresh();
    expect($u->phone)->toBe('0812 3456 789')->and($u->name)->toBe($name)->and($u->email)->toBe($email);
    $this->assertDatabaseHas('audit_logs', ['action' => 'user.profile_updated']);
    $this->withHeaders($this->html)->from('/kurir/akun')->put('/kurir/akun', ['phone' => 'abc'])->assertSessionHasErrors('phone');
});

it('AC-KR-06.1: ganti kata sandi tersedia dari akun Kurir', function () {
    tkr0Courier();
    $this->withHeaders($this->html)->get('/kurir/akun')->assertSee(route('akun.kata-sandi'), false);
    $this->withHeaders($this->html)->get('/akun/kata-sandi')->assertOk();
});

it('AC-KR-06.3: notifikasi tampil dengan status baca, tandai satu dan semua, hanya milik sendiri', function () {
    $u = tkr0Courier();
    $other = User::factory()->role(Role::Kurir)->create();
    $u->notify(new EdukomNotification('assignment.created', 'Tugas baru', 'Antar 5 unit ke SDN 1', 'assignment', 1));
    $u->notify(new EdukomNotification('device_issue.verified', 'Laporan dikonfirmasi', 'Unit LP-001'));
    $other->notify(new EdukomNotification('assignment.created', 'Milik orang lain', 'x'));

    $page = $this->withHeaders($this->html)->get('/kurir/notifikasi')->assertOk();
    $page->assertSee('Tugas baru')->assertSee('Laporan dikonfirmasi')->assertDontSee('Milik orang lain')->assertSee('Belum Dibaca');

    $mine = $u->notifications()->first();
    $this->withHeaders($this->html)->post(route('notifikasi.baca', $mine->id))->assertRedirect();
    expect($mine->fresh()->read_at)->not->toBeNull();

    $foreign = $other->notifications()->first();
    $this->withHeaders($this->html)->post(route('notifikasi.baca', $foreign->id))->assertNotFound();
    expect($foreign->fresh()->read_at)->toBeNull();

    $this->withHeaders($this->html)->post(route('notifikasi.baca-semua'))->assertRedirect();
    expect($u->unreadNotifications()->count())->toBe(0)->and($other->unreadNotifications()->count())->toBe(1);
});

it('menu bawah Kurir dan beranda memakai peran Kurir', function () {
    tkr0Courier();
    $this->withHeaders($this->html)->get('/kurir')->assertOk()->assertSee('Kurir Portal')->assertSee('Tugas')->assertSee('Pindai')->assertSee('Notifikasi');
});

it('halaman Kurir ditolak untuk peran lain (403)', function (Role $r) {
    actingAsRole($r);
    foreach (['/kurir', '/kurir/akun', '/kurir/notifikasi'] as $url) {
        $this->withHeaders($this->html)->get($url)->assertForbidden();
    }
    $this->withHeaders($this->html)->put('/kurir/akun', ['phone' => '0812'])->assertForbidden();
})->with(rolesExcept(Role::Kurir));

it('tamu tidak dapat membuka halaman Kurir', function () {
    foreach (['/kurir', '/kurir/akun', '/kurir/notifikasi'] as $url) {
        $this->withHeaders($this->html)->get($url)->assertRedirect('/login');
    }
});

it('Kurir tidak dapat membuka area peran lain', function () {
    tkr0Courier();
    foreach (['/admin', '/owner', '/tentor'] as $url) {
        $this->withHeaders($this->html)->get($url)->assertForbidden();
    }
});

it('Kurir nonaktif tidak dapat masuk', function () {
    $u = User::factory()->role(Role::Kurir)->create(['is_active' => false, 'password' => 'Rahasia-Aktif-1']);
    $this->withHeaders($this->html)->post('/login', ['email' => $u->email, 'password' => 'Rahasia-Aktif-1'])->assertSessionHasErrors();
    $this->assertGuest();
});
