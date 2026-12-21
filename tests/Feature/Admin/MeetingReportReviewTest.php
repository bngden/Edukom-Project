<?php

use App\Domain\Reporting\MeetingReportReviews;
use App\Enums\NotHeldCategory;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Meeting;
use App\Models\MeetingNotHeld;
use App\Models\MeetingReport;
use App\Models\MeetingReportReview;
use App\Models\MeetingTutor;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'meeting_report_deadline_hours']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->meeting = Meeting::query()->orderBy('date')->first();
    $this->mt = MeetingTutor::query()->where('meeting_id', $this->meeting->id)->where('is_valid_assignment', true)->with('tutor')->first();
});

function sendReport(int $times = 1): MeetingReport
{
    $r = null;
    for ($i = 0; $i < $times; $i++) {
        $r = MeetingReportReviews::submit(test()->meeting, test()->mt->tutor, ['summary' => 'Belajar dasar TIK', 'attendance' => ['hadir' => 3]]);
    }

    return $r;
}

function criteriaResults(bool $met = true): array
{
    return collect(MeetingReportReviews::CRITERIA)->map(fn ($c) => ['criterion' => $c, 'met' => $met])->all();
}

it('hanya admin yang dapat memeriksa laporan', function (Role $role, int $status) {
    $r = sendReport();
    actingAsRole($role);
    test()->getJson('/api/v1/meeting-reports')->assertStatus($status);
    test()->getJson("/api/v1/meeting-reports/{$r->id}")->assertStatus($status);
    test()->getJson('/api/v1/meeting-reports/overdue')->assertStatus($status);
    test()->postJson("/api/v1/meeting-reports/{$r->id}/decision", ['results' => criteriaResults()])->assertStatus($status);
})->with([
    [Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403],
]);

it('menampilkan isi laporan saat dikirim beserta perbedaannya dengan data saat ini', function () {
    $r = sendReport();
    $this->meeting->forceFill(['date' => $this->meeting->date->addDay()->toDateString()])->save();
    $res = $this->getJson("/api/v1/meeting-reports/{$r->id}")->assertOk()->assertJsonPath('data.snapshot.summary', 'Belajar dasar TIK');
    expect($res->json('data.differences.0'))->toContain('Tanggal saat dikirim');
    expect($r->fresh()->snapshot['summary'])->toBe('Belajar dasar TIK');
});

it('memeriksa laporan tiap tentor secara terpisah', function () {
    $other = MeetingTutor::query()->where('meeting_id', $this->meeting->id)->where('tutor_id', '!=', $this->mt->tutor_id)->first();
    $a = sendReport();
    $b = $other ? MeetingReportReviews::submit($this->meeting, $other->tutor, ['summary' => 'Pendamping']) : MeetingReportReviews::submit($this->meeting, Tutor::query()->where('id', '!=', $this->mt->tutor_id)->firstOrFail(), ['summary' => 'Pendamping']);
    $this->postJson("/api/v1/meeting-reports/{$a->id}/decision", ['results' => criteriaResults()])->assertOk();
    expect($b->fresh()->status)->toBe(ReportStatus::Submitted);
    $this->getJson('/api/v1/meeting-reports')->assertOk()->assertJsonCount(1, 'data');
});

it('menetapkan terverifikasi atau perlu perbaikan dengan catatan wajib', function () {
    $r = sendReport();
    $bad = criteriaResults();
    $bad[2]['met'] = false;
    $this->postJson("/api/v1/meeting-reports/{$r->id}/decision", ['results' => $bad])->assertStatus(422);
    $this->postJson("/api/v1/meeting-reports/{$r->id}/decision", ['results' => array_slice($bad, 0, 2)])->assertStatus(422);
    $this->postJson("/api/v1/meeting-reports/{$r->id}/decision", ['results' => $bad, 'note' => 'Absensi belum lengkap'])->assertOk()
        ->assertJsonPath('data.status', 'needs_revision')->assertJsonPath('data.review.note', 'Absensi belum lengkap');
    $v2 = sendReport();
    expect($v2->version)->toBe(2);
    $this->postJson("/api/v1/meeting-reports/{$v2->id}/decision", ['results' => criteriaResults()])->assertOk()->assertJsonPath('data.status', 'verified');
});

it('laporan terverifikasi tidak dapat diubah admin', function () {
    $r = sendReport();
    $this->postJson("/api/v1/meeting-reports/{$r->id}/decision", ['results' => criteriaResults()])->assertOk();
    $this->postJson("/api/v1/meeting-reports/{$r->id}/decision", ['results' => criteriaResults(false), 'note' => 'x'])->assertStatus(409)->assertJsonPath('code', 'REPORT_LOCKED');
    expect($r->fresh()->status)->toBe(ReportStatus::Verified);
});

it('keputusan pertama yang berlaku dan versi lama ditolak', function () {
    $v1 = sendReport();
    $this->postJson("/api/v1/meeting-reports/{$v1->id}/decision", ['results' => criteriaResults(false), 'note' => 'Perbaiki'])->assertOk();
    $this->postJson("/api/v1/meeting-reports/{$v1->id}/decision", ['results' => criteriaResults()])->assertStatus(409)->assertJsonPath('code', 'ALREADY_REVIEWED');
    $v2 = sendReport();
    $this->postJson("/api/v1/meeting-reports/{$v1->id}/decision", ['results' => criteriaResults()])->assertStatus(409)->assertJsonPath('code', 'NOT_LATEST_VERSION');
    expect(MeetingReportReview::query()->count())->toBe(1)->and($v2->fresh()->status)->toBe(ReportStatus::Submitted);
});

