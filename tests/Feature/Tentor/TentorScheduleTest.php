<?php

use App\Domain\Tutor\TutorSchedule;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'late_tolerance_minutes']);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->firstOrFail();
    $this->tutor = $this->world['tutor'];
    $this->other = $this->world['tutor2'];
    $this->user = tutorAccount($this->tutor);
    $this->otherUser = tutorAccount($this->other);
    auth()->forgetGuards();
});

function tt11As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

it('AC-TN-02.1: tentor melihat hanya Pertemuan Terbit miliknya dengan detail lengkap', function () {
    tt11As($this->user);
    $d = $this->getJson('/api/v1/tentor/meetings')->assertOk()->json('data');
    expect($d)->not->toBeEmpty()->and(collect($d)->pluck('id')->all())->toContain($this->meeting->id);
    $row = collect($d)->firstWhere('id', $this->meeting->id);
    expect($row['school']['name'])->toBe($this->world['school']->name)->and($row['group'])->toBe($this->world['group']->label())
        ->and($row)->toHaveKeys(['date', 'starts_at', 'ends_at', 'program', 'co_tutors', 'report_status_label', 'material_status_label', 'assessment_activities']);

    // Draf/Siap Terbit tidak tampil, dan tentor lain tidak melihatnya.
    Meeting::query()->whereKey($this->meeting->id)->update(['status' => MeetingStatus::Draft->value]);
    expect(collect($this->getJson('/api/v1/tentor/meetings')->json('data'))->pluck('id')->all())->not->toContain($this->meeting->id);
    $this->getJson("/api/v1/tentor/meetings/{$this->meeting->id}")->assertNotFound();
});

it('AC-TN-02.1: filter rentang tanggal', function () {
    tt11As($this->user);
    $date = $this->meeting->date->toDateString();
    expect($this->getJson("/api/v1/tentor/meetings?from={$date}&to={$date}")->assertOk()->json('data'))->not->toBeEmpty();
    expect($this->getJson('/api/v1/tentor/meetings?from=2020-01-01&to=2020-01-02')->assertOk()->json('data'))->toBe([]);
    $this->getJson('/api/v1/tentor/meetings?from=2026-02-01&to=2026-01-01')->assertStatus(422);
});

it('detail Pertemuan milik tentor lain dijawab 404, milik sendiri 200', function () {
    tt11As($this->user);
    $this->getJson("/api/v1/tentor/meetings/{$this->meeting->id}")->assertOk()->assertJsonPath('data.id', $this->meeting->id);
    $this->withHeaders($this->html)->get("/tentor/jadwal/{$this->meeting->id}")->assertOk()->assertSee($this->world['school']->name);
    tt11As($this->otherUser);
    expect(MeetingTutor::query()->where('meeting_id', $this->meeting->id)->where('tutor_id', $this->other->id)->exists())->toBeFalse();
    $this->getJson("/api/v1/tentor/meetings/{$this->meeting->id}")->assertNotFound();
    $this->withHeaders($this->html)->get("/tentor/jadwal/{$this->meeting->id}")->assertNotFound();
    expect($this->getJson('/api/v1/tentor/meetings')->json('data'))->toBe([]);
});

it('Pengganti melihat Pertemuan yang digantikan, tentor asal tidak', function () {
    MeetingTutor::query()->where('meeting_id', $this->meeting->id)->where('tutor_id', $this->tutor->id)->update(['is_valid_assignment' => false]);
    MeetingTutor::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->other->id, 'position' => 1, 'is_valid_assignment' => true]);
    tt11As($this->otherUser);
    $this->getJson("/api/v1/tentor/meetings/{$this->meeting->id}")->assertOk();
    tt11As($this->user);
    $this->getJson("/api/v1/tentor/meetings/{$this->meeting->id}")->assertNotFound();
    expect(collect($this->getJson('/api/v1/tentor/meetings')->json('data'))->pluck('id')->all())->not->toContain($this->meeting->id);
});

it('AC-TN-02.2: status laporan tampil per Pertemuan', function () {
    $d = TutorSchedule::detail($this->tutor, $this->meeting->id);
    expect($d['report_status'])->toBeNull()->and($d['report_status_label'])->toBe('Belum dibuat')->and($d['material_status_label'])->toBe('Belum diisi');
});

