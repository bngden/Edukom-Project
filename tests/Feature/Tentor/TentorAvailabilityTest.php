<?php

use App\Domain\Scheduling\ScheduleChecks;
use App\Domain\Tutor\TutorAvailabilities;
use App\Enums\AvailabilityStatus;
use App\Enums\Role;
use App\Enums\ScheduleCheckResult;
use App\Models\FollowUp;
use App\Models\Meeting;
use App\Models\TutorAvailability;
use Carbon\CarbonImmutable;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes']);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->world = scheduleWorld();
    $this->tutor = $this->world['tutor'];
    $this->other = $this->world['tutor2'];
    $this->user = tutorAccount($this->tutor);
    $this->otherUser = tutorAccount($this->other);
    $this->item = ['weekday' => 3, 'starts_at' => '08:00', 'ends_at' => '14:00', 'valid_from' => '2026-12-01', 'valid_until' => '2027-03-31', 'note' => 'Hanya pagi'];
    auth()->forgetGuards();
});

function tt12As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

it('AC-TN-01.1: tentor menyimpan dan mengonfirmasi ketersediaan; Admin dicatat di audit', function () {
    tt12As($this->user);
    $this->getJson('/api/v1/tentor/availabilities')->assertOk()->assertJsonPath('data', []);
    $this->postJson('/api/v1/tentor/availabilities', ['items' => [$this->item]])->assertCreated()->assertJsonPath('data.0.day', 'Rabu')->assertJsonPath('data.0.starts_at', '08:00');
    $this->getJson('/api/v1/tentor/availabilities')->assertOk()->assertJsonCount(1, 'data');
    $this->assertDatabaseHas('audit_logs', ['action' => 'tutor.availability_confirmed']);
});

it('AC-TN-01.2: status Tersedia, Tidak Tersedia, dan Belum Mengisi', function () {
    tt12As($this->user);
    $this->postJson('/api/v1/tentor/availabilities', ['items' => [$this->item]])->assertCreated();
    $wed = CarbonImmutable::parse('2026-12-02'); // Rabu
    expect(TutorAvailabilities::statusFor($this->tutor, $wed, 9 * 60, 10 * 60))->toBe(AvailabilityStatus::Available)
        ->and(TutorAvailabilities::statusFor($this->tutor, $wed, 13 * 60, 15 * 60))->toBe(AvailabilityStatus::Unavailable)
        ->and(TutorAvailabilities::statusFor($this->tutor, $wed->addDay(), 9 * 60, 10 * 60))->toBe(AvailabilityStatus::NotFilled)
        ->and(TutorAvailabilities::statusFor($this->other, $wed, 9 * 60, 10 * 60))->toBe(AvailabilityStatus::NotFilled);
});

it('AC-TN-01.3: ketersediaan baru menggantikan hanya irisan; riwayat tetap ada', function () {
    tt12As($this->user);
    $this->postJson('/api/v1/tentor/availabilities', ['items' => [$this->item]])->assertCreated();
    $this->postJson('/api/v1/tentor/availabilities', ['items' => [['weekday' => 3, 'starts_at' => '10:00', 'ends_at' => '12:00', 'valid_from' => '2026-12-15', 'valid_until' => '2027-01-15']]])->assertCreated();
    $active = TutorAvailabilities::active($this->tutor);
    expect($active)->toHaveCount(3)
        ->and($active->map(fn ($r) => $r->valid_from->toDateString().'|'.$r->valid_until->toDateString().'|'.substr($r->starts_at, 0, 5))->sort()->values()->all())
        ->toBe(['2026-12-01|2026-12-14|08:00', '2026-12-15|2027-01-15|10:00', '2027-01-16|2027-03-31|08:00']);
    expect(TutorAvailability::query()->whereNotNull('superseded_at')->count())->toBe(1)
        ->and($this->getJson('/api/v1/tentor/availabilities?history=1')->json('data'))->toHaveCount(4);
});

it('validasi: jam, tanggal, irisan dalam satu pengajuan', function () {
    tt12As($this->user);
    $bad = fn ($o) => $this->postJson('/api/v1/tentor/availabilities', ['items' => [array_merge($this->item, $o)]]);
    $bad(['ends_at' => '07:00'])->assertStatus(422);
    $bad(['weekday' => 7])->assertStatus(422);
    $bad(['valid_from' => '2026-11-01'])->assertStatus(422);
    $bad(['valid_until' => '2026-11-30'])->assertStatus(422);
    $this->postJson('/api/v1/tentor/availabilities', ['items' => [$this->item, $this->item]])->assertStatus(422);
    $this->postJson('/api/v1/tentor/availabilities', ['items' => []])->assertStatus(422);
});

