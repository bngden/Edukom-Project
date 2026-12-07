<?php

use App\Domain\Auth\Actions\LoginUser;
use App\Domain\Tutor\Tutors;
use App\Enums\Role;
use App\Mail\TutorInvitationMail;
use App\Models\AuditLog;
use App\Models\Tutor;
use App\Models\User;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Facades\Mail;

/**
 * Akun Tentor dan undangan aktivasi (AC-AD-05.2) serta akses tentor Nonaktif (AC-AD-05.8).
 */
beforeEach(function () {
    $this->withHeaders(spaHeaders());
    Mail::fake();
});

function newTutorPayload(array $overrides = []): array
{
    return [
        'code' => 'TNT-010',
        'name' => 'Rizky Pratama',
        'phone' => '0812-1111-2001',
        'email' => 'Rizky@Edukom.test',
        'address' => 'Jl. Kaliurang KM 7, Kab. Sleman',
        'latitude' => -7.76,
        'longitude' => 110.38,
        ...$overrides,
    ];
}

/**
 * Token dari tautan undangan terakhir yang terkirim.
 *
 * @return array{token: string, email: string, url: string}
 */
function lastInvitation(): array
{
    $mail = Mail::sent(TutorInvitationMail::class)->last();
    $parts = parse_url($mail->url);
    parse_str($parts['query'] ?? '', $query);

    return ['token' => basename($parts['path']), 'email' => $query['email'], 'url' => $mail->url];
}

it('menyimpan tentor baru membuat satu akun Tentor dan mengirim undangan aktivasi', function () {
    actingAsRole(Role::Admin);

    $data = $this->postJson('/api/v1/tutors', newTutorPayload())
        ->assertCreated()
        ->assertJsonPath('data.account.status', 'invited')
        ->json('data');

    $tutor = Tutor::query()->findOrFail($data['id']);
    $user = User::query()->findOrFail($tutor->user_id);

    expect($user->role)->toBe(Role::Tentor);
    expect($user->email)->toBe('rizky@edukom.test');
    expect($tutor->invited_at)->not->toBeNull();
    expect($tutor->activated_at)->toBeNull();

    Mail::assertSent(TutorInvitationMail::class, 1);
    Mail::assertSent(TutorInvitationMail::class, fn (TutorInvitationMail $m) => $m->hasTo('rizky@edukom.test'));
    expect(AuditLog::query()->whereIn('action', ['tutor.account_created', 'tutor.invitation_sent'])->count())->toBe(2);
});

it('menyimpan ulang tentor tidak membuat akun kedua dan menyamakan nama serta surel akun', function () {
    actingAsRole(Role::Admin);
    $id = $this->postJson('/api/v1/tutors', newTutorPayload())->assertCreated()->json('data.id');
    $tentorCount = fn () => User::query()->where('role', Role::Tentor)->count();

    $this->patchJson("/api/v1/tutors/{$id}", newTutorPayload())->assertOk();
    $this->patchJson("/api/v1/tutors/{$id}", newTutorPayload(['name' => 'Rizky Pratama Putra', 'email' => 'rizky.baru@edukom.test']))->assertOk();

    expect($tentorCount())->toBe(1);
    $user = Tutor::query()->findOrFail($id)->user;
    expect($user->name)->toBe('Rizky Pratama Putra');
    expect($user->email)->toBe('rizky.baru@edukom.test');
    Mail::assertSent(TutorInvitationMail::class, 1);
});

it('tentor lama tanpa akun dibuatkan akun dan undangan saat profilnya disimpan', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();

    $this->patchJson("/api/v1/tutors/{$tutor->id}", [...newTutorPayload(), 'code' => $tutor->code, 'email' => $tutor->email])->assertOk();

    expect($tutor->refresh()->user_id)->not->toBeNull();
    Mail::assertSent(TutorInvitationMail::class, 1);
});