it('menyimpan jejak keputusan lengkap', function () {
    $r = sendReport();
    $this->postJson("/api/v1/meeting-reports/{$r->id}/decision", ['results' => criteriaResults()])->assertOk();
    $rev = MeetingReportReview::query()->first();
    expect($rev->reviewer_id)->toBe($this->admin->id)->and($rev->report_version)->toBe(1)->and($rev->criteria_version)->toBe(MeetingReportReviews::criteriaVersion())
        ->and($rev->results)->toHaveCount(count(MeetingReportReviews::CRITERIA))->and($rev->reviewed_at)->not->toBeNull();
    expect(AuditLog::query()->where('action', 'meeting_report.reviewed')->count())->toBe(1);
});

it('verifikasi tidak mengubah presensi atau status pertemuan', function () {
    $before = $this->meeting->fresh()->only(['status', 'date']);
    $r = sendReport();
    $this->postJson("/api/v1/meeting-reports/{$r->id}/decision", ['results' => criteriaResults()])->assertOk();
    expect($this->meeting->fresh()->only(['status', 'date']))->toEqual($before);
});

it('mencatat tidak terlaksana hanya setelah tenggat dan tanpa laporan', function () {
    $body = ['meeting_id' => $this->meeting->id, 'tutor_id' => $this->mt->tutor_id, 'category' => 'tutor_absent', 'reason' => 'Tentor sakit'];
    $this->getJson('/api/v1/meeting-reports/overdue')->assertOk()->assertJsonCount(0, 'data');
    $this->postJson('/api/v1/meeting-reports/not-held', $body)->assertStatus(409)->assertJsonPath('code', 'REPORT_NOT_OVERDUE');

    $this->travelTo($this->meeting->date->addDays(4)->setTime(12, 0));
    $this->getJson('/api/v1/meeting-reports/overdue')->assertOk()->assertJsonFragment(['meeting_id' => $this->meeting->id]);
    $this->postJson('/api/v1/meeting-reports/not-held', array_merge($body, ['reason' => '  ']))->assertStatus(422);
    $this->postJson('/api/v1/meeting-reports/not-held', $body)->assertCreated()->assertJsonPath('data.category_label', NotHeldCategory::TutorAbsent->label());
    expect(MeetingNotHeld::query()->count())->toBe(1)->and(AuditLog::query()->where('action', 'meeting_report.not_held')->count())->toBe(1);
    $this->getJson('/api/v1/meeting-reports/overdue')->assertOk()->assertJsonMissing(['meeting_id' => $this->meeting->id, 'tutor_id' => $this->mt->tutor_id]);
});

it('tidak mencatat tidak terlaksana bila laporan sudah dikirim', function () {
    sendReport();
    $this->travelTo($this->meeting->date->addDays(4)->setTime(12, 0));
    $this->postJson('/api/v1/meeting-reports/not-held', ['meeting_id' => $this->meeting->id, 'tutor_id' => $this->mt->tutor_id, 'category' => 'other', 'reason' => 'x'])->assertStatus(409);
});

it('menampilkan halaman dan menyimpan keputusan dari halaman', function () {
    $r = sendReport();
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get('/admin/verifikasi-laporan')->assertOk()->assertSee('Belum')->assertSee('Simpan keputusan');
    $met = collect(MeetingReportReviews::CRITERIA)->mapWithKeys(fn ($c, $i) => [$i => '1'])->all();
    $this->withHeaders($h)->post("/admin/verifikasi-laporan/{$r->id}/keputusan", ['met' => $met])->assertRedirect();
    expect($r->fresh()->status)->toBe(ReportStatus::Verified);
});

it('REV-4 halaman verifikasi menampilkan isi laporan: kehadiran, materi, jurnal, nilai, portofolio', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    $siswa = \App\Models\Student::query()->create(['name' => 'Budi Santoso', 'normalized_name' => 'budi santoso']);
    $act = \App\Models\AssessmentActivity::query()->create(['name' => 'Proyek Scratch', 'school_id' => $this->meeting->school_id, 'program_id' => $this->meeting->program_id, 'kind' => 'both']);
    \App\Models\AssessmentEntry::query()->create(['assessment_activity_id' => $act->id, 'meeting_id' => $this->meeting->id, 'student_id' => $siswa->id, 'tutor_id' => $this->mt->tutor_id, 'score' => 88, 'portfolio_name' => 'proyek-budi.pdf']);
    MeetingReportReviews::submit($this->meeting, $this->mt->tutor, ['result' => 'held', 'attendance' => [(string) $siswa->id => 'present'], 'material' => 'Pengenalan blok Scratch', 'journal' => 'Siswa antusias']);

    $this->get('/admin/verifikasi-laporan')->assertOk()
        ->assertSee('Isi laporan tentor')->assertSee('Terlaksana')->assertSee('Budi Santoso — Hadir')
        ->assertSee('Pengenalan blok Scratch')->assertSee('Siswa antusias')->assertSee('Proyek Scratch')->assertSee('nilai 88')->assertSee('proyek-budi.pdf');
});

it('REV-5 pilihan kategori tidak terlaksana kosong dulu dan wajib dipilih', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    $this->travelTo('2026-12-30 10:00:00');
    $this->get('/admin/verifikasi-laporan')->assertOk()->assertSee('Pilih kategori…')->assertDontSee('value="tutor_absent" selected', false);
    $this->post('/admin/verifikasi-laporan/tidak-terlaksana', ['meeting_id' => $this->meeting->id, 'tutor_id' => $this->mt->tutor_id, 'reason' => 'x'])->assertSessionHasErrors('category');
});