it('AC-TN-01.4: Pertemuan Terbit di luar ketersediaan baru ditandai Perlu Ditinjau tanpa mengubah jadwal', function () {
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $meeting = Meeting::query()->orderBy('date')->firstOrFail();
    $before = [$meeting->date->toDateString(), $meeting->starts_at, $meeting->status->value];

    tt12As($this->user);
    $this->postJson('/api/v1/tentor/availabilities', ['items' => [['weekday' => $meeting->date->dayOfWeekIso, 'starts_at' => '01:00', 'ends_at' => '02:00',
        'valid_from' => today()->toDateString(), 'valid_until' => today()->addYear()->toDateString()]]])->assertCreated();

    $meeting->refresh();
    expect([$meeting->date->toDateString(), $meeting->starts_at, $meeting->status->value])->toBe($before)
        ->and(FollowUp::query()->where('cause', 'tutor_availability')->exists())->toBeTrue();
});

it('AC-TN-01.5: pemeriksaan jadwal memakai ketersediaan; Tidak Tersedia selalu gagal, Belum Mengisi butuh dasar koordinasi', function () {
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $meeting = Meeting::query()->with(['tutors.tutor'])->orderBy('date')->firstOrFail();
    $check = fn () => (new ReflectionMethod(ScheduleChecks::class, 'availability'))->invoke(null, $meeting->fresh(['tutors.tutor']));

    $mt = $meeting->tutors->first();
    $mt->update(['coordination_note' => 'Telepon']);
    expect($check()['result'])->toBe(ScheduleCheckResult::Passed);

    TutorAvailability::query()->create(['tutor_id' => $mt->tutor_id, 'weekday' => $meeting->date->dayOfWeekIso, 'starts_at' => '00:00:00', 'ends_at' => '00:30:00',
        'valid_from' => $meeting->date->subDay()->toDateString(), 'valid_until' => $meeting->date->addDay()->toDateString(), 'confirmed_at' => now(), 'created_by' => $this->user->id]);
    $r = $check();
    expect($r['result'])->toBe(ScheduleCheckResult::Failed)->and($r['messages'][0])->toContain('Tidak Tersedia');
});

it('halaman ketersediaan dan penyimpanan lewat form', function () {
    tt12As($this->user);
    $this->withHeaders($this->html)->get('/tentor/ketersediaan')->assertOk()->assertSee('Belum mengisi ketersediaan');
    $this->withHeaders($this->html)->post('/tentor/ketersediaan', ['items' => [$this->item]])->assertRedirect('/tentor/ketersediaan');
    $this->withHeaders($this->html)->get('/tentor/ketersediaan')->assertOk()->assertSee('Rabu, 08:00–14:00');
});

it('tentor lain tidak melihat ketersediaan saya (data terpisah per tentor)', function () {
    tt12As($this->user);
    $this->postJson('/api/v1/tentor/availabilities', ['items' => [$this->item]])->assertCreated();
    tt12As($this->otherUser);
    $this->getJson('/api/v1/tentor/availabilities')->assertOk()->assertJsonPath('data', []);
});

it('matriks akses: peran lain 403, tamu 401', function (Role $r) {
    foreach (['getJson' => null, 'postJson' => ['items' => []]] as $m => $body) {
        actingAsRole($r);
        $res = $body === null ? $this->{$m}('/api/v1/tentor/availabilities') : $this->{$m}('/api/v1/tentor/availabilities', $body);
        $res->assertForbidden();
    }
    actingAsRole($r);
    $this->withHeaders($this->html)->get('/tentor/ketersediaan')->assertForbidden();
})->with(rolesExcept(Role::Tentor));

it('tamu ditolak', function () {
    $this->getJson('/api/v1/tentor/availabilities')->assertUnauthorized();
    $this->postJson('/api/v1/tentor/availabilities', [])->assertUnauthorized();
    $this->withHeaders($this->html)->get('/tentor/ketersediaan')->assertRedirect('/login');
});
