<?php

use App\Domain\Attendance\AttendanceCheckIns;
use App\Domain\Attendance\Attendances;
use App\Domain\Attendance\AttendanceValidation;
use App\Enums\AttendanceStatus;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\NationalHoliday;
use Carbon\CarbonImmutable;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes', 'checkin_open_minutes_before_start', 'checkout_open_minutes_before_end', 'max_location_accuracy_meters']);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->orderBy('starts_at')->firstOrFail();
    $this->school = $this->meeting->school;
    $this->school->update(['latitude' => -7.7956, 'longitude' => 110.3695, 'geofence_radius_m' => 150]);
    $this->tutor = $this->world['tutor'];
    $this->user = tutorAccount($this->tutor);
    $this->otherUser = tutorAccount($this->world['tutor2']);
    $this->at = fn (string $hm) => $this->travelTo($this->meeting->date->toDateString().' '.$hm.':00');
    $this->fix = ['lat' => -7.7956, 'lng' => 110.3695, 'accuracy' => 10];
    $this->url = fn (string $a, $id = null) => '/api/v1/tentor/meetings/'.($id ?? $this->meeting->id).'/'.$a;
    auth()->forgetGuards();
});

function tt21As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

function tt21Start(): string
{
    return substr((string) test()->meeting->starts_at, 0, 5);
}

it('AC-TN-14.1: sesi hari ini milik tentor tampil, milik tentor lain tidak', function () {
    ($this->at)(tt21Start());
    tt21As($this->user);
    expect(collect($this->getJson('/api/v1/tentor/attendance/today')->assertOk()->json('data'))->pluck('meeting_id')->all())->toContain($this->meeting->id);
    tt21As($this->otherUser);
    expect($this->getJson('/api/v1/tentor/attendance/today')->assertOk()->json('data'))->toBe([]);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertNotFound();
});

it('masuk tepat waktu diterima, tercatat, dan ganda ditolak (AC-TN-14.6)', function () {
    ($this->at)(tt21Start());
    tt21As($this->user);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertCreated()->assertJsonPath('data.can_check_in', false)->assertJsonPath('data.distance_meters', 0);
    $a = Attendance::query()->firstOrFail();
    expect($a->status)->toBe(AttendanceStatus::Pending)->and($a->check_in_offline)->toBeFalse();
    $this->postJson(($this->url)('check-in'), $this->fix)->assertStatus(409)->assertJsonPath('code', 'DUPLICATE_CHECK_IN');
    expect(AttendanceAttempt::query()->where('accepted', false)->count())->toBe(1)->and(AttendanceAttempt::query()->where('accepted', true)->count())->toBe(1);
});

it('AC-TN-14.2: di luar area ditolak dengan jarak, percobaan tercatat', function () {
    ($this->at)(tt21Start());
    tt21As($this->user);
    $r = $this->postJson(($this->url)('check-in'), ['lat' => -7.7956, 'lng' => 110.3795, 'accuracy' => 10])->assertStatus(409)->assertJsonPath('code', 'OUTSIDE_GEOFENCE');
    expect($r->json('errors.distance_meters'))->toBeGreaterThan(1000)->and(Attendance::query()->count())->toBe(0);
    $t = AttendanceAttempt::query()->firstOrFail();
    expect($t->accepted)->toBeFalse()->and($t->distance_meters)->toBeGreaterThan(1000)->and($t->reject_reason)->not->toBeNull();
});

it('AC-TN-14.9: ketelitian lokasi buruk ditolak', function () {
    ($this->at)(tt21Start());
    tt21As($this->user);
    $this->postJson(($this->url)('check-in'), ['accuracy' => 500] + $this->fix)->assertStatus(409)->assertJsonPath('code', 'LOCATION_ACCURACY');
    $this->postJson(($this->url)('check-in'), ['lat' => 999] + $this->fix)->assertStatus(422);
});

