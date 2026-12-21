<?php

use App\Domain\Administration\DocumentReviews;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\DocumentObligation;
use App\Models\DocumentSubmission;
use App\Models\NonEffectiveDate;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function tt41As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

function tt41Pdf(string $name = 'prosem.pdf', int $kb = 20): UploadedFile
{
    return UploadedFile::fake()->create($name, $kb, 'application/pdf');
}

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    Storage::fake();
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'evidence_file_rule']);
    $this->world = scheduleWorld();
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->o = DocumentObligation::query()->whereHas('type', fn ($q) => $q->where('code', 'prosem'))->firstOrFail();
    $this->tutor = Tutor::query()->findOrFail($this->o->tutor_id);
    $this->user = tutorAccount($this->tutor);
    $this->other = tutorAccount(Tutor::factory()->create(['name' => 'Candra Wijaya']));
    $this->url = "/api/v1/tentor/document-obligations/{$this->o->id}/submissions";
    tt41As($this->user);
});

it('AC-TN-05.1: daftar hanya kewajiban aktif milik sendiri dengan jenis, periode, cakupan, tenggat, status', function () {
    $rows = $this->getJson('/api/v1/tentor/document-obligations')->assertOk()->json('data');
    expect($rows)->not->toBeEmpty()->and($rows[0])->toHaveKeys(['type', 'academic_year', 'school', 'due_date', 'status_label', 'accepted_extensions'])
        ->and(collect($rows)->pluck('id'))->toContain($this->o->id);
    tt41As($this->other);
    expect($this->getJson('/api/v1/tentor/document-obligations')->assertOk()->json('data'))->toBe([]);
});

it('AC-TN-05.2: berkas salah jenis atau terlalu besar ditolak dan status tetap', function () {
    $this->postJson($this->url, ['file' => UploadedFile::fake()->create('x.exe', 10)])->assertStatus(422);
    $this->postJson($this->url, ['file' => tt41Pdf('besar.pdf', 6 * 1024)])->assertStatus(422);
    $this->postJson($this->url)->assertStatus(422);
    expect(DocumentSubmission::query()->count())->toBe(0);
    $this->getJson('/api/v1/tentor/document-obligations')->assertOk();
    expect(collect($this->getJson('/api/v1/tentor/document-obligations')->json('data'))->firstWhere('id', $this->o->id)['status'])->toBe('none');
});

it('AC-TN-05.3: unggahan diterima menunggu pemeriksaan dengan nomor versi', function () {
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertCreated()->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.latest_version', 1);
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertCreated()->assertJsonPath('data.latest_version', 2);
});

it('AC-TN-05.4: perbaikan memperlihatkan catatan Admin dan menjadi versi baru pada kewajiban yang sama', function () {
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertCreated();
    $s = DocumentSubmission::query()->firstOrFail();
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $res = collect($this->o->type->criteria)->map(fn ($c) => ['criterion' => $c, 'met' => false])->all();
    DocumentReviews::decide($s, $res, 'Lengkapi halaman 2');
    tt41As($this->user);
    $row = collect($this->getJson('/api/v1/tentor/document-obligations')->json('data'))->firstWhere('id', $this->o->id);
    expect($row['status'])->toBe('rejected')->and($row['note'])->toBe('Lengkapi halaman 2');
    $this->postJson($this->url, ['file' => tt41Pdf('perbaikan.pdf')])->assertCreated()->assertJsonPath('data.latest_version', 2)->assertJsonPath('data.status', 'submitted');
    expect(DocumentSubmission::query()->where('document_obligation_id', $this->o->id)->count())->toBe(2);
});

it('AC-TN-05.5: versi baru sebelum diperiksa menggantikan versi lama; antrean hanya versi terbaru', function () {
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertCreated();
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertCreated();
    expect(DocumentSubmission::query()->where('version', 1)->first()->status)->toBe(SubmissionStatus::Superseded)
        ->and(DocumentSubmission::query()->where('version', 2)->first()->status)->toBe(SubmissionStatus::Submitted);
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $q = $this->getJson('/api/v1/document-reviews')->assertOk()->json('data');
    expect(collect($q)->where('version', 1))->toBeEmpty()->and(collect($q)->where('version', 2))->toHaveCount(1);
});

it('dokumen terverifikasi tidak dapat diunggah ulang', function () {
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertCreated();
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    DocumentReviews::decide(DocumentSubmission::query()->firstOrFail(), collect($this->o->type->criteria)->map(fn ($c) => ['criterion' => $c, 'met' => true])->all(), null);
    tt41As($this->user);
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertStatus(409)->assertJsonPath('code', 'ALREADY_VERIFIED');
});

it('AC-TN-05.6: Kalender Akademik dari tentor tidak mengubah tanggal tidak efektif', function () {
    $cal = DocumentObligation::query()->whereHas('type', fn ($q) => $q->where('code', 'calendar'))->first();
    $before = NonEffectiveDate::query()->count();
    if ($cal) {
        $user = tutorAccount(Tutor::query()->findOrFail($cal->tutor_id));
        tt41As($user);
        $this->postJson("/api/v1/tentor/document-obligations/{$cal->id}/submissions", ['file' => tt41Pdf('kalender.pdf')])->assertCreated();
    }
    expect(NonEffectiveDate::query()->count())->toBe($before);
});

it('matriks akses: tentor lain 404, peran lain 403, tamu 401; halaman', function () {
    tt41As($this->other);
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertNotFound();
    tt41As($this->user);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/tentor/dokumen')->assertOk()->assertSee('Dokumen administrasi');
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertForbidden();
    $this->getJson('/api/v1/tentor/document-obligations')->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertUnauthorized();
    $this->getJson('/api/v1/tentor/document-obligations')->assertUnauthorized();
});

it('halaman dokumen: semester berbahasa Indonesia dan hitungan Belum/Sudah berubah setelah unggah', function () {
    $this->withoutVite();
    $html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $total = DocumentObligation::query()->where('tutor_id', $this->tutor->id)->count();
    $page = $this->withHeaders($html)->get('/tentor/dokumen')->assertOk()->assertDontSee('· Odd')->assertDontSee('· Even')->assertSee("Belum ({$total})", false)->assertSee('Sudah (0)', false);
    $this->postJson($this->url, ['file' => tt41Pdf()])->assertCreated();
    $this->withHeaders($html)->get('/tentor/dokumen')->assertOk()->assertSee('Belum ('.($total - 1).')', false)->assertSee('Sudah (1)', false)->assertSee('Berkas berhasil dikirim', false);
});
