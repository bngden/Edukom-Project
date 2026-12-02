<?php

use App\Domain\Calendar\SchoolCalendar;
use App\Domain\Calendar\SchoolHours;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\AuditLog;
use App\Models\EnrollmentForm;
use App\Models\NationalHoliday;
use App\Models\NonEffectiveDate;
use App\Models\ScheduleAgreement;
use App\Models\School;
use App\Models\SchoolClass;
use Carbon\CarbonImmutable;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    // Hanya parameter yang dipakai (durasi sesi 70 menit); seluruh katalog terlalu lambat pada DB daring.
    (new PolicyParameterSeeder)->run(['session_duration_minutes']);

    $this->school = School::factory()->create(['name' => 'SD Negeri 2 Depok']);
    $this->c4a = SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'grade' => 4, 'academic_year' => '2026/2027']);
    $this->c4b = SchoolClass::factory()->for($this->school)->create(['name' => '4B', 'grade' => 4, 'academic_year' => '2026/2027']);
    $this->c5a = SchoolClass::factory()->for($this->school)->create(['name' => '5A', 'grade' => 5, 'academic_year' => '2026/2027']);

    // Formulir sekolah: kelas 4A dan 4B ikut, 5A tidak (AC-AD-06.1).
    $form = EnrollmentForm::factory()->for($this->school)->create();
    $form->classes()->attach([$this->c4a->id, $this->c4b->id]);
});

function agreementPayload(array $overrides = []): array
{
    return [
        'academic_year' => '2026/2027',
        'semester' => 'odd',
        'agreed_on' => '2026-07-15',
        'school_representative' => 'Dra. Endang Wuryani',
        'edukom_representative' => 'Siti Nurhaliza',
        'slots' => [['weekday' => 1, 'starts_at' => '07.30'], ['weekday' => 3, 'starts_at' => '08:50']],
        'class_ids' => [test()->c4a->id, test()->c4b->id],
        ...$overrides,
    ];
}

// --- Kesepakatan jadwal (AC-AD-06.1, 06.2) ---

it('mencatat kesepakatan jadwal lengkap dan tercatat di riwayat sekolah', function () {
    actingAsRole(Role::Admin);

    $data = $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload())
        ->assertCreated()
        ->assertJsonPath('data.semester_label', 'Ganjil')
        ->assertJsonPath('data.is_current', true)
        ->json('data');

    expect(array_column($data['slots'], 'starts_at'))->toBe(['07.30', '08.50']);
    expect(array_column($data['classes'], 'name'))->toBe(['4A', '4B']);
    expect(AuditLog::query()->where('action', 'schedule_agreement.created')->where('subject_type', 'school')->where('subject_id', $this->school->id)->exists())->toBeTrue();
});

it('kesepakatan wajib memuat seluruh data', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['academic_year', 'semester', 'agreed_on', 'school_representative', 'edukom_representative', 'slots', 'class_ids']);

    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload(['slots' => [['weekday' => 1, 'starts_at' => '7.30']]]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['slots.0.starts_at' => 'Jam harus berformat 07.30.']);
});

it('menolak kelas yang tidak termasuk kelas pada formulir sekolah', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload(['class_ids' => [$this->c4a->id, $this->c5a->id]]))
        ->assertStatus(422)
        ->assertJsonPath('message', 'Kelas 5A tidak termasuk kelas yang ikut pada formulir sekolah.');

    expect(ScheduleAgreement::query()->count())->toBe(0);
});

it('formulir perbaikan menggantikan daftar kelas yang ikut', function () {
    actingAsRole(Role::Admin);
    $old = EnrollmentForm::query()->firstOrFail();
    $correction = EnrollmentForm::factory()->for($this->school)->create(['received_at' => '2026-08-01', 'supersedes_id' => $old->id]);
    $correction->classes()->attach([$this->c5a->id]);

    expect(SchoolCalendar::participatingClassIds($this->school, '2026/2027'))->toBe([$this->c5a->id]);

    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload(['class_ids' => [$this->c4a->id]]))
        ->assertStatus(422);
});

