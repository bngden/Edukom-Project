<?php

use App\Domain\Administration\AssessmentActivities;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AssessmentActivity;
use App\Models\AssessmentEntry;
use App\Models\AssessmentEntryChange;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\MeetingTutor;
use App\Models\Student;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'meeting_report_deadline_hours']);
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->orderBy('starts_at')->firstOrFail();
    $this->students = Student::factory()->count(2)->create();
    foreach ($this->students as $s) {
        GroupMembership::query()->create(['learning_group_id' => $this->meeting->learning_group_id, 'student_id' => $s->id, 'effective_from' => '2020-01-01']);
    }
    $this->students = AssessmentActivities::targetStudents($this->meeting)->values();
    $this->activity = AssessmentActivities::create(['name' => 'Proyek', 'school_id' => $this->world['school']->id, 'program_id' => $this->world['program']->id, 'kind' => 'both', 'is_required' => false, 'meeting_ids' => [$this->meeting->id]]);
    $this->user = tutorAccount($this->world['tutor']);
    $this->otherUser = tutorAccount($this->world['tutor2']);
    $this->url = fn (string $p = '') => '/api/v1/tentor/meetings/'.$this->meeting->id.'/assessments'.$p;
    $this->body = fn (array $rows, array $extra = []) => ['activity_id' => $this->activity->id, 'entries' => $rows] + $extra;
    $this->sid = fn (int $i) => $this->students[$i]->id;
    auth()->forgetGuards();
});

function tt24As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

function tt24Report(ReportStatus $status): MeetingReport
{
    return MeetingReport::query()->create(['meeting_id' => test()->meeting->id, 'tutor_id' => test()->world['tutor']->id, 'version' => 1, 'status' => $status, 'snapshot' => [], 'submitted_at' => now()]);
}

it('AC-TN-06.1/06.2: kegiatan dan siswa sasaran tampil; nilai kosong dibedakan dari 0', function () {
    tt24As($this->user);
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 0], ['student_id' => ($this->sid)(1), 'score' => null]]))->assertOk();
    $r = $this->getJson(($this->url)())->assertOk()->assertJsonPath('data.activities.0.name', 'Proyek');
    $rows = collect($r->json('data.activities.0.students'));
    expect($rows)->toHaveCount($this->students->count())->and($rows->firstWhere('student_id', ($this->sid)(0))['score'])->toBe(0)->and($rows->firstWhere('student_id', ($this->sid)(0))['score_label'])->toBe('0')
        ->and($rows->firstWhere('student_id', ($this->sid)(1))['score'])->toBeNull()->and($rows->firstWhere('student_id', ($this->sid)(1))['score_label'])->toBe('Belum dinilai');
});

it('AC-TN-06.1: siswa bukan sasaran dan kegiatan asing ditolak', function () {
    tt24As($this->user);
    $x = Student::factory()->create();
    $this->putJson(($this->url)(), ($this->body)([['student_id' => $x->id, 'score' => 80]]))->assertStatus(422);
    $this->putJson(($this->url)(), ['activity_id' => 999999, 'entries' => [['student_id' => ($this->sid)(0), 'score' => 80]]])->assertStatus(422);
    expect(AssessmentEntry::query()->count())->toBe(0);
});

it('AC-TN-06.3: nilai di luar rentang 422', function () {
    tt24As($this->user);
    foreach ([101, -1] as $bad) {
        $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => $bad]]))->assertStatus(422);
    }
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 100]]))->assertOk();
});

it('AC-TN-06.4: dua tentor mencatat terpisah', function () {
    MeetingTutor::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor2']->id, 'position' => 2, 'is_valid_assignment' => true]);
    tt24As($this->user);
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 70]]))->assertOk();
    tt24As($this->otherUser);
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 90]]))->assertOk();
    expect(AssessmentEntry::query()->count())->toBe(2)
        ->and(AssessmentEntry::query()->where('tutor_id', $this->world['tutor']->id)->value('score'))->toBe(70);
    expect($this->getJson(($this->url)())->json('data.activities.0.students.0.score'))->toBe(90);
});

it('AC-TN-06.5: setelah kirim wajib alasan dan tercatat; setelah terverifikasi 409', function () {
    tt24As($this->user);
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 70]]))->assertOk();
    tt24Report(ReportStatus::Submitted);
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 75]]))->assertStatus(422);
    expect(AssessmentEntry::query()->value('score'))->toBe(70);
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 75]], ['reason' => 'Salah ketik']))->assertOk();
    $c = AssessmentEntryChange::query()->latest('id')->first();
    expect(AssessmentEntry::query()->value('score'))->toBe(75)->and($c->reason)->toBe('Salah ketik')->and($c->before['score'])->toBe(70)->and($c->after['score'])->toBe(75);

    MeetingReport::query()->update(['status' => ReportStatus::Verified]);
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 80]], ['reason' => 'Coba']))->assertStatus(409)->assertJsonPath('code', 'REPORT_LOCKED');
    expect(AssessmentEntry::query()->value('score'))->toBe(75);
});

it('portofolio: unggah, unduh, jenis ditolak, terpisah per tentor', function () {
    tt24As($this->user);
    $u = ($this->url)('/'.$this->activity->id.'/students/'.($this->sid)(0).'/portfolio');
    $this->post($u, ['file' => UploadedFile::fake()->create('karya.exe', 10)], spaHeaders())->assertStatus(422);
    $this->post($u, ['file' => UploadedFile::fake()->create('karya.pdf', 100, 'application/pdf')], spaHeaders())->assertCreated()->assertJsonPath('data.activities.0.students.0.has_portfolio', true);
    $this->get($u)->assertOk();
    tt24As($this->otherUser);
    $this->get($u)->assertNotFound();
});

