<?php

use App\Enums\Role;
use App\Models\CurriculumAttachment;
use App\Models\DocumentObligation;
use App\Models\DocumentSubmission;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\Program;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function tt42As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

function tt42Pdf(string $name = 'kurikulum.pdf', int $kb = 20): UploadedFile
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
    $this->tutor = $this->world['tutor'];
    $this->user = tutorAccount($this->tutor);
    $this->other = tutorAccount(Tutor::factory()->create(['name' => 'Candra Wijaya']));
    $m = Meeting::query()->whereIn('id', MeetingTutor::query()->where('tutor_id', $this->tutor->id)->where('is_valid_assignment', true)->pluck('meeting_id'))->firstOrFail();
    tt42As($this->user);
    $this->scope = collect($this->getJson('/api/v1/tentor/curriculum-attachments')->assertOk()->json('data'))->firstWhere('program_id', $m->program_id);
    $this->body = fn (array $o = []) => $o + ['school_id' => $this->scope['school_id'], 'program_id' => $this->scope['program_id'], 'academic_year' => $this->scope['academic_year'], 'file' => tt42Pdf()];
});

it('AC-TN-04.1: daftar hanya program sekolah yang diampu', function () {
    expect($this->scope)->not->toBeNull()->and($this->scope['latest_version'])->toBeNull();
    tt42As($this->other);
    expect($this->getJson('/api/v1/tentor/curriculum-attachments')->assertOk()->json('data'))->toBe([]);
});

it('AC-TN-04.1: program yang tidak diampu ditolak 403', function () {
    $p = Program::factory()->create();
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)(['program_id' => $p->id]))->assertForbidden();
    tt42As($this->other);
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)())->assertForbidden();
    expect(CurriculumAttachment::query()->count())->toBe(0);
});

it('AC-TN-04.2: unggah ulang menjadi versi baru dan versi lama tetap tersimpan', function () {
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)())->assertCreated()->assertJsonPath('data.version', 1);
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)())->assertCreated()->assertJsonPath('data.version', 2);
    expect(CurriculumAttachment::query()->count())->toBe(2);
    $row = collect($this->getJson('/api/v1/tentor/curriculum-attachments')->json('data'))->firstWhere('program_id', $this->scope['program_id']);
    expect($row['latest_version'])->toBe(2)->and($row['versions'])->toHaveCount(2);
});

it('berkas tidak sesuai aturan ditolak 422', function () {
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)(['file' => UploadedFile::fake()->create('x.exe', 10)]))->assertStatus(422);
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)(['file' => tt42Pdf('besar.pdf', 6 * 1024)]))->assertStatus(422);
    expect(CurriculumAttachment::query()->count())->toBe(0);
});

it('AC-TN-04.3: tidak memengaruhi kewajiban dokumen maupun kelengkapan administrasi', function () {
    $ob = DocumentObligation::query()->count();
    $sub = DocumentSubmission::query()->count();
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)())->assertCreated();
    expect(DocumentObligation::query()->count())->toBe($ob)->and(DocumentSubmission::query()->count())->toBe($sub);
});

it('AC-AD-03.6: Admin membuka berkas kurikulum dari halaman program', function () {
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)())->assertCreated();
    $a = CurriculumAttachment::query()->firstOrFail();
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $h = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $this->withHeaders($h)->get('/admin/program/kurikulum/'.$a->id.'/berkas')->assertOk();
    $this->withHeaders($h)->get('/admin/program?sekolah='.$this->scope['school_id'].'&tahun='.urlencode($this->scope['academic_year']))->assertOk()->assertSee('Kurikulum v1');
    auth()->forgetGuards();
    actingAsRole(Role::Tentor);
    $this->withHeaders($h)->get('/admin/program/kurikulum/'.$a->id.'/berkas')->assertForbidden();
});

it('matriks akses dan halaman', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/tentor/kurikulum')->assertOk()->assertSee('Lampiran kurikulum sekolah')->assertSee($this->world['school']->name);
    auth()->forgetGuards();
    actingAsRole(Role::Admin);
    $this->getJson('/api/v1/tentor/curriculum-attachments')->assertForbidden();
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)())->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->getJson('/api/v1/tentor/curriculum-attachments')->assertUnauthorized();
    $this->postJson('/api/v1/tentor/curriculum-attachments', ($this->body)())->assertUnauthorized();
});