it('AC-TN-14.3: di luar rentang waktu ditolak; pulang dibuka sebelum jam selesai', function () {
    ($this->at)('00:05');
    tt21As($this->user);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertStatus(409)->assertJsonPath('code', 'OUTSIDE_TIME_WINDOW');
    ($this->at)(tt21Start());
    $this->postJson(($this->url)('check-in'), $this->fix)->assertCreated();
    $this->postJson(($this->url)('check-out'), $this->fix)->assertStatus(409)->assertJsonPath('code', 'OUTSIDE_TIME_WINDOW');
    ($this->at)(substr((string) $this->meeting->ends_at, 0, 5));
    $this->postJson(($this->url)('check-out'), $this->fix)->assertOk();
    expect(Attendance::query()->firstOrFail()->check_out_at)->not->toBeNull();
    $this->postJson(($this->url)('check-out'), $this->fix)->assertStatus(409)->assertJsonPath('code', 'DUPLICATE_CHECK_OUT');
});

it('AC-TN-14.5: pulang tanpa masuk ditolak', function () {
    ($this->at)(substr((string) $this->meeting->ends_at, 0, 5));
    tt21As($this->user);
    $this->postJson(($this->url)('check-out'), $this->fix)->assertStatus(409)->assertJsonPath('code', 'CHECK_IN_REQUIRED');
});

it('AC-TN-14.4: terlambat ditandai; melebihi toleransi perlu klarifikasi', function () {
    $start = CarbonImmutable::parse($this->meeting->date->toDateString().' '.$this->meeting->starts_at);
    $this->travelTo($start->addMinutes(10));
    tt21As($this->user);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertCreated()->assertJsonPath('data.late_minutes', 10);
    $a = Attendance::query()->firstOrFail();
    expect(Attendances::flags($a))->toContain('late')->not->toContain('late_over_tolerance')->and($a->status)->toBe(AttendanceStatus::Pending);

    $a->delete();
    $this->travelTo($start->addMinutes(45));
    $this->postJson(($this->url)('check-in'), $this->fix)->assertCreated();
    $a = Attendance::query()->firstOrFail();
    expect(Attendances::flags($a))->toContain('late_over_tolerance')->and($a->status)->toBe(AttendanceStatus::NeedsClarification);
});

it('AC-TN-14.6: sesi batal, libur, dan bukan hari sesi ditolak', function () {
    tt21As($this->user);
    ($this->at)(tt21Start());
    NationalHoliday::query()->create(['date' => $this->meeting->date->toDateString(), 'name' => 'Libur Uji']);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertStatus(409)->assertJsonPath('code', 'NON_EFFECTIVE_DAY');
    NationalHoliday::query()->delete();

    $this->travelTo($this->meeting->date->subDay()->setTime(10, 0));
    $this->postJson(($this->url)('check-in'), $this->fix)->assertStatus(409)->assertJsonPath('code', 'NOT_TODAY');

    ($this->at)(tt21Start());
    $this->meeting->update(['status' => MeetingStatus::Cancelled]);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertStatus(409)->assertJsonPath('code', 'MEETING_CANCELLED');
});

it('AC-TN-14.4 (pengganti): sesi pengganti yang disahkan dapat dipresensi, tentor asal tidak', function () {
    MeetingTutor::query()->where('meeting_id', $this->meeting->id)->where('tutor_id', $this->tutor->id)->update(['is_valid_assignment' => false]);
    MeetingTutor::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor2']->id, 'position' => 1, 'is_valid_assignment' => true]);
    ($this->at)(tt21Start());
    tt21As($this->otherUser);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertCreated();
    tt21As($this->user);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertNotFound();
});

it('waktu dari server: jam HP diabaikan bila tidak masuk akal, dipakai bila antrean offline wajar', function () {
    ($this->at)(tt21Start());
    tt21As($this->user);
    // Jam HP dimajukan/dimundurkan jauh → diabaikan, jam server dipakai.
    $this->postJson(($this->url)('check-in'), $this->fix + ['client_at' => now()->subDays(3)->toIso8601String()])->assertCreated()->assertJsonPath('data.offline', false);
    expect(Attendance::query()->firstOrFail()->check_in_at->toDateTimeString())->toBe(now()->toDateTimeString());

    Attendance::query()->delete();
    // Antrean offline 40 menit lalu: jam HP dipakai, ditandai offline, tidak disahkan otomatis.
    $start = CarbonImmutable::parse($this->meeting->date->toDateString().' '.$this->meeting->starts_at);
    $this->travelTo($start->addMinutes(40));
    $this->postJson(($this->url)('check-in'), $this->fix + ['client_at' => $start->toIso8601String()])->assertCreated()->assertJsonPath('data.offline', true);
    $a = Attendance::query()->firstOrFail();
    expect($a->check_in_at->toDateTimeString())->toBe($start->toDateTimeString())->and($a->check_in_offline)->toBeTrue()
        ->and(Attendances::flags($a))->toContain('offline')->and(AttendanceValidation::isAutoEligible($a))->toBeFalse();
    expect(AttendanceAttempt::query()->latest('id')->firstOrFail()->offline)->toBeTrue();
});