it('AC-TN-02.4: unduhan jadwal resmi memuat minggu efektif; cetak dan CSV', function () {
    tt11As($this->user);
    $sem = $this->meeting->schedule->semester->value;
    $q = ['school_id' => $this->world['school']->id, 'academic_year' => $this->meeting->schedule->academic_year, 'semester' => $sem];
    $weeks = TutorSchedule::meetings($this->tutor)->map(fn ($m) => $m->date->startOfWeek()->toDateString())->unique()->count();
    $print = $this->get('/api/v1/tentor/schedules/export?'.http_build_query($q + ['format' => 'print']))->assertOk()->assertSee('Jadwal Mengajar Resmi')->assertSee('Minggu efektif')->assertSee($this->tutor->name);
    expect($print->getContent())->toContain((string) $weeks);
    $csv = $this->get('/api/v1/tentor/schedules/export?'.http_build_query($q + ['format' => 'csv']))->assertOk();
    expect($csv->headers->get('Content-Type'))->toContain('text/csv')->and($csv->getContent())->toMatch('/Minggu efektif"?;"?'.$weeks.'"?/');
    $this->withHeaders($this->html)->get('/tentor/jadwal/unduh?'.http_build_query($q + ['format' => 'csv']))->assertOk();
    // Tentor lain tidak punya jadwal itu → 404; format tak sah → 422.
    tt11As($this->otherUser);
    $this->get('/api/v1/tentor/schedules/export?'.http_build_query($q + ['format' => 'csv']))->assertNotFound();
    tt11As($this->user);
    $this->getJson('/api/v1/tentor/schedules/export?'.http_build_query($q + ['format' => 'pdf']))->assertStatus(422);
});

it('halaman jadwal menampilkan Pertemuan dan tautan unduh', function () {
    tt11As($this->user);
    $date = $this->meeting->date->toDateString();
    $this->withHeaders($this->html)->get("/tentor/jadwal?from={$date}&to={$date}")->assertOk()->assertSee($this->world['school']->name)->assertSee('Unduh jadwal resmi')->assertSee('Cetak');
    $this->withHeaders($this->html)->get('/tentor/jadwal?from=2020-01-01&to=2020-01-02')->assertOk()->assertSee('Tidak ada Pertemuan pada rentang ini');
});

it('matriks akses: peran lain 403, tamu 401', function (Role $r) {
    actingAsRole($r);
    foreach (['/api/v1/tentor/meetings', "/api/v1/tentor/meetings/{$this->meeting->id}", '/api/v1/tentor/schedules/export'] as $url) {
        actingAsRole($r);
        $this->getJson($url)->assertForbidden();
    }
    actingAsRole($r);
    $this->withHeaders($this->html)->get('/tentor/jadwal')->assertForbidden();
})->with(rolesExcept(Role::Tentor));

it('tamu ditolak', function () {
    $this->getJson('/api/v1/tentor/meetings')->assertUnauthorized();
    $this->getJson("/api/v1/tentor/meetings/{$this->meeting->id}")->assertUnauthorized();
    $this->getJson('/api/v1/tentor/schedules/export')->assertUnauthorized();
    $this->withHeaders($this->html)->get('/tentor/jadwal')->assertRedirect('/login');
});

it('kalender bulanan Tentor menampilkan Pertemuan sendiri, libur, cuti bersama, dan tanggal tidak efektif sekolahnya', function () {
    $date = $this->meeting->date;
    \App\Models\NationalHoliday::factory()->create(['date' => '2026-11-26', 'name' => 'Libur Uji', 'type' => 'nasional']);
    \App\Models\NationalHoliday::factory()->create(['date' => '2026-11-27', 'name' => 'Cuti Uji', 'type' => 'cuti_bersama']);
    \App\Models\NonEffectiveDate::factory()->create(['school_id' => $this->world['school']->id, 'starts_on' => '2026-11-28', 'ends_on' => '2026-11-28', 'description' => 'Ujian Uji']);

    tt11As($this->user);
    $this->withHeaders($this->html)->get('/tentor/jadwal?bulan='.$date->format('Y-m'))->assertOk()
        ->assertSee('id="kalender-tentor"', false)->assertSee('Libur Uji')->assertSee('Cuti Uji')->assertSee('Ujian Uji')
        ->assertSee($this->world['school']->name)->assertSee('Agenda bulan ini');

    // Tentor lain tidak melihat Pertemuan ini di kalendernya.
    tt11As($this->otherUser);
    $this->withHeaders($this->html)->get('/tentor/jadwal?bulan='.$date->format('Y-m'))->assertOk()->assertDontSee('/tentor/jadwal/'.$this->meeting->id, false);
});
