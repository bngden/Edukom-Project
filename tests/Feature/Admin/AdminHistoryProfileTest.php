<?php

use App\Domain\Audit\Audit;
use App\Domain\Files\FileRules;
use App\Domain\Notification\Notifier;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
    $this->admin = actingAsRole(Role::Admin);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
});

it('riwayat tampil pada halaman detail sekolah dan tentor (AC-AD-39.1)', function () {
    $school = School::factory()->create(['name' => 'SD Riwayat']);
    Audit::record('school.updated', $school, ['Nama' => 'Lama'], ['Nama' => 'SD Riwayat'], 'Koreksi nama');
    $this->withHeaders($this->html)->get("/admin/sekolah-mitra/{$school->id}")->assertOk()->assertSee('Riwayat perubahan')->assertSee('Koreksi nama')->assertSee('Lama');
});

it('catatan memuat pelaku atau Sistem, waktu, sebelum, sesudah, dan alasan (AC-AD-39.2)', function () {
    $school = School::factory()->create();
    $log = Audit::record('school.updated', $school, ['Nama' => 'A'], ['Nama' => 'B'], 'Alasan uji');
    expect($log->actor_id)->toBe($this->admin->id)->and($log->occurred_at)->not->toBeNull()->and($log->before)->toBe(['Nama' => 'A'])->and($log->after)->toBe(['Nama' => 'B'])->and($log->reason)->toBe('Alasan uji');
    auth()->forgetGuards();
    expect(Audit::record('school.updated', $school)->actor_type)->toBe('system');
});

it('riwayat tidak dapat diubah Admin dan kebijakan serta akun hanya terlihat Owner (AC-AD-39.3)', function () {
    $school = School::factory()->create();
    Audit::record('school.updated', $school, ['Nama' => 'A'], ['Nama' => 'B']);
    Audit::record('policy_parameter.version_created', ['type' => 'policy_parameter', 'id' => 1, 'label' => 'Toleransi'], null, ['Nilai' => 5]);
    Audit::record('user.created', User::factory()->create(['role' => Role::Admin]));
    Audit::record('access.denied', ['type' => 'route', 'label' => 'GET /x']);

    $actions = fn () => collect($this->getJson('/api/v1/audit-logs')->assertOk()->json('data'))->pluck('action')->all();
    expect($actions())->toContain('school.updated')->not->toContain('policy_parameter.version_created')->not->toContain('user.created')->not->toContain('access.denied');
    $this->withHeaders($this->html)->get('/admin/pengaturan/riwayat')->assertOk()->assertSee('Riwayat Perubahan')->assertDontSee('Toleransi');

    foreach (['put', 'patch', 'delete'] as $m) {
        $this->{$m.'Json'}('/api/v1/audit-logs/1')->assertStatus(404);
    }
    $this->postJson('/api/v1/audit-logs', [])->assertStatus(405);

    actingAsRole(Role::Owner);
    expect($actions())->toContain('school.updated', 'policy_parameter.version_created', 'user.created');
});

it('Admin mengubah profil dan kata sandi dengan akun pribadinya (AC-AD-40.1)', function () {
    $this->putJson('/api/v1/auth/profile', ['name' => 'Admin Baru', 'phone' => '0812-9999'])->assertOk()->assertJsonPath('data.name', 'Admin Baru');
    expect($this->admin->refresh()->phone)->toBe('0812-9999');
    $this->putJson('/api/v1/auth/profile', ['name' => '', 'phone' => 'abc'])->assertStatus(422)->assertJsonValidationErrors(['name', 'phone']);
    $this->withHeaders($this->html)->put('/admin/akun/profil', ['name' => 'Admin Web', 'phone' => '0811'])->assertRedirect('/admin/akun/profil');
    $this->withHeaders($this->html)->get('/admin/akun/profil')->assertOk()->assertSee('Admin Web')->assertSee('Ganti kata sandi');
    expect(AuditLog::query()->where('action', 'user.profile_updated')->count())->toBe(2);
    $this->getJson('/api/v1/auth/me')->assertOk();
    $this->putJson('/api/v1/auth/password', ['current_password' => 'x', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345'])->assertStatus(422);
});

it('notifikasi memuat jenis kejadian, data terkait, waktu, dan tautan tindakan (AC-AD-40.2)', function () {
    $this->admin->notify(new EdukomNotification('follow_up.created', 'Tindak lanjut baru', 'Ada hal yang perlu ditinjau.', 'follow_up', 7, '/admin/tindak-lanjut'));
    $d = $this->getJson('/api/v1/notifications')->assertOk()->json('data.0');
    expect($d['data']['event'] ?? $d['event'] ?? null)->toBe('follow_up.created');
    $this->withHeaders($this->html)->get('/admin/notifikasi')->assertOk()->assertSee('Tindak lanjut baru')->assertDontSee('follow_up.created')->assertSee('Buka');
});

it('setiap notifikasi berstatus Belum atau Sudah Dibaca dan dapat ditandai semuanya (AC-AD-40.3)', function () {
    foreach ([1, 2] as $i) {
        $this->admin->notify(new EdukomNotification('x.event', "Judul {$i}", 'Pesan', null, null, null));
    }
    $this->withHeaders($this->html)->get('/admin/notifikasi')->assertOk()->assertSee('Belum Dibaca')->assertSee('Tandai semua sudah dibaca');
    $this->withHeaders($this->html)->post('/notifikasi/baca-semua')->assertRedirect();
    expect($this->admin->unreadNotifications()->count())->toBe(0);
    $this->withHeaders($this->html)->get('/admin/notifikasi?status=read')->assertOk()->assertSee('Sudah Dibaca')->assertSee('Judul 1');
    $this->withHeaders($this->html)->get('/admin/notifikasi?status=unread')->assertOk()->assertDontSee('Sudah Dibaca');
});

it('kegagalan notifikasi tidak membatalkan proses pemicunya (AC-AD-40.4)', function () {
    $this->mock(Dispatcher::class)->shouldReceive('send')->andThrow(new RuntimeException('gagal kirim'));
    DB::transaction(function () {
        Notifier::send($this->admin, new EdukomNotification('x', 'T', 'M'));
        Audit::record('school.updated', School::factory()->create());
    });
    expect(AuditLog::query()->where('action', 'school.updated')->count())->toBe(1);
    expect(EdukomNotification::class)->toBeString();
});

it('berkas ditolak bila jenis atau ukuran tidak sesuai aturan, dengan alasan (AC-AD-38.1)', function () {
    expect(FileRules::reject(UploadedFile::fake()->create('bukti.pdf', 100)))->toBeNull()
        ->and(FileRules::reject(UploadedFile::fake()->create('bukti.exe', 10)))->toContain('tidak diterima')
        ->and(FileRules::reject(UploadedFile::fake()->create('besar.pdf', 6 * 1024)))->toContain('melebihi batas 5 MB')
        ->and(FileRules::reject(UploadedFile::fake()->create('a.png', 10), ['extensions' => ['pdf'], 'max_size_mb' => 1]))->toContain('Gunakan: pdf');
});

it('berkas kesehatan hanya dapat dibuka Admin dan Owner (AC-AD-38.4)', function () {
    foreach ([Role::Admin, Role::Owner] as $r) {
        expect(FileRules::canOpenHealthFile(User::factory()->create(['role' => $r])))->toBeTrue();
    }
    foreach ([Role::Tentor, Role::Kurir, Role::Teknisi] as $r) {
        expect(FileRules::canOpenHealthFile(User::factory()->create(['role' => $r])))->toBeFalse();
    }
});
