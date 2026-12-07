<?php

use App\Domain\Tutor\TutorDistances;
use App\Enums\DistanceSource;
use App\Enums\Role;
use App\Enums\TutorInactiveReason;
use App\Enums\TutorStatus;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\Tutor;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->withHeaders(spaHeaders());
});

/**
 * @return array<string, mixed>
 */
function tutorPayload(array $overrides = []): array
{
    return [
        'code' => 'TNT-001',
        'name' => 'Andi Firmansyah',
        'phone' => '0812-3456-7890',
        'email' => 'andi@edukom.test',
        'address' => 'Jl. Kaliurang KM 5, Kab. Sleman',
        'latitude' => -7.7600000,
        'longitude' => 110.3800000,
        ...$overrides,
    ];
}

it('admin menambah tentor dan kodenya wajib unik', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/tutors', tutorPayload())
        ->assertCreated()
        ->assertJsonPath('data.code', 'TNT-001')
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.can_be_assigned', true);

    $this->postJson('/api/v1/tutors', tutorPayload(['name' => 'Lain', 'email' => 'lain@edukom.test']))
        ->assertStatus(422)
        ->assertJsonPath('errors.code.0', 'Kode tentor sudah dipakai.');

    expect(AuditLog::query()->where('action', 'tutor.created')->exists())->toBeTrue();
});

it('surel tentor wajib dan tidak boleh dipakai tentor atau akun lain', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/tutors', tutorPayload(['email' => null]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    // Surel akun Admin yang sedang login.
    $this->postJson('/api/v1/tutors', tutorPayload(['email' => auth()->user()->email]))
        ->assertStatus(422)
        ->assertJsonPath('errors.email.0', 'Surel sudah dipakai tentor atau akun lain.');

    $this->postJson('/api/v1/tutors', tutorPayload())->assertCreated();
    $this->postJson('/api/v1/tutors', tutorPayload(['code' => 'TNT-002']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

it('titik lokasi domisili tentor wajib diisi', function () {
    actingAsRole(Role::Admin);

    $this->postJson('/api/v1/tutors', tutorPayload(['latitude' => null, 'longitude' => null]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['latitude', 'longitude']);

    $this->postJson('/api/v1/tutors', tutorPayload(['longitude' => null]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['longitude']);

    $this->postJson('/api/v1/tutors', tutorPayload())->assertCreated();
});

it('tentor tanpa riwayat perubahan dianggap aktif', function () {
    $tutor = Tutor::factory()->create();
    $tutor->load('statusChanges');

    expect($tutor->statusOn())->toBe(TutorStatus::Active);
});

it('mencatat status nonaktif dengan alasan wajib', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", ['status' => 'inactive', 'effective_from' => '2026-08-01'])
        ->assertStatus(422)
        ->assertJsonPath('errors.reason_code.0', 'Pilih alasan nonaktif.');

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", [
        'status' => 'inactive', 'effective_from' => '2026-08-01', 'reason_code' => 'resign',
    ])->assertCreated()->assertJsonPath('data.reason_label', 'Keluar');

    expect(AuditLog::query()->where('action', 'tutor.status_changed')->exists())->toBeTrue();
});

it('alasan cuti wajib menyertakan tanggal kembali dan tentor otomatis aktif lagi', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", [
        'status' => 'inactive', 'effective_from' => '2026-08-01', 'reason_code' => 'leave',
    ])->assertStatus(422)->assertJsonPath('errors.return_on.0', 'Isi tanggal kembali.');

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", [
        'status' => 'inactive', 'effective_from' => '2026-08-01', 'reason_code' => 'leave', 'return_on' => '2026-09-01',
    ])->assertCreated();

    $tutor->load('statusChanges');

    expect($tutor->statusOn(CarbonImmutable::parse('2026-08-15')))->toBe(TutorStatus::Inactive);
    expect($tutor->statusOn(CarbonImmutable::parse('2026-08-31')))->toBe(TutorStatus::Inactive);
    // Pada tanggal kembali tentor aktif lagi tanpa perubahan tambahan.
    expect($tutor->statusOn(CarbonImmutable::parse('2026-09-01')))->toBe(TutorStatus::Active);
});

