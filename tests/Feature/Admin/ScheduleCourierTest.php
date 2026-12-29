<?php

use App\Domain\Scheduling\ScheduleCouriers;
use App\Enums\DeviceSource;
use App\Enums\Role;
use App\Models\Meeting;
use App\Models\Schedule;
use App\Models\ScheduleCourierDay;
use App\Models\ScheduleMeetingCourier;
use App\Models\User;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-11-25 10:00:00');
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'meeting_report_deadline_hours']);
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $this->sid = readySchedule($this->world);
    $this->withHeaders(spaHeaders())->postJson(scheduleUrl($this->world, $this->sid, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->schedule = Schedule::query()->findOrFail($this->sid);
    $this->meeting = Meeting::query()->orderBy('date')->orderBy('starts_at')->firstOrFail();
    $this->k1 = User::factory()->create(['role' => Role::Kurir, 'name' => 'Kurir Satu']);
    $this->k2 = User::factory()->create(['role' => Role::Kurir, 'name' => 'Kurir Dua']);
    $this->world['school']->cooperations()->update(['device_source' => DeviceSource::EdukomLaptop->value]);
    $this->day = $this->meeting->date->dayOfWeekIso;
    $this->url = fn (string $p) => route('admin.jadwal.courier.'.$p, [$this->world['school'], $this->schedule] + ($p === 'day' ? ['weekday' => $this->day] : ['meeting' => $this->meeting]));
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
});

it('kurir ditunjuk per hari dengan jam antar dan jemput, boleh kosong saat terbit', function () {
    expect(ScheduleCourierDay::query()->count())->toBe(0);
    $this->withHeaders($this->html)->put(($this->url)('day'), ['courier_id' => $this->k1->id, 'delivery_time' => '08:30', 'pickup_time' => '12:15'])->assertRedirect()->assertSessionHas('status');
    $r = ScheduleCourierDay::query()->firstOrFail();
    expect($r->courier_id)->toBe($this->k1->id)->and(substr($r->delivery_time, 0, 5))->toBe('08:30')->and(substr($r->pickup_time, 0, 5))->toBe('12:15');

    $this->withHeaders($this->html)->get('/admin/jadwal?sekolah='.$this->world['school']->id.'&tahun='.$this->schedule->academic_year.'&semester='.$this->schedule->semester->value)
        ->assertOk()->assertSee('Kurir Satu')->assertSee('antar 08.30, jemput 12.15');
});

it('jam antar wajib dan kurir harus berperan Kurir aktif', function () {
    $this->withHeaders($this->html)->put(($this->url)('day'), ['courier_id' => $this->k1->id, 'delivery_time' => ''])->assertSessionHasErrors(null, 'courier');
    $notCourier = User::factory()->create(['role' => Role::Admin]);
    $this->withHeaders($this->html)->put(($this->url)('day'), ['courier_id' => $notCourier->id, 'delivery_time' => '08:30'])->assertSessionHasErrors(null, 'courier');
    expect(ScheduleCourierDay::query()->count())->toBe(0);
});

it('sekolah dengan komputer sendiri tidak memakai kurir', function () {
    $this->world['school']->cooperations()->update(['device_source' => DeviceSource::SchoolComputer->value]);
    $this->withHeaders($this->html)->put(($this->url)('day'), ['courier_id' => $this->k1->id, 'delivery_time' => '08:30'])->assertNotFound();
    expect(ScheduleCouriers::applies($this->schedule))->toBeFalse();
});

it('kurir diganti untuk satu tanggal saja; hari lain tetap memakai kurir hari itu', function () {
    $this->withHeaders($this->html)->put(($this->url)('day'), ['courier_id' => $this->k1->id, 'delivery_time' => '08:30'])->assertRedirect();
    $this->withHeaders($this->html)->put(($this->url)('meeting'), ['courier_id' => $this->k2->id, 'delivery_time' => '08:45'])->assertRedirect()->assertSessionHas('status');
    $days = ScheduleCouriers::days($this->schedule);
    $ov = ScheduleCouriers::overrides($this->schedule);
    expect(ScheduleCouriers::forMeeting($this->meeting, $days, $ov)['courier'])->toBe('Kurir Dua');
    $other = Meeting::query()->where('id', '!=', $this->meeting->id)->get()->first(fn ($m) => $m->date->dayOfWeekIso === $this->day);
    if ($other) {
        expect(ScheduleCouriers::forMeeting($other, $days, $ov)['courier'])->toBe('Kurir Satu');
    }
});

it('penggantian ditandai perlu ditinjau saat dijadwalkan ulang atau dibatalkan, tidak dihapus', function () {
    $this->withHeaders($this->html)->put(($this->url)('meeting'), ['courier_id' => $this->k2->id, 'delivery_time' => '08:45'])->assertRedirect();
    ScheduleCouriers::meetingChanged($this->meeting->fresh(), 'Pertemuan dibatalkan.');
    $row = ScheduleMeetingCourier::query()->firstOrFail();
    expect($row->needs_review_at)->not->toBeNull()->and($row->review_note)->toBe('Pertemuan dibatalkan.')->and($row->courier_id)->toBe($this->k2->id);
});

it('peringatan bila kurir yang sama bertugas di sekolah lain pada jam berdekatan', function () {
    $other = \App\Models\School::factory()->create();
    $otherSchedule = Schedule::query()->forceCreate(array_merge($this->schedule->only(['academic_year', 'semester', 'status']), ['school_id' => $other->id,
        'schedule_agreement_id' => \App\Models\ScheduleAgreement::factory()->create(['school_id' => $other->id])->id]));
    ScheduleCourierDay::query()->create(['schedule_id' => $otherSchedule->id, 'weekday' => $this->day, 'courier_id' => $this->k1->id, 'delivery_time' => '08:40:00']);

    $w = ScheduleCouriers::saveDay($this->schedule, $this->day, $this->k1->id, '08:30', null, null);
    expect($w)->toHaveCount(1)->and($w[0])->toContain($other->name);
    expect(ScheduleCouriers::saveDay($this->schedule, $this->day, $this->k1->id, '14:00', null, null))->toBe([]);
});

it('Detail Pertemuan menampilkan laptop dan kurir', function () {
    $this->withHeaders($this->html)->put(($this->url)('day'), ['courier_id' => $this->k1->id, 'delivery_time' => '08:30', 'pickup_time' => '12:15'])->assertRedirect();
    $this->withHeaders($this->html)->get('/admin/jadwal?sekolah='.$this->world['school']->id.'&tahun='.$this->schedule->academic_year.'&semester='.$this->schedule->semester->value.'&bulan='.$this->meeting->date->format('Y-m'))
        ->assertOk()->assertSee('sudah dipilih')->assertSee('Kurir Satu, antar 08.30, jemput 12.15')->assertSee('Ganti kurir');
});