it('kegiatan wajib dihitung per tentor pada laporan', function () {
    $req = AssessmentActivities::create(['name' => 'Wajib', 'school_id' => $this->world['school']->id, 'program_id' => $this->world['program']->id, 'kind' => 'score', 'is_required' => true, 'meeting_ids' => [$this->meeting->id]]);
    MeetingTutor::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor2']->id, 'position' => 2, 'is_valid_assignment' => true]);
    foreach ($this->students as $s) {
        AssessmentEntry::query()->create(['assessment_activity_id' => $req->id, 'meeting_id' => $this->meeting->id, 'student_id' => $s->id, 'tutor_id' => $this->world['tutor']->id, 'score' => 80]);
    }
    expect(AssessmentActivities::missingRequired($this->meeting, $this->world['tutor']->id))->toBe([])
        ->and(AssessmentActivities::missingRequired($this->meeting, $this->world['tutor2']->id))->not->toBe([]);
});

it('tentor lain 404', function () {
    tt24As($this->otherUser);
    $this->getJson(($this->url)())->assertNotFound();
    $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 80]]))->assertNotFound();
});

it('matriks akses: peran lain 403, tamu 401', function (Role $r) {
    foreach ([['getJson', ''], ['putJson', '']] as [$m, $p]) {
        actingAsRole($r);
        $this->{$m}(($this->url)($p), ($this->body)([]))->assertForbidden();
    }
})->with(rolesExcept(Role::Tentor));

it('tamu ditolak', function () {
    $this->getJson(($this->url)())->assertUnauthorized();
    $this->putJson(($this->url)(), ($this->body)([]))->assertUnauthorized();
});

it('halaman laporan memuat bagian nilai', function () {
    tt24As($this->user);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/tentor/jadwal/'.$this->meeting->id.'/laporan')->assertOk()->assertSee('Nilai dan portofolio')->assertSee('Proyek')->assertSee('Belum dinilai');
});

it('siswa izin/sakit/alpa tidak wajib dinilai pada pengiriman laporan', function () {
    AssessmentActivities::create(['name' => 'Wajib', 'school_id' => $this->world['school']->id, 'program_id' => $this->world['program']->id, 'kind' => 'score', 'is_required' => true, 'meeting_ids' => [$this->meeting->id]]);
    $present = ($this->sid)(0);
    $absent = ($this->sid)(1);
    $n = $this->students->count();
    expect(AssessmentActivities::missingRequired($this->meeting, $this->world['tutor']->id)[0]['missing_students'])->toBe($n)
        ->and(AssessmentActivities::missingRequired($this->meeting, $this->world['tutor']->id, [$absent])[0]['missing_students'])->toBe($n - 1);
    tt24As($this->user);
    $this->travelTo($this->meeting->date->toDateString().' '.substr((string) $this->meeting->ends_at, 0, 5).':01');
    $others = $this->students->pluck('id')->reject(fn ($id) => $id === $absent)->values();
    $attendance = $others->mapWithKeys(fn ($id) => [(string) $id => 'present'])->all() + [(string) $absent => 'sick'];
    $payload = ['result' => 'held', 'attendance' => $attendance, 'material' => 'M', 'journal' => 'J'];
    $this->postJson('/api/v1/tentor/meetings/'.$this->meeting->id.'/report', $payload)->assertStatus(422)->assertJsonPath('errors.assessment.0', 'Wajib ('.$others->count().' siswa belum dinilai)');
    $this->putJson(($this->url)(), ['activity_id' => AssessmentActivity::query()->where('name', 'Wajib')->value('id'), 'entries' => $others->map(fn ($id) => ['student_id' => $id, 'score' => 90])->all()])->assertOk();
    $this->postJson('/api/v1/tentor/meetings/'.$this->meeting->id.'/report', $payload)->assertCreated();
});

it('nilai di luar rentang ditandai per baris dan tidak ada yang tersimpan', function () {
    tt24As($this->user);
    $r = $this->putJson(($this->url)(), ($this->body)([['student_id' => ($this->sid)(0), 'score' => 80], ['student_id' => ($this->sid)(1), 'score' => 105]]))->assertStatus(422);
    expect($r->json('errors'))->toHaveKey('entries.1.score')->not->toHaveKey('entries.0.score')
        ->and($r->json('errors')['entries.1.score'][0])->toContain('0–100')
        ->and(AssessmentEntry::query()->count())->toBe(0);
});

it('halaman laporan memuat peringatan nilai hanya untuk siswa hadir dan tanpa siswa tidak hadir', function () {
    $this->withoutVite();
    AssessmentActivities::create(['name' => 'Wajib', 'school_id' => $this->world['school']->id, 'program_id' => $this->world['program']->id, 'kind' => 'score', 'is_required' => true, 'meeting_ids' => [$this->meeting->id]]);
    $n = $this->students->count();
    \App\Models\MeetingReportDraft::query()->create(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->world['tutor']->id, 'content' => ['attendance' => [(string) ($this->sid)(1) => 'absent']], 'saved_at' => now()]);
    tt24As($this->user);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/tentor/jadwal/'.$this->meeting->id.'/laporan')->assertOk()
        ->assertSee(($n - 1).' siswa hadir belum dinilai', false)->assertSee('id="missing-box"', false)->assertSee('score-err', false);
});