it('tautan aktivasi membuat kata sandi, hanya berlaku sekali, lalu tentor dapat masuk', function () {
    actingAsRole(Role::Admin);
    $id = $this->postJson('/api/v1/tutors', newTutorPayload())->json('data.id');
    $invitation = lastInvitation();
    auth()->forgetGuards();
    $this->post('/logout');

    $this->get($invitation['url'])->assertOk()->assertSee('rizky@edukom.test');

    $form = ['token' => $invitation['token'], 'email' => $invitation['email'], 'password' => 'rahasiaTentor1', 'password_confirmation' => 'rahasiaTentor1'];
    $this->post('/aktivasi', $form)->assertRedirect('/login');

    expect(Tutor::query()->findOrFail($id)->activated_at)->not->toBeNull();
    expect(app(LoginUser::class)->handle('rizky@edukom.test', 'rahasiaTentor1', null)->role)->toBe(Role::Tentor);

    // Token sudah dipakai.
    $this->post('/aktivasi', [...$form, 'password' => 'lainLagi123', 'password_confirmation' => 'lainLagi123'])
        ->assertSessionHasErrors('token');
});

it('kirim ulang undangan membuat tautan lama tidak berlaku, dan ditolak bila akun sudah aktif', function () {
    actingAsRole(Role::Admin);
    $id = $this->postJson('/api/v1/tutors', newTutorPayload())->json('data.id');
    $old = lastInvitation();

    $this->postJson("/api/v1/tutors/{$id}/invitation")->assertOk()->assertJsonPath('data.account.status', 'invited');
    $new = lastInvitation();
    Mail::assertSent(TutorInvitationMail::class, 2);

    // Halaman aktivasi hanya untuk tamu.
    auth()->forgetGuards();
    $this->post('/logout');

    $pw = ['password' => 'rahasiaTentor1', 'password_confirmation' => 'rahasiaTentor1'];
    $this->post('/aktivasi', ['token' => $old['token'], 'email' => $old['email'], ...$pw])->assertSessionHasErrors('token');
    $this->post('/aktivasi', ['token' => $new['token'], 'email' => $new['email'], ...$pw])->assertRedirect('/login');

    actingAsRole(Role::Admin);
    $this->postJson("/api/v1/tutors/{$id}/invitation")->assertStatus(409)->assertJsonPath('code', 'ACCOUNT_ALREADY_ACTIVATED');
});

it('tentor Nonaktif masih dapat masuk selama masa akses dari parameter Owner, lalu ditolak', function () {
    $this->seed(PolicyParameterSeeder::class);
    actingAsRole(Role::Admin);

    $make = function (string $code, string $email, int $daysAgo) {
        $tutor = Tutors::create([...newTutorPayload(), 'code' => $code, 'email' => $email]);
        $tutor->user->forceFill(['password' => 'rahasiaTentor1'])->save();
        Tutors::changeStatus($tutor, ['status' => 'inactive', 'effective_from' => today()->subDays($daysAgo)->toDateString(), 'reason_code' => 'resign']);
    };

    // Masa akses bawaan 30 hari sejak tanggal berlaku Nonaktif.
    $make('TNT-020', 'baru.keluar@edukom.test', 10);
    $make('TNT-021', 'lama.keluar@edukom.test', 40);

    expect(app(LoginUser::class)->handle('baru.keluar@edukom.test', 'rahasiaTentor1', null))->toBeInstanceOf(User::class);

    auth()->forgetGuards();
    $this->post('/logout');
    $this->post('/login', ['email' => 'lama.keluar@edukom.test', 'password' => 'rahasiaTentor1'])
        ->assertSessionHasErrors(['auth' => 'Status tentor Anda nonaktif dan masa aksesnya sudah berakhir. Hubungi Admin.']);
});

it('halaman detail tentor menampilkan status akun dan tombol kirim ulang undangan', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutors::create(newTutorPayload());

    $this->get("/admin/tentor/{$tutor->id}")
        ->assertOk()
        ->assertSee('Menunggu Aktivasi')
        ->assertSee('Kirim ulang undangan');

    $this->post("/admin/tentor/{$tutor->id}/undangan")->assertRedirect();
    Mail::assertSent(TutorInvitationMail::class, 2);
});

it('hanya admin yang dapat mengirim ulang undangan', function (Role $role) {
    $tutor = Tutor::factory()->create();
    actingAsRole($role);

    $this->postJson("/api/v1/tutors/{$tutor->id}/invitation")->assertForbidden();
})->with('all_roles_except_admin');

it('tamu dapat membuka halaman aktivasi tetapi tautan palsu ditolak', function () {
    $this->get('/aktivasi/token-palsu?email=siapa@edukom.test')->assertOk();

    $this->post('/aktivasi', ['token' => 'token-palsu', 'email' => 'siapa@edukom.test', 'password' => 'rahasiaTentor1', 'password_confirmation' => 'rahasiaTentor1'])
        ->assertSessionHasErrors('token');
});