it('AC-TN-14.3: pulang sekaligus masuk sesi berikutnya', function () {
    $next = Meeting::query()->create(['schedule_id' => $this->meeting->schedule_id, 'school_id' => $this->meeting->school_id, 'program_id' => $this->meeting->program_id, 'learning_group_id' => $this->meeting->learning_group_id,
        'date' => $this->meeting->date->toDateString(), 'starts_at' => $this->meeting->ends_at, 'ends_at' => '23:00:00', 'status' => MeetingStatus::Published]);
    MeetingTutor::query()->create(['meeting_id' => $next->id, 'tutor_id' => $this->tutor->id, 'position' => 1, 'is_valid_assignment' => true]);
    ($this->at)(tt21Start());
    tt21As($this->user);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertCreated();
    ($this->at)(substr((string) $this->meeting->ends_at, 0, 5));
    $this->postJson('/api/v1/tentor/attendance/check-out-and-in', $this->fix + ['from_meeting_id' => $this->meeting->id, 'to_meeting_id' => $next->id])->assertCreated();
    expect(Attendance::query()->whereNotNull('check_out_at')->count())->toBe(1)->and(Attendance::query()->where('meeting_id', $next->id)->whereNotNull('check_in_at')->count())->toBe(1);
});

it('AC-TN-14.5: pengingat presensi pulang terkirim sekali pada jam selesai', function () {
    ($this->at)(tt21Start());
    tt21As($this->user);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertCreated();
    expect(AttendanceCheckIns::sendCheckoutReminders())->toBe(0);
    ($this->at)(substr((string) $this->meeting->ends_at, 0, 5));
    expect(AttendanceCheckIns::sendCheckoutReminders())->toBe(1)->and(AttendanceCheckIns::sendCheckoutReminders())->toBe(0);
    expect($this->user->notifications()->where('data->event', 'attendance.checkout_reminder')->count())->toBe(1);
});

it('AC-TN-14.7: riwayat memuat percobaan ditolak dan diterima; hanya milik sendiri', function () {
    ($this->at)(tt21Start());
    tt21As($this->user);
    $this->postJson(($this->url)('check-in'), ['lng' => 110.5] + $this->fix)->assertStatus(409);
    $this->postJson(($this->url)('check-in'), $this->fix)->assertCreated();
    $h = $this->getJson('/api/v1/tentor/attendance/history')->assertOk()->json('data');
    expect($h)->toHaveCount(2)->and(collect($h)->pluck('accepted')->sort()->values()->all())->toBe([false, true]);
    $this->withHeaders($this->html)->get('/tentor/presensi')->assertOk()->assertSee('Presensi masuk')->assertSee('Riwayat presensi')
        ->assertSee('data-geo-map', false)->assertSee('data-radius=', false)->assertDontSee('apiKey=', false);
    tt21As($this->otherUser);
    expect($this->getJson('/api/v1/tentor/attendance/history')->json('data'))->toBe([]);
});

it('matriks akses: peran lain 403', function (Role $r) {
    foreach ([['getJson', '/api/v1/tentor/attendance/today'], ['getJson', '/api/v1/tentor/attendance/history'], ['postJson', "/api/v1/tentor/meetings/{$this->meeting->id}/check-in"], ['postJson', "/api/v1/tentor/meetings/{$this->meeting->id}/check-out"], ['postJson', '/api/v1/tentor/attendance/check-out-and-in']] as [$m, $u]) {
        actingAsRole($r);
        $this->{$m}($u, $this->fix)->assertForbidden();
    }
    actingAsRole($r);
    $this->withHeaders($this->html)->get('/tentor/presensi')->assertForbidden();
})->with(rolesExcept(Role::Tentor));

it('tamu ditolak', function () {
    $this->getJson('/api/v1/tentor/attendance/today')->assertUnauthorized();
    $this->postJson(($this->url)('check-in'), $this->fix)->assertUnauthorized();
    $this->withHeaders($this->html)->get('/tentor/presensi')->assertRedirect('/login');
});
