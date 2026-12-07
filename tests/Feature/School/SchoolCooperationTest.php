<?php

use App\Enums\CooperationStatus;
use App\Enums\DeviceSource;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolCooperation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
});

/**
 * @return array<string, mixed>
 */
function cooperationPayload(array $overrides = []): array
{
    return [
        'academic_year' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2026-12-18',
        'device_source' => DeviceSource::EdukomLaptop->value,
        ...$overrides,
    ];
}

it('admin menambah kerja sama tanpa mengubah catatan lama', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $old = SchoolCooperation::factory()->for($school)->ended()->create();

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload())
        ->assertCreated()
        ->assertJsonPath('data.academic_year', '2026/2027')
        ->assertJsonPath('data.period_label', 'Tahun ajaran 2026/2027')
        ->assertJsonPath('data.device_source_label', 'Laptop Edukom')
        ->assertJsonPath('data.needs_device_delivery', true);

    expect($school->cooperations()->count())->toBe(2);
    expect($old->refresh()->academic_year)->toBe('2025/2026');
    expect(AuditLog::query()->where('action', 'school_cooperation.created')->exists())->toBeTrue();
});

it('menolak tanggal kerja sama yang beririsan pada sekolah yang sama', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    SchoolCooperation::factory()->for($school)->create(['start_date' => '2026-07-13', 'end_date' => '2026-12-18']);

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload([
        'start_date' => '2026-12-01',
        'end_date' => '2027-05-30',
    ]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'COOPERATION_OVERLAP');

    expect($school->cooperations()->count())->toBe(1);
});

it('mengizinkan periode berurutan yang tidak beririsan', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    SchoolCooperation::factory()->for($school)->create(['start_date' => '2026-07-13', 'end_date' => '2026-12-18']);

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload([
        'start_date' => '2026-12-19',
        'end_date' => '2027-06-20',
    ]))->assertCreated();

    expect($school->cooperations()->count())->toBe(2);
});

it('menolak irisan tanggal saat mengubah catatan kerja sama', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    SchoolCooperation::factory()->for($school)->create(['start_date' => '2026-07-13', 'end_date' => '2026-12-18']);
    $next = SchoolCooperation::factory()->for($school)->create(['start_date' => '2027-01-04', 'end_date' => '2027-06-20']);

    $this->patchJson("/api/v1/schools/{$school->id}/cooperations/{$next->id}", cooperationPayload(['start_date' => '2026-12-18', 'end_date' => '2027-06-20']))
        ->assertStatus(409)
        ->assertJsonPath('code', 'COOPERATION_OVERLAP');
});

it('sumber perangkat wajib per catatan kerja sama; komputer sekolah tanpa pengantaran perangkat', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload(['device_source' => null]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('device_source');

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload(['device_source' => DeviceSource::SchoolComputer->value]))
        ->assertCreated()
        ->assertJsonPath('data.device_source_label', 'Komputer Sekolah')
        ->assertJsonPath('data.needs_device_delivery', false);

    expect($school->deviceSourceFor('2026/2027'))->toBe(DeviceSource::SchoolComputer);
    expect($school->deviceSourceFor('2027/2028'))->toBeNull();
});

it('tanggal kerja sama boleh di luar batas tahun ajaran bila MoU mencantumkan tanggal berbeda', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload(['start_date' => '2026-06-15', 'end_date' => '2027-07-10']))
        ->assertCreated();
});

it('nomor dokumen dan catatan opsional; tanpa MoU berpenanda MoU Belum Diunggah', function () {
    Storage::fake();
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    $id = $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload())
        ->assertCreated()
        ->assertJsonPath('data.document_number', null)
        ->assertJsonPath('data.mou_missing', true)
        ->json('data.id');

    $this->patchJson("/api/v1/schools/{$school->id}/cooperations/{$id}", cooperationPayload(['document_number' => '014/EJA-MOU/VII/2026', 'note' => 'Ditandatangani kepala sekolah.']))
        ->assertOk()
        ->assertJsonPath('data.document_number', '014/EJA-MOU/VII/2026')
        ->assertJsonPath('data.note', 'Ditandatangani kepala sekolah.');

    $this->post(
        "/api/v1/schools/{$school->id}/cooperations/{$id}/mous",
        ['mou' => UploadedFile::fake()->create('mou.pdf', 50, 'application/pdf')],
        spaHeaders(),
    )->assertCreated();

    $this->getJson("/api/v1/schools/{$school->id}/cooperations")
        ->assertOk()
        ->assertJsonPath('data.0.mou_missing', false);
});