it('menolak kelas milik sekolah lain', function () {
    actingAsRole(Role::Admin);
    $other = SchoolClass::factory()->create(['academic_year' => '2026/2027']);

    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload(['class_ids' => [$other->id]]))
        ->assertStatus(422)
        ->assertJsonPath('message', 'Ada kelas yang tidak terdaftar pada sekolah dan tahun ajaran ini.');
});

it('perubahan hari atau jam disimpan sebagai kesepakatan baru yang merujuk yang lama', function () {
    actingAsRole(Role::Admin);
    $oldId = $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload())->json('data.id');

    $newId = $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements/{$oldId}/revisions", [
        ...collect(agreementPayload())->except(['academic_year', 'semester'])->all(),
        'agreed_on' => '2026-09-01',
        'slots' => [['weekday' => 2, 'starts_at' => '09.00']],
        'note' => 'Sekolah memindahkan jam olahraga.',
    ])->assertCreated()->assertJsonPath('data.supersedes_id', $oldId)->json('data.id');

    $old = ScheduleAgreement::with(['slots', 'supersededBy'])->findOrFail($oldId);
    expect($old->slots->map->label()->all())->toBe(['Senin · 07.30', 'Rabu · 08.50']);
    expect($old->supersededBy->id)->toBe($newId);
    expect(AuditLog::query()->where('action', 'schedule_agreement.revised')->value('reason'))->toBe('Sekolah memindahkan jam olahraga.');

    // Kesepakatan yang sudah diganti tidak dapat direvisi lagi.
    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements/{$oldId}/revisions", collect(agreementPayload())->except(['academic_year', 'semester'])->all())
        ->assertStatus(409)
        ->assertJsonPath('code', 'AGREEMENT_SUPERSEDED');
});

it('kesepakatan sekolah lain tidak dapat dibuka lewat sekolah ini', function () {
    actingAsRole(Role::Admin);
    $agreement = ScheduleAgreement::factory()->create();

    $this->getJson("/api/v1/schools/{$this->school->id}/schedule-agreements/{$agreement->id}")->assertNotFound();
});

it('sekolah nonaktif tidak dapat dibuatkan kesepakatan', function () {
    actingAsRole(Role::Admin);
    $this->school->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();

    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload())
        ->assertStatus(409)
        ->assertJsonPath('code', 'SCHOOL_INACTIVE');
});

// --- Jam sekolah dan peringatan kesepakatan ---

it('menyimpan jam sekolah satu semester dan mencatat nilai sebelum-sesudah', function () {
    actingAsRole(Role::Admin);

    $this->putJson("/api/v1/schools/{$this->school->id}/school-hours", [
        'academic_year' => '2026/2027', 'semester' => 'odd',
        'ranges' => [
            ['weekday' => 1, 'starts_at' => '10.00', 'ends_at' => '12.00'],
            ['weekday' => 1, 'starts_at' => '07.30', 'ends_at' => '09.30'],
        ],
    ])->assertOk()->assertJsonPath('data.0.starts_at', '07.30')->assertJsonPath('data.1.starts_at', '10.00');

    $this->putJson("/api/v1/schools/{$this->school->id}/school-hours", [
        'academic_year' => '2026/2027', 'semester' => 'odd',
        'ranges' => [['weekday' => 1, 'starts_at' => '07.00', 'ends_at' => '12.00']],
    ])->assertOk();

    $audit = AuditLog::query()->where('action', 'school_hours.replaced')->latest('id')->firstOrFail();
    expect($audit->before['hours'])->toBe(['Senin 07.30–09.30', 'Senin 10.00–12.00']);
    expect($audit->after['hours'])->toBe(['Senin 07.00–12.00']);
});