it('alasan lainnya wajib menyertakan keterangan', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", [
        'status' => 'inactive', 'effective_from' => '2026-08-01', 'reason_code' => 'other',
    ])->assertStatus(422)->assertJsonPath('errors.reason_note.0', 'Isi keterangan alasan.');
});

it('tanggal kembali harus setelah tanggal berlaku', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", [
        'status' => 'inactive', 'effective_from' => '2026-09-01', 'reason_code' => 'leave', 'return_on' => '2026-08-01',
    ])->assertStatus(422);
});

it('menolak dua perubahan status dengan tanggal berlaku yang sama', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();
    $payload = ['status' => 'inactive', 'effective_from' => '2026-08-01', 'reason_code' => 'resign'];

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", $payload)->assertCreated();
    $this->postJson("/api/v1/tutors/{$tutor->id}/status", $payload)
        ->assertStatus(409)
        ->assertJsonPath('code', 'STATUS_CHANGE_EXISTS');
});

it('tanggal berlaku boleh mundur dan perubahan terakhir yang menang', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", [
        'status' => 'inactive', 'effective_from' => '2026-08-01', 'reason_code' => 'resign',
    ])->assertCreated();

    // Tanggal mundur diterima.
    $this->postJson("/api/v1/tutors/{$tutor->id}/status", ['status' => 'active', 'effective_from' => '2026-10-01'])
        ->assertCreated();

    $tutor->load('statusChanges');

    expect($tutor->statusOn(CarbonImmutable::parse('2026-07-01')))->toBe(TutorStatus::Active);
    expect($tutor->statusOn(CarbonImmutable::parse('2026-09-01')))->toBe(TutorStatus::Inactive);
    expect($tutor->statusOn(CarbonImmutable::parse('2026-11-01')))->toBe(TutorStatus::Active);
});

it('tentor nonaktif tidak dapat ditugaskan pada tanggal itu', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();

    $this->postJson("/api/v1/tutors/{$tutor->id}/status", [
        'status' => 'inactive', 'effective_from' => '2026-08-01', 'reason_code' => 'resign',
    ])->assertCreated();

    $this->getJson("/api/v1/tutors/{$tutor->id}?on=2026-09-01")
        ->assertOk()
        ->assertJsonPath('data.can_be_assigned', false);

    $this->getJson("/api/v1/tutors/{$tutor->id}?on=2026-07-01")
        ->assertOk()
        ->assertJsonPath('data.can_be_assigned', true);
});

it('menyimpan jarak tentor ke sekolah dalam km', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();
    $school = School::factory()->create();

    $this->postJson("/api/v1/tutors/{$tutor->id}/distances", ['school_id' => $school->id, 'km' => 4.25])
        ->assertCreated()
        ->assertJsonPath('data.source', 'manual');

    // Dibulatkan ke satu desimal.
    expect((string) $tutor->distances()->firstOrFail()->km)->toBe('4.3');
    expect(AuditLog::query()->where('action', 'tutor.distance_set')->exists())->toBeTrue();
});

it('jarak yang belum diisi dilaporkan beserta perkiraan garis lurus', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create(['latitude' => -7.7600000, 'longitude' => 110.3800000]);
    School::factory()->create(['latitude' => -7.7900000, 'longitude' => 110.3800000]);

    $this->getJson("/api/v1/tutors/{$tutor->id}/distances")
        ->assertOk()
        ->assertJsonPath('data.0.available', false)
        ->assertJsonPath('data.0.km', null);

    $estimate = $this->getJson("/api/v1/tutors/{$tutor->id}/distances")->json('data.0.estimate_km');
    expect($estimate)->toBeGreaterThan(3.0)->toBeLessThan(3.6);
});

it('perkiraan garis lurus tidak tersedia bila koordinat belum diisi', function () {
    $tutor = Tutor::factory()->withoutLocation()->create();
    $school = School::factory()->create();

    expect(TutorDistances::straightLineKm($tutor, $school))->toBeNull();
});

it('menolak jarak nol atau negatif', function () {
    actingAsRole(Role::Admin);
    $tutor = Tutor::factory()->create();
    $school = School::factory()->create();

    $this->postJson("/api/v1/tutors/{$tutor->id}/distances", ['school_id' => $school->id, 'km' => 0])
        ->assertStatus(422);
});

