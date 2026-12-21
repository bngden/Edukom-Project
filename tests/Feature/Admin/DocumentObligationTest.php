<?php

use App\Domain\Administration\AdministrationCompleteness;
use App\Domain\Administration\DocumentObligations;
use App\Enums\Role;
use App\Enums\Semester;
use App\Enums\SubmissionStatus;
use App\Models\AuditLog;
use App\Models\DocumentObligation;
use App\Models\DocumentSubmission;
use App\Models\DocumentType;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
});

function publishForDocs(array $w): void
{
    $id = readySchedule($w);
    test()->postJson(scheduleUrl($w, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
}

function submit(DocumentObligation $o, SubmissionStatus $s): DocumentSubmission
{
    return DocumentSubmission::query()->create(['document_obligation_id' => $o->id, 'version' => (int) DocumentSubmission::query()->where('document_obligation_id', $o->id)->max('version') + 1, 'file_path' => 'x.pdf', 'original_name' => 'x.pdf', 'status' => $s, 'submitted_at' => now()]);
}

it('hanya admin yang dapat mengakses kewajiban dokumen', function (Role $role, int $status) {
    actingAsRole($role);
    $type = DocumentType::query()->first();
    test()->getJson('/api/v1/document-types')->assertStatus($status);
    test()->getJson('/api/v1/document-obligations')->assertStatus($status);
    test()->patchJson("/api/v1/document-types/{$type->id}", ['due_days' => 10])->assertStatus($status);
    test()->postJson('/api/v1/document-obligations/sync')->assertStatus($status);
    test()->getJson('/api/v1/administration-completeness?academic_year=2026/2027&semester=odd')->assertStatus($status);
})->with([
    [Role::Admin, 200], [Role::Owner, 403], [Role::Tentor, 403], [Role::Kurir, 403], [Role::Teknisi, 403],
]);

it('menyediakan enam jenis dokumen bawaan', function () {
    $this->getJson('/api/v1/document-types')->assertOk()->assertJsonCount(6, 'data')
        ->assertJsonPath('data.0.code', 'calendar');
});

it('mengubah jenis dokumen dan mencatat audit', function () {
    $type = DocumentType::query()->firstWhere('code', 'prota');
    $this->patchJson("/api/v1/document-types/{$type->id}", ['due_days' => 14, 'accepted_extensions' => ['.PDF', 'docx'], 'criteria' => ['A']])
        ->assertOk()->assertJsonPath('data.due_days', 14)->assertJsonPath('data.accepted_extensions', ['pdf', 'docx']);
    expect(AuditLog::query()->where('action', 'document_type.updated')->count())->toBe(1);
});

it('menolak pengaturan tidak valid', function () {
    $type = DocumentType::query()->first();
    $this->patchJson("/api/v1/document-types/{$type->id}", ['due_days' => 0, 'accepted_extensions' => ['ex!e']])->assertStatus(422);
});

it('membentuk kewajiban dari penugasan sah tanpa menggandakan', function () {
    publishForDocs($this->world);
    $count = DocumentObligation::query()->count();
    // calendar(1) + prota(1) + semester: alokasi, prosem, silabus, modul (4) = 6 untuk satu tentor, satu sekolah, satu program
    expect($count)->toBe(6);
    expect(DocumentObligations::sync())->toBe(0);
    $this->postJson('/api/v1/document-obligations/sync')->assertOk()->assertJsonPath('data.created', 0);
    expect(DocumentObligation::query()->count())->toBe(6);
});

it('menghitung tenggat dari tanggal penugasan bila penugasan setelah awal periode', function () {
    // Penugasan terbit 25 Nov 2026 (semester ganjil mulai Juli): tenggat 30 hari sejak penugasan, bukan sejak awal periode.
    publishForDocs($this->world);
    $o = DocumentObligation::query()->whereHas('type', fn ($q) => $q->where('code', 'prosem'))->first();
    expect($o->assigned_on->toDateString())->toBe('2026-11-25')
        ->and($o->due_date->toDateString())->toBe('2026-12-25');
});

it('tenggat memakai awal periode bila penugasan terjadi sebelum periode dimulai', function () {
    $type = DocumentType::query()->firstWhere('code', 'prosem');
    $start = Semester::Odd->bounds('2026/2027')[0];

    expect(DocumentObligations::dueDate($type, '2026/2027', Semester::Odd, $start->subMonth())->toDateString())
        ->toBe($start->addDays($type->due_days)->toDateString())
        ->and(DocumentObligations::dueDate($type, '2026/2027', Semester::Odd, null)->toDateString())
        ->toBe($start->addDays($type->due_days)->toDateString())
        ->and(DocumentObligations::dueDate($type, '2026/2027', Semester::Odd, $start->addMonths(5))->toDateString())
        ->toBe($start->addMonths(5)->addDays($type->due_days)->toDateString());
});

it('menerapkan tenggat baru ke kewajiban yang ada hanya bila diminta', function () {
    publishForDocs($this->world);
    $type = DocumentType::query()->firstWhere('code', 'prosem');
    $this->patchJson("/api/v1/document-types/{$type->id}", ['due_days' => 45])->assertOk();
    expect(DocumentObligation::query()->where('document_type_id', $type->id)->first()->due_date->toDateString())->toBe('2026-12-25');
    $this->patchJson("/api/v1/document-types/{$type->id}", ['due_days' => 45, 'apply_to_existing' => true])->assertOk();
    expect(DocumentObligation::query()->where('document_type_id', $type->id)->first()->due_date->toDateString())->toBe('2027-01-09');
});

it('membatalkan kewajiban dengan alasan dan tidak menghapus', function () {
    publishForDocs($this->world);
    $o = DocumentObligation::query()->first();
    $this->postJson("/api/v1/document-obligations/{$o->id}/cancel", [])->assertStatus(422);
    $this->postJson("/api/v1/document-obligations/{$o->id}/cancel", ['reason' => 'Tentor diganti'])->assertOk()->assertJsonPath('data.status', 'cancelled');
    $this->postJson("/api/v1/document-obligations/{$o->id}/cancel", ['reason' => 'lagi'])->assertStatus(409);
    $this->deleteJson("/api/v1/document-obligations/{$o->id}")->assertStatus(409)->assertJsonPath('code', 'OBLIGATION_NOT_DELETABLE');
    expect(DocumentObligation::query()->count())->toBe(6);
    expect(AuditLog::query()->where('action', 'document_obligation.cancelled')->count())->toBe(1);
});

it('menyaring daftar kewajiban', function () {
    publishForDocs($this->world);
    $type = DocumentType::query()->firstWhere('code', 'module');
    $this->getJson("/api/v1/document-obligations?document_type_id={$type->id}")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/document-obligations?status=cancelled')->assertOk()->assertJsonCount(0, 'data');
});

it('menetapkan kelengkapan dari dokumen syarat bonus terverifikasi', function () {
    publishForDocs($this->world);
    $tutor = $this->world['tutor'];
    $school = $this->world['school'];
    $s = fn () => AdministrationCompleteness::status($tutor, $school, '2026/2027', Semester::Odd);

    expect($s()['status'])->toBe('incomplete')->and($s()['required'])->toBe(4);

    $bonus = DocumentObligation::query()->whereHas('type', fn ($q) => $q->where('is_bonus_requirement', true))->get();
    foreach ($bonus->take(3) as $o) {
        submit($o, SubmissionStatus::Verified);
    }
    submit($bonus->last(), SubmissionStatus::Submitted);
    expect($s()['status'])->toBe('incomplete')->and($s()['verified'])->toBe(3)->and($s()['missing'])->toHaveCount(1);

    submit($bonus->last(), SubmissionStatus::Verified);
    expect($s()['status'])->toBe('complete');
});

it('mengoreksi status kelengkapan dengan alasan', function () {
    publishForDocs($this->world);
    $body = ['tutor_id' => $this->world['tutor']->id, 'school_id' => $this->world['school']->id, 'academic_year' => '2026/2027', 'semester' => 'odd', 'status' => 'complete'];
    $this->postJson('/api/v1/administration-completeness/correct', $body)->assertStatus(422);
    $this->postJson('/api/v1/administration-completeness/correct', $body + ['reason' => 'Dokumen fisik diterima'])->assertOk()
        ->assertJsonPath('data.status', 'complete')->assertJsonPath('data.source', 'correction')->assertJsonPath('data.computed', 'incomplete');
    expect(AuditLog::query()->where('action', 'administration.corrected')->count())->toBe(1);
});

it('mencatat koreksi semester lampau sebagai penyesuaian', function () {
    publishForDocs($this->world);
    $this->travelTo('2027-02-10 10:00:00');
    $this->postJson('/api/v1/administration-completeness/correct', [
        'tutor_id' => $this->world['tutor']->id, 'school_id' => $this->world['school']->id, 'academic_year' => '2026/2027', 'semester' => 'odd', 'status' => 'complete', 'reason' => 'Terlambat dinilai',
    ])->assertOk()->assertJsonPath('data.correction.is_adjustment', true);
});

it('menampilkan daftar kelengkapan dan filter status', function () {
    publishForDocs($this->world);
    $this->getJson('/api/v1/administration-completeness?academic_year=2026/2027&semester=odd')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', 'Belum Lengkap');
    $this->getJson('/api/v1/administration-completeness?academic_year=2026/2027&semester=odd&status=complete')->assertOk()->assertJsonCount(0, 'data');
});

it('menampilkan halaman kewajiban dokumen', function () {
    $this->withoutVite();
    publishForDocs($this->world);
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/admin/kewajiban-dokumen')
        ->assertOk()->assertSee('Kalender Akademik')->assertSee('Rizky Pratama')
        ->assertSee(route('admin.kelengkapan-administrasi'), false);
});

it('rekap kelengkapan ada di halaman sendiri dengan filter dan pilihan koreksi sesuai status saat ini', function () {
    $this->withoutVite();
    publishForDocs($this->world);
    $html = ['Accept' => 'text/html', 'X-Requested-With' => ''];
    $url = '/admin/kelengkapan-administrasi?academic_year=2026/2027&semester=odd';

    // Status Belum Lengkap: opsi terpilih awal adalah Belum Lengkap, bukan Lengkap.
    $this->withHeaders($html)->get($url)->assertOk()
        ->assertSee('<strong>Rizky Pratama</strong>', false)->assertSee('Belum Lengkap')
        ->assertSee('<option value="incomplete" selected>Belum Lengkap</option>', false)
        ->assertDontSee('<option value="complete" selected>', false);

    $this->withHeaders($html)->get($url.'&status=complete')->assertOk()->assertDontSee('<strong>Rizky Pratama</strong>', false);
    $this->withHeaders($html)->get($url.'&status=incomplete')->assertOk()->assertSee('<strong>Rizky Pratama</strong>', false);
    $this->withHeaders($html)->get($url.'&school_id='.($this->world['school']->id + 999))->assertOk()->assertDontSee('<strong>Rizky Pratama</strong>', false);
    $this->withHeaders($html)->get($url.'&tutor_id='.$this->world['tutor']->id)->assertOk()->assertSee('<strong>Rizky Pratama</strong>', false);
    $this->withHeaders($html)->get($url.'&tutor_id='.($this->world['tutor']->id + 999))->assertOk()->assertDontSee('<strong>Rizky Pratama</strong>', false);

    // Menu samping memuat entri baru dan halaman hanya untuk Admin.
    $this->withHeaders($html)->get($url)->assertSee('Kelengkapan Administrasi');
    actingAsRole(Role::Tentor);
    $this->withHeaders($html)->get($url)->assertForbidden();
});