it('menolak rentang jam sekolah yang beririsan, tetapi rentang yang bersentuhan boleh', function () {
    actingAsRole(Role::Admin);
    $put = fn (array $ranges) => $this->putJson("/api/v1/schools/{$this->school->id}/school-hours", ['academic_year' => '2026/2027', 'semester' => 'odd', 'ranges' => $ranges]);

    $put([['weekday' => 1, 'starts_at' => '07.30', 'ends_at' => '09.30'], ['weekday' => 1, 'starts_at' => '09.00', 'ends_at' => '10.00']])
        ->assertStatus(422)->assertJsonPath('message', 'Rentang jam sekolah hari Senin beririsan.');

    $put([['weekday' => 1, 'starts_at' => '09.30', 'ends_at' => '07.30']])
        ->assertStatus(422)->assertJsonPath('message', 'Jam selesai harus setelah jam mulai.');

    // [mulai, selesai): 07.30–09.30 dan 09.30–10.00 hanya bersentuhan (AC-ADM-08.6).
    $put([['weekday' => 1, 'starts_at' => '07.30', 'ends_at' => '09.30'], ['weekday' => 1, 'starts_at' => '09.30', 'ends_at' => '10.00']])
        ->assertOk();
});

it('sesi harus muat utuh dalam satu rentang jam sekolah, tidak terpotong istirahat', function () {
    // Contoh SRS AC-ADM-04.10c: 07.30–09.30 dan 10.00–12.00, sesi 70 menit.
    SchoolHours::replace($this->school, '2026/2027', Semester::Odd, [
        ['weekday' => 1, 'starts_at' => '07.30', 'ends_at' => '09.30'],
        ['weekday' => 1, 'starts_at' => '10.00', 'ends_at' => '12.00'],
    ]);
    $hours = SchoolCalendar::hours($this->school, '2026/2027', Semester::Odd);

    expect(SchoolCalendar::checkSessionWithinHours($hours, 1, 7 * 60 + 30, 70))->toBe(SchoolCalendar::WITHIN);   // 07.30–08.40
    expect(SchoolCalendar::checkSessionWithinHours($hours, 1, 8 * 60 + 30, 70))->toBe(SchoolCalendar::OUTSIDE);  // 08.30–09.40
    expect(SchoolCalendar::checkSessionWithinHours($hours, 1, 9 * 60, 70))->toBe(SchoolCalendar::OUTSIDE);       // terpotong istirahat
    expect(SchoolCalendar::checkSessionWithinHours($hours, 2, 7 * 60 + 30, 70))->toBe(SchoolCalendar::UNCHECKED); // Selasa belum diisi
});

it('kesepakatan di luar jam sekolah tetap disimpan dengan peringatan', function () {
    actingAsRole(Role::Admin);
    $this->putJson("/api/v1/schools/{$this->school->id}/school-hours", [
        'academic_year' => '2026/2027', 'semester' => 'odd',
        'ranges' => [['weekday' => 1, 'starts_at' => '07.30', 'ends_at' => '09.30']],
    ])->assertOk();

    $warnings = $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload([
        'slots' => [['weekday' => 1, 'starts_at' => '08.30'], ['weekday' => 3, 'starts_at' => '08.00']],
    ]))->assertCreated()->json('data.warnings');

    expect($warnings)->toBe([
        'Senin · 08.30–09.40 tidak muat dalam satu rentang jam sekolah hari Senin.',
        'Jam sekolah hari Rabu belum dicatat, jadi Rabu · 08.00 belum diperiksa.',
    ]);
});

// --- Libur nasional (AC-AD-06.3) ---

it('mengelola libur nasional per tahun dan menolak tanggal ganda', function () {
    actingAsRole(Role::Admin);

    $id = $this->postJson('/api/v1/national-holidays', ['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan'])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/national-holidays', ['date' => '2026-08-17', 'name' => 'Ganda'])
        ->assertStatus(409)->assertJsonPath('code', 'HOLIDAY_DATE_TAKEN');
    NationalHoliday::factory()->create(['date' => '2027-01-01', 'name' => 'Tahun Baru']);

    $this->getJson('/api/v1/national-holidays?year=2026')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Hari Kemerdekaan');

    $this->patchJson("/api/v1/national-holidays/{$id}", ['name' => 'HUT RI'])->assertOk()->assertJsonPath('data.name', 'HUT RI');
    $this->deleteJson("/api/v1/national-holidays/{$id}")->assertNoContent();

    expect(AuditLog::query()->where('subject_type', 'national_holiday')->pluck('action')->all())
        ->toBe(['national_holiday.created', 'national_holiday.updated', 'national_holiday.deleted']);
});

