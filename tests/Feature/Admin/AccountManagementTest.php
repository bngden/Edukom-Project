<?php

use App\Domain\Access\UserAccounts;
use App\Enums\Role;
use App\Mail\AccountInvitationMail;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
    $this->admin = actingAsRole(Role::Admin);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
});

it('mengenal lima peran dan Admin hanya membuat Kurir dan Teknisi (AC-AD-36.1)', function () {
    expect(Role::values())->toBe(['owner', 'admin', 'tentor', 'kurir', 'teknisi']);
    foreach (['admin', 'owner', 'tentor', 'xyz'] as $role) {
        $this->postJson('/api/v1/users', ['name' => 'X', 'email' => "{$role}@x.test", 'role' => $role])->assertStatus(422)->assertJsonValidationErrors('role');
    }
});

it('Admin membuat akun Kurir dan Teknisi lalu undangan aktivasi dikirim dan akun diaktifkan (AC-AD-36.2)', function () {
    Mail::fake();
    $id = $this->postJson('/api/v1/users', ['name' => 'Budi Kurir', 'email' => 'Budi@Edukom.test', 'phone' => '0812-3456', 'role' => 'kurir'])->assertCreated()
        ->assertJsonPath('data.email', 'budi@edukom.test')->assertJsonPath('data.status', 'invited')->json('data.id');
    Mail::assertSent(AccountInvitationMail::class, fn ($m) => $m->hasTo('budi@edukom.test'));
    expect(AuditLog::query()->where('action', 'user.created')->count())->toBe(1);

    $this->postJson('/api/v1/users', ['name' => 'Dobel', 'email' => 'budi@edukom.test', 'role' => 'teknisi'])->assertStatus(422)->assertJsonValidationErrors('email');

    $user = User::query()->findOrFail($id);
    $token = Password::broker('invitations')->createToken($user);
    expect(UserAccounts::activate($user->email, $token, 'Rahasia123'))->not->toBeNull()->and(UserAccounts::activate($user->email, $token, 'Lain12345'))->toBeNull();
    expect($user->refresh()->activated_at)->not->toBeNull()->and(UserAccounts::status($user)['status'])->toBe('active');
});

it('Admin menonaktifkan, mengaktifkan kembali, dan mengatur ulang kata sandi tanpa menghapus akun (AC-AD-36.3)', function () {
    Mail::fake();
    foreach ([Role::Tentor, Role::Kurir, Role::Teknisi] as $role) {
        $u = User::factory()->create(['role' => $role, 'password' => 'Lama12345']);
        DB::table('sessions')->insert(['id' => 's'.$u->id, 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);

        $this->postJson("/api/v1/users/{$u->id}/deactivate")->assertOk()->assertJsonPath('data.is_active', false);
        expect(DB::table('sessions')->where('user_id', $u->id)->count())->toBe(0);
        $this->postJson("/api/v1/users/{$u->id}/deactivate")->assertStatus(409)->assertJsonPath('code', 'ACCOUNT_ALREADY_INACTIVE');
        $this->postJson("/api/v1/users/{$u->id}/reactivate")->assertOk()->assertJsonPath('data.is_active', true);
        $this->postJson("/api/v1/users/{$u->id}/reset-password")->assertOk();
        expect(Hash::check('Lama12345', $u->refresh()->password))->toBeFalse()->and(User::query()->whereKey($u->id)->exists())->toBeTrue();
    }
    Mail::assertSent(AccountInvitationMail::class, 3);

    foreach ([Role::Admin, Role::Owner] as $role) {
        $u = User::factory()->create(['role' => $role]);
        $this->postJson("/api/v1/users/{$u->id}/deactivate")->assertForbidden();
        $this->postJson("/api/v1/users/{$u->id}/reset-password")->assertForbidden();
    }
    $this->getJson('/api/v1/users?role=kurir')->assertOk();
    $this->deleteJson('/api/v1/users/'.$this->admin->id)->assertStatus(404);
});

it('akun nonaktif tidak dapat masuk dan percobaan akses tidak berwenang ditolak serta tercatat (AC-AD-36.4, AC-AD-36.5)', function () {
    $kurir = User::factory()->create(['role' => Role::Kurir, 'password' => 'Rahasia123', 'is_active' => false]);
    auth()->logout();
    $this->postJson('/api/v1/auth/login', ['email' => $kurir->email, 'password' => 'Rahasia123'])->assertStatus(403);

    foreach ([Role::Tentor, Role::Kurir, Role::Teknisi] as $role) {
        actingAsRole($role);
        foreach (['/api/v1/users', '/api/v1/reports/participants', '/api/v1/schools', '/api/v1/tutors'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
        $this->postJson('/api/v1/users', ['name' => 'X', 'email' => 'x@x.test', 'role' => 'kurir'])->assertForbidden();
        $this->withHeaders($this->html)->get('/admin/pengaturan/akun')->assertForbidden();
    }
    expect(AuditLog::query()->where('action', 'access.denied')->count())->toBeGreaterThan(10);
});

it('halaman Akun Pengguna menampilkan daftar dan formulir buat akun', function () {
    Mail::fake();
    User::factory()->create(['role' => Role::Teknisi, 'name' => 'Tono Teknisi', 'is_active' => false]);
    $this->withHeaders($this->html)->get('/admin/pengaturan/akun')->assertOk()->assertSee('Tono Teknisi')->assertSee('Nonaktif')->assertSee('Buat akun Kurir atau Teknisi')->assertSee('Aktifkan kembali');
    $this->withHeaders($this->html)->post('/admin/pengaturan/akun', ['name' => 'Rina', 'email' => 'rina@edukom.test', 'role' => 'teknisi'])->assertRedirect('/admin/pengaturan/akun');
    $this->withHeaders($this->html)->get('/admin/pengaturan/akun?peran=teknisi&status=invited')->assertOk()->assertSee('Rina')->assertDontSee('Tono Teknisi');
});
