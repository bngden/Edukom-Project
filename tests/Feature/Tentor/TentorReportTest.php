<?php

use App\Domain\Administration\AssessmentActivities;
use App\Domain\Program\ProgramTargets;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\MeetingReportDraft;
use App\Models\MeetingReportReview;
use App\Models\MeetingTutor;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'meeting_report_deadline_hours', 'late_tolerance_minutes']);
    $this->html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->orderBy('starts_at')->firstOrFail();
    $this->students = Student::factory()->count(2)->create();
    foreach ($this->students as $s) {
        GroupMembership::query()->create(['learning_group_id' => $this->meeting->learning_group_id, 'student_id' => $s->id, 'effective_from' => '2020-01-01']);
    }
    $this->user = tutorAccount($this->world['tutor']);
    $this->otherUser = tutorAccount($this->world['tutor2']);
    $this->url = fn (string $p, $id = null) => '/api/v1/tentor/meetings/'.($id ?? $this->meeting->id).'/'.$p;
    $this->ok = fn () => ['result' => 'held', 'attendance' => AssessmentActivities::targetStudents($this->meeting)->mapWithKeys(fn ($s, $i) => [(string) $s->id => $i === 0 ? 'present' : 'sick'])->all(), 'material' => 'Variabel', 'journal' => 'Latihan dasar'];
    $this->atEnd = fn () => $this->travelTo($this->meeting->date->toDateString().' '.substr((string) $this->meeting->ends_at, 0, 5).':01');
    auth()->forgetGuards();
});

function tt23As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

it('AC-TN-07.2: Terlaksana tidak bisa dikirim sebelum selesai; Tidak Terlaksana sejak tanggal', function () {
    tt23As($this->user);
    $this->travelTo($this->meeting->date->toDateString().' '.substr((string) $this->meeting->starts_at, 0, 5).':01');
    $this->postJson(($this->url)('report'), ($this->ok)())->assertStatus(409)->assertJsonPath('code', 'REPORT_TOO_EARLY');
    $this->travelTo($this->meeting->date->subDay()->setTime(12, 0));
    $this->postJson(($this->url)('report'), ['result' => 'not_held', 'not_held_category' => 'school_issue', 'not_held_reason' => 'Sekolah libur'])->assertStatus(409)->assertJsonPath('code', 'REPORT_TOO_EARLY');
    $this->travelTo($this->meeting->date->setTime(7, 0));
    $this->postJson(($this->url)('report'), ['result' => 'not_held', 'not_held_category' => 'school_issue', 'not_held_reason' => 'Sekolah libur'])->assertCreated();
    expect(MeetingReport::query()->firstOrFail()->result)->toBe('not_held');
});

it('AC-TN-07.1/07.4: terkirim sebagai versi 1, isi tersimpan, draf dihapus', function () {
    tt23As($this->user);
    ($this->atEnd)();
    $this->putJson(($this->url)('report-draft'), ($this->ok)())->assertOk();
    expect(MeetingReportDraft::query()->count())->toBe(1);
    $this->postJson(($this->url)('report'), ($this->ok)())->assertCreated()->assertJsonPath('data.version', 1)->assertJsonPath('data.status', 'submitted');
    $r = MeetingReport::query()->firstOrFail();
    expect($r->result)->toBe('held')->and($r->snapshot['material'])->toBe('Variabel')->and(MeetingReportDraft::query()->count())->toBe(0);
});

it('AC-TN-07.3/07.4: isian wajib kosong 422 berisi daftar', function () {
    tt23As($this->user);
    ($this->atEnd)();
    $r = $this->postJson(($this->url)('report'), ['result' => 'held', 'attendance' => [(string) $this->students[0]->id => 'present']])->assertStatus(422);
    expect(array_keys($r->json('errors')))->toContain('attendance', 'material', 'journal')->and(MeetingReport::query()->count())->toBe(0);
    $this->postJson(($this->url)('report'), ['result' => 'not_held'])->assertStatus(422);
    $this->postJson(($this->url)('report'), ['attendance' => ['999999' => 'present']] + ($this->ok)())->assertStatus(422);
    $this->postJson(($this->url)('report'), ['attendance' => [(string) $this->students[0]->id => 'zzz']] + ($this->ok)())->assertStatus(422);
});

it('AC-TN-07.5: seluruh siswa Alpa meminta konfirmasi', function () {
    tt23As($this->user);
    ($this->atEnd)();
    $all = ['attendance' => collect(($this->ok)()['attendance'])->map(fn () => 'absent')->all()] + ($this->ok)();
    $this->postJson(($this->url)('report'), $all)->assertStatus(409)->assertJsonPath('code', 'ALL_ABSENT_CONFIRM');
    expect(MeetingReport::query()->count())->toBe(0);
    $this->postJson(($this->url)('report'), $all + ['confirm_all_absent' => true])->assertCreated();
});

it('AC-TN-07.6/07.7: Terlambat dan Tanpa Presensi ditandai tetapi diterima', function () {
    tt23As($this->user);
    $this->travelTo($this->meeting->date->toDateString().' '.substr((string) $this->meeting->ends_at, 0, 5).':00');
    $this->travelTo(now()->addHours(60));
    $this->postJson(($this->url)('report'), ($this->ok)())->assertCreated()->assertJsonPath('data.late', true)->assertJsonPath('data.no_attendance', true);
    $r = MeetingReport::query()->firstOrFail();
    expect($r->is_late)->toBeTrue()->and($r->no_attendance)->toBeTrue()->and($r->snapshot['flags'])->toBe(['late' => true, 'no_attendance' => true]);
});