it('libur nasional berlaku untuk seluruh sekolah', function () {
    NationalHoliday::factory()->create(['date' => '2026-12-25', 'name' => 'Natal']);
    $other = School::factory()->create();

    foreach ([$this->school, $other] as $school) {
        expect(SchoolCalendar::conflictsFor($school, CarbonImmutable::parse('2026-12-25'), [], 450, 520)['holiday']?->name)->toBe('Natal');
    }
});

// --- Tanggal tidak efektif (AC-ADM-07.3) ---

it('mencatat tanggal tidak efektif per tingkat untuk sepanjang hari', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/schools/{$this->school->id}/non-effective-dates", [
        'starts_on' => '2026-11-09', 'ends_on' => '2026-11-13', 'description' => 'Ujian Tengah Semester',
        'source' => 'Surat Edaran Sekolah', 'scope' => 'grades', 'grades' => [4, 5], 'all_day' => true,
    ])->assertCreated()->assertJsonPath('data.grades', [4, 5])->assertJsonPath('data.time_label', 'Sepanjang hari');

    expect(AuditLog::query()->where('action', 'non_effective_date.created')->where('subject_id', $this->school->id)->exists())->toBeTrue();
});

it('memvalidasi tanggal, cakupan, dan jam tanggal tidak efektif', function () {
    actingAsRole(Role::Admin);
    $post = fn (array $o) => $this->postJson("/api/v1/schools/{$this->school->id}/non-effective-dates", [
        'starts_on' => '2026-11-09', 'ends_on' => '2026-11-13', 'description' => 'Ujian', 'source' => 'Surat sekolah',
        'scope' => 'whole_school', 'all_day' => true, ...$o,
    ]);

    $post(['ends_on' => '2026-11-01'])->assertStatus(422)->assertJsonPath('errors.ends_on.0', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
    $post(['scope' => 'grades'])->assertStatus(422)->assertJsonValidationErrors(['grades']);
    $post(['all_day' => false])->assertStatus(422)->assertJsonValidationErrors(['starts_at', 'ends_at']);
    $post(['all_day' => false, 'starts_at' => '10.00', 'ends_at' => '09.00'])->assertStatus(422)->assertJsonPath('message', 'Jam selesai harus setelah jam mulai.');
    $post(['scope' => 'classes', 'class_ids' => [SchoolClass::factory()->create()->id]])->assertStatus(422)->assertJsonPath('message', 'Ada kelas yang bukan milik sekolah ini.');
});

it('rumus terkena tanggal tidak efektif: tanggal, cakupan, dan irisan jam', function () {
    $day = CarbonImmutable::parse('2026-11-10');
    $make = fn (array $attrs, array $targets = []) => tap(NonEffectiveDate::factory()->for($this->school)->create($attrs), fn ($d) => $d->targets()->createMany($targets))->load('targets');

    $whole = $make(['scope' => 'whole_school']);
    $grade4 = $make(['scope' => 'grades'], [['grade' => 4]]);
    $class4b = $make(['scope' => 'classes'], [['school_class_id' => $this->c4b->id]]);
    $morning = $make(['scope' => 'whole_school', 'starts_at' => '07:30:00', 'ends_at' => '09:00:00']);

    // Tanggal di luar rentang tidak kena.
    expect($whole->affects(CarbonImmutable::parse('2026-11-14'), [$this->c4a], 450, 520))->toBeFalse();
    expect($whole->affects($day, [$this->c5a], 450, 520))->toBeTrue();
    // Cakupan tingkat dan kelas; kelompok gabungan kena bila salah satu kelasnya tercakup.
    expect($grade4->affects($day, [$this->c5a], 450, 520))->toBeFalse();
    expect($grade4->affects($day, [$this->c5a, $this->c4a], 450, 520))->toBeTrue();
    expect($class4b->affects($day, [$this->c4a], 450, 520))->toBeFalse();
    expect($class4b->affects($day, [$this->c4b], 450, 520))->toBeTrue();
    // Jam tertentu 07.30–09.00: 08.50–10.00 beririsan, 09.00–10.10 hanya bersentuhan.
    expect($morning->affects($day, [$this->c4a], 530, 600))->toBeTrue();
    expect($morning->affects($day, [$this->c4a], 540, 610))->toBeFalse();
});

it('kalender sekolah memuat libur dan tanggal tidak efektif dalam rentang', function () {
    actingAsRole(Role::Admin);
    NationalHoliday::factory()->create(['date' => '2026-11-20', 'name' => 'Libur contoh']);
    NonEffectiveDate::factory()->for($this->school)->create(['starts_on' => '2026-10-30', 'ends_on' => '2026-11-02']);
    NonEffectiveDate::factory()->for($this->school)->create(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-05']);

    $data = $this->getJson("/api/v1/schools/{$this->school->id}/calendar?from=2026-11-01&to=2026-11-30")->assertOk()->json('data');

    expect(array_column($data['holidays'], 'name'))->toBe(['Libur contoh']);
    expect($data['non_effective_dates'])->toHaveCount(1);
});

// --- Pemakaian data induk ---

it('sekolah dan kelas yang sudah dijadwalkan tidak dapat dihapus', function () {
    actingAsRole(Role::Admin);
    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload(['class_ids' => [$this->c4a->id]]))->assertCreated();
    $unused = SchoolClass::factory()->for($this->school)->create(['academic_year' => '2026/2027']);

    expect($this->school->isUsed())->toBeTrue();
    $this->deleteJson("/api/v1/schools/{$this->school->id}/classes/{$this->c4a->id}")->assertStatus(409)->assertJsonPath('code', 'REFERENCE_IN_USE');
    $this->deleteJson("/api/v1/schools/{$this->school->id}/classes/{$unused->id}")->assertNoContent();
});

// --- Halaman ---

it('admin membuka keempat tab Kesepakatan & Kalender', function (string $tab, string $text) {
    $this->withoutVite();
    actingAsRole(Role::Admin);
    NationalHoliday::factory()->create(['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan']);

    $this->get("/admin/kesepakatan-kalender?tab={$tab}&sekolah={$this->school->id}&tahun=2026/2027&semester=odd&tahun_libur=2026")
        ->assertOk()
        ->assertSee($text);
})->with([
    'kesepakatan' => ['kesepakatan', 'Belum ada kesepakatan jadwal'],
    'jam sekolah' => ['jam', 'Simpan jam sekolah'],
    'libur' => ['libur', 'Hari Kemerdekaan'],
    'tidak efektif' => ['tidak-efektif', 'November 2026'],
]);

it('admin mencatat kesepakatan lewat halaman dan melihat peringatan jam', function () {
    $this->withoutVite();
    actingAsRole(Role::Admin);

    $this->post(route('admin.kesepakatan-kalender.agreements.store', $this->school), [
        ...agreementPayload(),
        'slots' => [['weekday' => '1', 'starts_at' => '07.30'], ['weekday' => '', 'starts_at' => '']],
        'class_ids' => [(string) $this->c4a->id],
    ])->assertRedirect()->assertSessionHas('status', 'Kesepakatan jadwal dicatat.');

    $this->get(route('admin.kesepakatan-kalender', ['sekolah' => $this->school->id, 'tahun' => '2026/2027', 'semester' => 'odd']))
        ->assertOk()
        ->assertSee('Berlaku')
        ->assertSee('Senin · 07.30–08.40')
        ->assertSee('Jam sekolah hari Senin belum dicatat');
});

// --- Hak akses ---

it('peran selain admin tidak dapat mengakses Kesepakatan & Kalender', function (Role $role) {
    actingAsRole($role);

    $this->getJson('/api/v1/national-holidays?year=2026')->assertForbidden();
    $this->postJson("/api/v1/schools/{$this->school->id}/schedule-agreements", agreementPayload())->assertForbidden();
    $this->get('/admin/kesepakatan-kalender')->assertForbidden();
})->with('all_roles_except_admin');

it('tamu menerima 401', function () {
    $this->getJson("/api/v1/schools/{$this->school->id}/calendar?from=2026-11-01&to=2026-11-30")
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});