it('status kerja sama dihitung dari tanggal', function () {
    $school = School::factory()->create();

    expect(SchoolCooperation::factory()->for($school)->planned()->make()->status())->toBe(CooperationStatus::Planned);
    expect(SchoolCooperation::factory()->for($school)->active()->make()->status())->toBe(CooperationStatus::Active);
    expect(SchoolCooperation::factory()->for($school)->ended()->make()->status())->toBe(CooperationStatus::Ended);
});

it('tanggal akhir harus setelah tanggal mulai dan tahun ajaran berformat baku', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload(['end_date' => '2026-07-01']))
        ->assertStatus(422)
        ->assertJsonPath('errors.end_date.0', 'Tanggal akhir harus setelah tanggal mulai.');

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload(['academic_year' => '2026']))
        ->assertStatus(422)
        ->assertJsonPath('errors.academic_year.0', 'Tahun ajaran harus berformat 2026/2027.');
});

it('menyimpan MoU sebagai versi baru dan versi lama tetap ada', function () {
    Storage::fake();
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    $id = $this->post(
        "/api/v1/schools/{$school->id}/cooperations",
        [...cooperationPayload(), 'mou' => UploadedFile::fake()->create('mou-awal.pdf', 120, 'application/pdf')],
        spaHeaders(),
    )->assertCreated()->json('data.id');

    $this->post(
        "/api/v1/schools/{$school->id}/cooperations/{$id}/mous",
        ['mou' => UploadedFile::fake()->create('mou-revisi.pdf', 130, 'application/pdf'), 'note' => 'Perpanjangan masa kerja sama'],
        spaHeaders(),
    )->assertCreated()->assertJsonPath('data.version', 2);

    // Relasi mous() sudah terurut versi terbaru dulu; reorder agar urutan di sini versi 1 lalu 2.
    $mous = SchoolCooperation::findOrFail($id)->mous()->reorder('version')->get();
    expect($mous)->toHaveCount(2);
    expect($mous[0]->original_name)->toBe('mou-awal.pdf');
    expect($mous[1]->note)->toBe('Perpanjangan masa kerja sama');
    Storage::assertExists($mous[0]->file_path);
    Storage::assertExists($mous[1]->file_path);

    expect(AuditLog::query()->where('action', 'school_cooperation.mou_uploaded')->count())->toBe(2);
});

it('menolak berkas MoU dengan jenis yang tidak diizinkan', function () {
    Storage::fake();
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $cooperation = SchoolCooperation::factory()->for($school)->create();

    $this->post(
        "/api/v1/schools/{$school->id}/cooperations/{$cooperation->id}/mous",
        ['mou' => UploadedFile::fake()->create('mou.exe', 10)],
        spaHeaders(),
    )->assertStatus(422);
});

it('mengunduh versi MoU tertentu', function () {
    Storage::fake();
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $cooperation = SchoolCooperation::factory()->for($school)->create();

    $mouId = $this->post(
        "/api/v1/schools/{$school->id}/cooperations/{$cooperation->id}/mous",
        ['mou' => UploadedFile::fake()->create('mou.pdf', 50, 'application/pdf')],
        spaHeaders(),
    )->assertCreated()->json('data.id');

    $this->get("/api/v1/schools/{$school->id}/cooperations/{$cooperation->id}/mous/{$mouId}")
        ->assertOk()
        ->assertDownload('mou.pdf');
});

it('riwayat kerja sama tercatat dengan subjek sekolahnya', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload())->assertCreated();

    $this->getJson("/api/v1/audit-logs?subject_type=school&subject_id={$school->id}")
        ->assertOk()
        ->assertJsonPath('data.0.action', 'school_cooperation.created');
});

it('owner dapat melihat kerja sama tetapi tidak mengubahnya', function () {
    actingAsRole(Role::Owner);
    $school = School::factory()->create();
    $cooperation = SchoolCooperation::factory()->for($school)->create();

    $this->getJson("/api/v1/schools/{$school->id}/cooperations")->assertOk();
    $this->postJson("/api/v1/schools/{$school->id}/cooperations", cooperationPayload())->assertForbidden();
    $this->patchJson("/api/v1/schools/{$school->id}/cooperations/{$cooperation->id}", cooperationPayload())->assertForbidden();
});

it('kerja sama milik sekolah lain tidak dapat diakses lewat sekolah ini', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $other = SchoolCooperation::factory()->create();

    $this->patchJson("/api/v1/schools/{$school->id}/cooperations/{$other->id}", cooperationPayload())
        ->assertNotFound();
});
