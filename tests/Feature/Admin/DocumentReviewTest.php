<?php

use App\Domain\Administration\DocumentReviews;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\AuditLog;
use App\Models\DocumentObligation;
use App\Models\DocumentReview;
use App\Models\DocumentSubmission;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    Storage::fake();
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
});

function obligationOf(string $code): DocumentObligation
{
    return DocumentObligation::query()->whereHas('type', fn ($q) => $q->where('code', $code))->firstOrFail();
}

function upload(string $code = 'prosem'): DocumentSubmission
{
    $o = obligationOf($code);
    Storage::put("docs/{$code}.pdf", '%PDF-1.4 x');

    return DocumentReviews::submit($o, "docs/{$code}.pdf", "{$code}.pdf");
}

function allMet(DocumentSubmission $s, bool $met = true): array
{
    return collect($s->obligation->type->criteria)->map(fn ($c) => ['criterion' => $c, 'met' => $met])->all();
}

it('hanya admin yang dapat memverifikasi dokumen', function (Role $role, int $status) {
    $s = upload();
    actingAsRole($role);
    test()->getJson('/api/v1/document-reviews')->assertStatus($status);
    test()->getJson("/api/v1/document-reviews/{$s->id}/file")->assertStatus($status);
    test()->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => allMet($s)])->assertStatus($status);
})->with([
    [Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403],
]);

it('menampilkan antrean terlama dahulu dengan versi terbaru saja', function () {
    $a = upload('prosem');
    $this->travelTo('2026-11-25 11:00:00');
    $b = upload('syllabus');
    $this->travelTo('2026-11-25 12:00:00');
    $v2 = upload('prosem');
    $r = $this->getJson('/api/v1/document-reviews')->assertOk()->assertJsonCount(2, 'data');
    expect($r->json('data.0.id'))->toBe($b->id)->and($r->json('data.1.id'))->toBe($v2->id)->and($r->json('data.1.version'))->toBe(2);
    expect($a->fresh()->version)->toBe(1);
    $r->assertJsonPath('data.0.obligation.tutor', 'Rizky Pratama')->assertJsonPath('data.0.obligation.type', 'Silabus');
});

it('menetapkan terverifikasi bila semua kriteria terpenuhi dan menyimpan jejaknya', function () {
    Notification::fake();
    $s = upload('prosem');
    $r = $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => allMet($s)])->assertOk()->assertJsonPath('data.status', 'verified');
    $review = DocumentReview::query()->first();
    expect($review->reviewer_id)->toBe($this->admin->id)->and($review->submission_version)->toBe(1)->and($review->criteria_version)->not->toBeEmpty()
        ->and($review->results)->toHaveCount(count($s->obligation->type->criteria))->and($review->decision)->toBe('verified');
    $r->assertJsonPath('data.review.reviewer', $this->admin->name);
    expect(AuditLog::query()->where('action', 'document_submission.reviewed')->count())->toBe(1);
});

it('menolak verifikasi bila ada kriteria tidak terpenuhi dan mewajibkan catatan', function () {
    $s = upload('module');
    $results = allMet($s);
    $results[0]['met'] = false;
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => $results])->assertStatus(422);
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => $results, 'note' => 'Modul tidak dapat dibuka'])->assertOk()
        ->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.note', 'Modul tidak dapat dibuka')->assertJsonPath('data.review.decision', 'needs_revision');
});

it('menolak hasil yang tidak mencakup seluruh kriteria', function () {
    $s = upload('module');
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => [['criterion' => 'Lain', 'met' => true]]])->assertStatus(422);
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => array_slice(allMet($s), 0, 1)])->assertStatus(422);
});

it('hanya versi terbaru yang dapat diperiksa dan keputusan tidak menular antarversi', function () {
    $v1 = upload('prosem');
    $v2 = upload('prosem');
    $this->postJson("/api/v1/document-reviews/{$v1->id}/decision", ['results' => allMet($v1)])->assertStatus(409)->assertJsonPath('code', 'NOT_LATEST_VERSION');
    $this->postJson("/api/v1/document-reviews/{$v2->id}/decision", ['results' => allMet($v2, false), 'note' => 'Perbaiki'])->assertOk();
    expect($v1->fresh()->status)->toBe(SubmissionStatus::Superseded)->and($v2->fresh()->status)->toBe(SubmissionStatus::Rejected);
    $v3 = upload('prosem');
    expect($v3->version)->toBe(3)->and($v3->status)->toBe(SubmissionStatus::Submitted);
});

it('keputusan pertama yang berlaku bila diputuskan dua kali', function () {
    $s = upload('prosem');
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => allMet($s)])->assertOk();
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => allMet($s, false), 'note' => 'x'])->assertStatus(409)->assertJsonPath('code', 'ALREADY_REVIEWED');
    expect(DocumentReview::query()->count())->toBe(1)->and($s->fresh()->status)->toBe(SubmissionStatus::Verified);
});

it('mengingatkan admin mencatat tanggal tidak efektif setelah kalender terverifikasi', function () {
    Notification::fake();
    User::factory()->create(['role' => Role::Admin]);
    $s = upload('calendar');
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => allMet($s)])->assertOk();
    Notification::assertSentTo($this->admin, EdukomNotification::class);
});

it('tidak mengingatkan untuk dokumen selain kalender akademik', function () {
    Notification::fake();
    $s = upload('prosem');
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => allMet($s)])->assertOk();
    Notification::assertNothingSent();
});

it('menolak keputusan atas kewajiban yang dibatalkan', function () {
    $s = upload('prosem');
    $this->postJson('/api/v1/document-obligations/'.$s->document_obligation_id.'/cancel', ['reason' => 'Diganti'])->assertOk();
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => allMet($s)])->assertStatus(409);
});

it('keputusan memengaruhi kelengkapan administrasi', function () {
    $s = upload('prosem');
    $this->postJson("/api/v1/document-reviews/{$s->id}/decision", ['results' => allMet($s)])->assertOk();
    $r = $this->getJson('/api/v1/administration-completeness?academic_year=2026/2027&semester=odd')->assertOk();
    expect($r->json('data.0.verified'))->toBe(1);
});

it('mengunduh berkas dan menampilkan halaman', function () {
    $s = upload('prosem');
    $this->get("/api/v1/document-reviews/{$s->id}/file")->assertOk();
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/admin/verifikasi-dokumen')->assertOk()->assertSee('PROSEM')->assertSee('Rizky Pratama')->assertSee('Simpan keputusan');
});

it('menyimpan keputusan dari halaman', function () {
    $s = upload('prosem');
    $met = collect($s->obligation->type->criteria)->mapWithKeys(fn ($c, $i) => [$i => '1'])->all();
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->post("/admin/verifikasi-dokumen/{$s->id}/keputusan", ['met' => $met])->assertRedirect();
    expect($s->fresh()->status)->toBe(SubmissionStatus::Verified);
});