it('mencari tentor berdasarkan nama, kode, atau kontak', function () {
    actingAsRole(Role::Admin);
    Tutor::factory()->create(['code' => 'TNT-100', 'name' => 'Andi Firmansyah', 'phone' => '0812-1111-2222']);
    Tutor::factory()->create(['code' => 'TNT-200', 'name' => 'Siti Nurhaliza', 'phone' => '0813-3333-4444']);

    $this->getJson('/api/v1/tutors?search=Andi')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/tutors?search=TNT-200')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/tutors?search=0813')->assertOk()->assertJsonCount(1, 'data');
});

it('alamat dan koordinat domisili hanya terlihat oleh admin', function () {
    $tutor = Tutor::factory()->create();

    actingAsRole(Role::Admin);
    $this->getJson("/api/v1/tutors/{$tutor->id}")
        ->assertOk()
        ->assertJsonStructure(['data' => ['address', 'latitude', 'longitude']]);

    // Owner melihat tentor tetapi tanpa alamat dan koordinat domisili (AC-ADM-05.3).
    // Guard Sanctum menyimpan user Admin dari permintaan sebelumnya, jadi dilupakan dulu.
    auth()->forgetGuards();
    actingAsRole(Role::Owner);
    $data = $this->getJson("/api/v1/tutors/{$tutor->id}")->assertOk()->json('data');

    expect($data)->not->toHaveKey('address');
    expect($data)->not->toHaveKey('latitude');
    expect($data)->toHaveKey('bank');
});

it('nomor rekening tidak tersimpan di riwayat perubahan', function () {
    actingAsRole(Role::Admin);

    $id = $this->postJson('/api/v1/tutors', tutorPayload([
        'bank_name' => 'BRI', 'bank_account_number' => '1234567890', 'bank_account_holder' => 'Andi Firmansyah',
    ]))->assertCreated()->json('data.id');

    $audits = AuditLog::query()->where('action', 'tutor.bank_account_changed')->get();
    expect($audits)->toHaveCount(1);
    expect(json_encode($audits->first()->after))->toContain('***')->not->toContain('1234567890');
    expect(Tutor::findOrFail($id)->bank_account_number)->toBe('1234567890');
});

it('tentor yang sudah punya riwayat tidak dapat dihapus', function () {
    actingAsRole(Role::Admin);

    $unused = Tutor::factory()->create();
    $this->deleteJson("/api/v1/tutors/{$unused->id}")->assertNoContent();

    $used = Tutor::factory()->create();
    $this->postJson("/api/v1/tutors/{$used->id}/status", [
        'status' => 'inactive', 'effective_from' => '2026-08-01', 'reason_code' => 'resign',
    ])->assertCreated();

    $this->deleteJson("/api/v1/tutors/{$used->id}")
        ->assertStatus(409)
        ->assertJsonPath('code', 'REFERENCE_IN_USE');
});

it('owner tidak dapat mengubah tentor', function () {
    actingAsRole(Role::Owner);
    $tutor = Tutor::factory()->create();

    $this->getJson('/api/v1/tutors')->assertOk();
    $this->postJson('/api/v1/tutors', tutorPayload(['code' => 'TNT-999']))->assertForbidden();
    $this->postJson("/api/v1/tutors/{$tutor->id}/status", ['status' => 'active', 'effective_from' => '2026-08-01'])
        ->assertForbidden();
});

it('peran selain owner dan admin tidak dapat melihat tentor', function (Role $role) {
    actingAsRole($role);

    $this->getJson('/api/v1/tutors')->assertForbidden();
})->with('all_roles_except_owner_admin');

it('alasan cuti dan lainnya punya kewajiban yang berbeda', function () {
    expect(TutorInactiveReason::Leave->requiresReturnDate())->toBeTrue();
    expect(TutorInactiveReason::Other->requiresNote())->toBeTrue();
    expect(TutorInactiveReason::Resign->requiresReturnDate())->toBeFalse();
    expect(DistanceSource::StraightLine->isEstimate())->toBeTrue();
    expect(DistanceSource::Manual->isEstimate())->toBeFalse();
});

it('tamu menerima 401', function () {
    $this->getJson('/api/v1/tutors')->assertUnauthorized();
});
