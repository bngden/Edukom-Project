<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\GroupDivision;
use App\Models\LearningGroup;
use App\Models\Program;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\School;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
});

it('admin menambah program dan kodenya wajib unik', function () {
    actingAsRole(Role::Admin);
    $payload = ['code' => 'PRG-001', 'name' => 'Dasar Komputer', 'min_grade' => 1, 'max_grade' => 6, 'planned_meetings' => 16];

    $this->postJson('/api/v1/programs', $payload)
        ->assertCreated()
        ->assertJsonPath('data.code', 'PRG-001')
        ->assertJsonPath('data.grade_label', 'Kelas 1–6');

    $this->postJson('/api/v1/programs', $payload)
        ->assertStatus(422)
        ->assertJsonPath('errors.code.0', 'Kode program sudah dipakai.');

    expect(AuditLog::query()->where('action', 'program.created')->exists())->toBeTrue();
});

it('menolak tingkat minimum lebih besar daripada maksimum', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/programs', ['code' => 'PRG-002', 'name' => 'Lanjutan', 'min_grade' => 5, 'max_grade' => 2, 'planned_meetings' => 12])
        ->assertStatus(422)
        ->assertJsonPath('errors.min_grade.0', 'Tingkat minimum tidak boleh lebih besar daripada tingkat maksimum.');
});

it('jumlah pertemuan wajib bilangan bulat positif', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/programs', ['code' => 'PRG-003', 'name' => 'Uji', 'min_grade' => 1, 'max_grade' => 2, 'planned_meetings' => 0])
        ->assertStatus(422);
});

it('program yang sudah dipilih pada kesepakatan tidak dapat dihapus, hanya dinonaktifkan', function () {
    actingAsRole(Role::Admin);

    $unused = Program::factory()->create();
    $this->deleteJson("/api/v1/programs/{$unused->id}")->assertNoContent();

    // Dipakai pada baris kesepakatan jadwal (AC-AD-03.2).
    $used = Program::factory()->create();
    $agreement = ScheduleAgreement::factory()->create();
    $group = LearningGroup::query()->create(['group_division_id' => GroupDivision::factory()->for($agreement->school)->create()->id, 'name' => 'Kelompok A']);
    ScheduleAgreementRow::query()->create(['schedule_agreement_id' => $agreement->id, 'program_id' => $used->id, 'learning_group_id' => $group->id, 'weekday' => 1, 'starts_at' => '07:30:00']);

    $this->deleteJson("/api/v1/programs/{$used->id}")
        ->assertStatus(409)
        ->assertJsonPath('code', 'REFERENCE_IN_USE');

    $this->postJson("/api/v1/programs/{$used->id}/deactivate", ['reason' => 'Tidak dipakai lagi.'])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);
});

it('penetapan program per sekolah sudah dihapus; program dipilih pada kesepakatan', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();

    // D10: rute penetapan lama tidak ada lagi.
    $this->getJson("/api/v1/schools/{$school->id}/program-assignments")->assertNotFound();
    $this->postJson("/api/v1/schools/{$school->id}/program-assignments", ['program_id' => 1])->assertNotFound();

    $this->withoutVite();
    $this->get('/admin/program')->assertOk()->assertSee('Katalog Modul Siswa')->assertDontSee('Tetapkan program');
});

it('owner melihat program tetapi tidak mengubahnya', function () {
    actingAsRole(Role::Owner);
    $program = Program::factory()->create();

    $this->getJson('/api/v1/programs')->assertOk();
    $this->postJson('/api/v1/programs', ['code' => 'X', 'name' => 'Uji', 'min_grade' => 1, 'max_grade' => 2, 'planned_meetings' => 5])
        ->assertForbidden();
    $this->deleteJson("/api/v1/programs/{$program->id}")->assertForbidden();
});

it('peran selain owner dan admin tidak dapat melihat program', function (Role $role) {
    actingAsRole($role);

    $this->getJson('/api/v1/programs')->assertForbidden();
})->with('all_roles_except_owner_admin');

it('tamu menerima 401', function () {
    $this->getJson('/api/v1/programs')->assertUnauthorized();
});