it('AC-TN-07.7: dengan presensi tidak ada penanda Tanpa Presensi dan keterangan presensi tampil', function () {
    tt23As($this->user);
    ($this->atEnd)();
    Attendance::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor']->id, 'check_in_at' => now()->subHour(), 'status' => 'pending', 'off_schedule' => false]);
    $this->postJson(($this->url)('report'), ($this->ok)())->assertCreated()->assertJsonPath('data.no_attendance', false)->assertJsonPath('data.late', false);
    $this->getJson(($this->url)('report-draft'))->assertOk()->assertJsonPath('data.tutor_attendance.status_label', 'Belum Divalidasi');
});

it('AC-TN-07.9: terkirim terkunci; Perlu Perbaikan menampilkan catatan dan dikirim sebagai versi baru', function () {
    tt23As($this->user);
    ($this->atEnd)();
    $this->postJson(($this->url)('report'), ($this->ok)())->assertCreated();
    $this->postJson(($this->url)('report'), ($this->ok)())->assertStatus(423);
    $this->putJson(($this->url)('report-draft'), ($this->ok)())->assertStatus(423);

    $r = MeetingReport::query()->firstOrFail();
    $r->forceFill(['status' => ReportStatus::NeedsRevision])->save();
    MeetingReportReview::query()->create(['meeting_report_id' => $r->id, 'reviewer_id' => auth()->id() ?? User::query()->first()->id, 'decision' => 'needs_revision', 'results' => [], 'note' => 'Absensi belum lengkap', 'report_version' => 1, 'criteria_version' => 'x', 'reviewed_at' => now()]);
    $this->getJson(($this->url)('report-draft'))->assertOk()->assertJsonPath('data.latest.note', 'Absensi belum lengkap')->assertJsonPath('data.editable', true);
    $this->postJson(($this->url)('report'), ['material' => 'Revisi'] + ($this->ok)())->assertCreated()->assertJsonPath('data.version', 2);
    expect($this->getJson(($this->url)('reports'))->assertOk()->json('data'))->toHaveCount(2);
});

it('AC-TN-07.1: laporan rekan terlihat baca saja', function () {
    MeetingTutor::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor2']->id, 'position' => 2, 'is_valid_assignment' => true]);
    ($this->atEnd)();
    tt23As($this->otherUser);
    $this->postJson(($this->url)('report'), ['material' => 'Materi rekan'] + ($this->ok)())->assertCreated();
    tt23As($this->user);
    $this->getJson(($this->url)('report-draft'))->assertOk()->assertJsonPath('data.peers.0.material', 'Materi rekan');
    expect(MeetingReport::query()->where('tutor_id', $this->world['tutor']->id)->count())->toBe(0);
});

it('Terlaksana masuk hitungan target program (AC-AD-03.4)', function () {
    $schedule = $this->meeting->schedule;
    $agreement = $schedule->agreement;
    $before = ProgramTargets::forSchool($this->meeting->school, $schedule->academic_year, $schedule->semester);
    expect($before['rows'][0]['completed'])->toBe(0);
    tt23As($this->user);
    ($this->atEnd)();
    $this->postJson(($this->url)('report'), ($this->ok)())->assertCreated();

    $after = ProgramTargets::forSchool($this->meeting->school, $schedule->academic_year, $schedule->semester);
    expect(collect($after['rows'])->sum('completed'))->toBe(1);
});

it('halaman laporan tampil dan memuat formulir', function () {
    tt23As($this->user);
    ($this->atEnd)();
    $this->withHeaders($this->html)->get('/tentor/jadwal/'.$this->meeting->id.'/laporan')->assertOk()->assertSee('Kirim laporan')->assertSee('Kehadiran siswa');
    $this->withHeaders($this->html)->get('/tentor/jadwal/'.$this->meeting->id)->assertOk()->assertSee('Buka laporan Pertemuan');
});

it('tentor lain 404', function () {
    ($this->atEnd)();
    tt23As($this->otherUser);
    $this->getJson(($this->url)('report-draft'))->assertNotFound();
    $this->putJson(($this->url)('report-draft'), ($this->ok)())->assertNotFound();
    $this->postJson(($this->url)('report'), ($this->ok)())->assertNotFound();
    $this->getJson(($this->url)('reports'))->assertNotFound();
    $this->withHeaders($this->html)->get('/tentor/jadwal/'.$this->meeting->id.'/laporan')->assertNotFound();
});

it('matriks akses: peran lain 403', function (Role $r) {
    foreach ([['getJson', 'report-draft'], ['putJson', 'report-draft'], ['postJson', 'report'], ['getJson', 'reports']] as [$m, $p]) {
        actingAsRole($r);
        $this->{$m}(($this->url)($p), ($this->ok)())->assertForbidden();
    }
    actingAsRole($r);
    $this->withHeaders($this->html)->get('/tentor/jadwal/'.$this->meeting->id.'/laporan')->assertForbidden();
})->with(rolesExcept(Role::Tentor));

it('tamu ditolak', function () {
    $this->getJson(($this->url)('report-draft'))->assertUnauthorized();
    $this->postJson(($this->url)('report'), ($this->ok)())->assertUnauthorized();
});
