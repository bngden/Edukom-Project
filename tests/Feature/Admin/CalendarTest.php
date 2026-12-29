<?php

use App\Domain\Calendar\SchoolCalendar;
use App\Domain\Calendar\SchoolHours;
use App\Enums\GroupDivisionStatus;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\AuditLog;
use App\Models\EnrollmentForm;
use App\Models\GroupDivision;
use App\Models\LearningGroup;
use App\Models\NationalHoliday;
use App\Models\NonEffectiveDate;
use App\Models\Program;
use App\Models\ScheduleAgreement;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolCooperation;
use Carbon\CarbonImmutable;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    Storage::fake();
    // Hanya parameter yang dipakai (durasi sesi 70 menit); seluruh katalog terlalu lambat pada DB daring.
    (new PolicyParameterSeeder)->run(['session_duration_minutes']);

    $this->school = School::factory()->create(['name' => 'SD Negeri 2 Depok']);
    $this->c4a = SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'grade' => 4, 'academic_year' => '2026/2027']);
    $this->c4b = SchoolClass::factory()->for($this->school)->create(['name' => '4B', 'grade' => 4, 'academic_year' => '2026/2027']);
    $this->c5a = SchoolClass::factory()->for($this->school)->create(['name' => '5A', 'grade' => 5, 'academic_year' => '2026/2027']);

    $form = EnrollmentForm::factory()->for($this->school)->create();
    $form->classes()->attach([$this->c4a->id, $this->c4b->id, $this->c5a->id]);
});

/**
 * Prasyarat kesepakatan: kerja sama 2026/2027 (berakhir 20 Jun 2027), jam sekolah Senin–Jumat 07.00–12.00,
 * kelompok Final kelas 4 (4A + 4B) dan kelompok Draf kelas 5, program kelas 1–4 dan 5–6.
 */
function agreementWorld(): void
{
    $t = test();
    SchoolCooperation::factory()->for($t->school)->create(['academic_year' => '2026/2027', 'start_date' => '2026-07-13', 'end_date' => '2027-06-20']);
    SchoolHours::replace($t->school, '2026/2027', Semester::Odd, collect(range(1, 5))->map(fn ($d) => ['weekday' => $d, 'starts_at' => '07.00', 'ends_at' => '12.00'])->all());

    $final = GroupDivision::factory()->for($t->school)->create(['grade' => 4, 'status' => GroupDivisionStatus::Final, 'finalized_on' => '2026-07-13']);
    $final->classes()->attach([$t->c4a->id, $t->c4b->id]);
    $t->groupA = LearningGroup::query()->create(['group_division_id' => $final->id, 'name' => 'Kelompok A']);

    $draft = GroupDivision::factory()->for($t->school)->create(['grade' => 5]);
    $draft->classes()->attach($t->c5a->id);
    $t->groupDraft = LearningGroup::query()->create(['group_division_id' => $draft->id, 'name' => 'Kelompok 5']);

    $t->dasar = Program::factory()->grades(1, 4)->create(['code' => 'TIK-DASAR', 'name' => 'Dasar Komputer']);
    $t->lanjut = Program::factory()->grades(5, 6)->create(['code' => 'TIK-LANJUT', 'name' => 'Pemrograman Dasar']);
}

/**
 * @return array<string, mixed>
 */
function agreementRow(array $overrides = []): array
{
    return ['program_id' => test()->dasar->id, 'learning_group_id' => test()->groupA->id, 'weekday' => 1, 'starts_at' => '07.30', ...$overrides];
}

/**
 * Kesepakatan berisi seluruh data blangko (berstatus Lengkap).
 *
 * @return array<string, mixed>
 */
function agreementPayload(array $overrides = []): array
{
    return [
        'academic_year' => '2026/2027',
        'semester' => 'odd',
        'starts_on' => '2026-07-20',
        'ends_on' => '2026-12-18',
        'agreed_on' => '2026-07-15',
        'school_representative' => 'Dra. Endang Wuryani',
        'edukom_representative' => 'Siti Nurhaliza',
        'blanko' => UploadedFile::fake()->create('blanko.pdf', 40, 'application/pdf'),
        'rows' => [agreementRow(), agreementRow(['program_id' => test()->dasar->id, 'weekday' => 3, 'starts_at' => '08:50'])],
        ...$overrides,
    ];
}

function agreementsUrl(?School $school = null): string
{
    return '/api/v1/schools/'.($school ?? test()->school)->id.'/schedule-agreements';
}

// --- Kesepakatan jadwal (AC-AD-06.4–06.9) ---

it('mencatat kesepakatan Lengkap dari blangko dan tercatat di riwayat sekolah', function () {
    actingAsRole(Role::Admin);
    agreementWorld();

    $data = $this->postJson(agreementsUrl(), agreementPayload())
        ->assertCreated()
        ->assertJsonPath('data.status', 'complete')
        ->assertJsonPath('data.status_label', 'Lengkap')
        ->assertJsonPath('data.missing', [])
        ->assertJsonPath('data.is_current', true)
        ->assertJsonPath('data.blanko_name', 'blanko.pdf')
        ->json('data');

    expect(array_column($data['rows'], 'starts_at'))->toBe(['07.30', '08.50']);
    expect($data['rows'][0]['program']['code'])->toBe('TIK-DASAR');
    expect($data['rows'][0]['learning_group']['name'])->toBe('Kelompok A');
    Storage::assertExists(ScheduleAgreement::query()->value('blanko_path'));
    expect(AuditLog::query()->where('action', 'schedule_agreement.created')->where('subject_type', 'school')->where('subject_id', $this->school->id)->exists())->toBeTrue();

    $this->get(agreementsUrl()."/{$data['id']}/blanko")->assertOk()->assertDownload('blanko.pdf');
});

it('kesepakatan boleh disimpan Belum Lengkap dan tanggal akhir terisi akhir semester', function () {
    actingAsRole(Role::Admin);
    agreementWorld();

    $this->postJson(agreementsUrl(), [])->assertStatus(422)->assertJsonValidationErrors(['academic_year', 'semester']);

    $this->postJson(agreementsUrl(), ['academic_year' => '2026/2027', 'semester' => 'odd', 'school_representative' => 'Dra. Endang Wuryani'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'incomplete')
        ->assertJsonPath('data.status_label', 'Belum Lengkap')
        ->assertJsonPath('data.ends_on', '2026-12-31')
        ->assertJsonPath('data.missing', ['tanggal mulai pelaksanaan', 'tanggal kesepakatan', 'perwakilan Edukom', 'berkas blangko', 'baris jadwal']);

    // Tanpa blangko saja sudah Belum Lengkap.
    $this->postJson(agreementsUrl(), agreementPayload(['blanko' => null]))
        ->assertCreated()
        ->assertJsonPath('data.missing', ['berkas blangko']);

    $this->postJson(agreementsUrl(), agreementPayload(['starts_on' => '2026-12-20']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['ends_on']);
});

it('kesepakatan berlaku per semester: tanggal di luar semester ditolak', function () {
    actingAsRole(Role::Admin);
    agreementWorld();
    $message = 'Tanggal pelaksanaan harus di dalam semester Ganjil 2026/2027 (1 Jul 2026 sampai 31 Des 2026).';

    $this->postJson(agreementsUrl(), agreementPayload(['ends_on' => '2027-01-15']))
        ->assertStatus(422)->assertJsonPath('message', $message)->assertJsonValidationErrors(['ends_on']);
    $this->postJson(agreementsUrl(), agreementPayload(['starts_on' => '2026-06-29']))
        ->assertStatus(422)->assertJsonValidationErrors(['starts_on']);

    // Genap: 1 Jan–30 Jun tahun kedua.
    $this->postJson(agreementsUrl(), ['academic_year' => '2026/2027', 'semester' => 'even'])
        ->assertCreated()->assertJsonPath('data.ends_on', '2027-06-20');
});

it('tanggal akhir bawaan mengikuti akhir kerja sama bila lebih dulu dari akhir semester', function () {
    actingAsRole(Role::Admin);
    agreementWorld();
    SchoolCooperation::query()->update(['end_date' => '2026-11-30']);

    $this->postJson(agreementsUrl(), ['academic_year' => '2026/2027', 'semester' => 'odd'])
        ->assertCreated()->assertJsonPath('data.ends_on', '2026-11-30');
});

it('menolak kesepakatan pada tahun ajaran tanpa catatan kerja sama', function () {
    actingAsRole(Role::Admin);
    agreementWorld();

    $this->postJson(agreementsUrl(), ['academic_year' => '2027/2028', 'semester' => 'odd'])
        ->assertStatus(422)
        ->assertJsonPath('errors.academic_year.0', 'Tahun ajaran ini belum memiliki catatan kerja sama.');

    expect(ScheduleAgreement::query()->count())->toBe(0);
});

it('menolak baris jadwal yang tidak memenuhi aturan', function (string $case, string $field, string $message) {
    actingAsRole(Role::Admin);
    agreementWorld();

    $row = match ($case) {
        'draft' => agreementRow(['learning_group_id' => $this->groupDraft->id, 'program_id' => $this->lanjut->id]),
        'grade' => agreementRow(['program_id' => $this->lanjut->id]),
        'inactive' => tap(agreementRow(), fn () => $this->dasar->forceFill(['is_active' => false])->save()),
        'other_school' => agreementRow(['learning_group_id' => LearningGroup::query()->create([
            'group_division_id' => GroupDivision::factory()->create(['status' => GroupDivisionStatus::Final])->id, 'name' => 'Luar',
        ])->id]),
        'outside' => agreementRow(['starts_at' => '11.00']),
        'unrecorded' => agreementRow(['weekday' => 6]),
        'sunday' => agreementRow(['weekday' => 7]),
    };

    $errors = $this->postJson(agreementsUrl(), agreementPayload(['rows' => [$row]]))->assertStatus(422)->json('errors');

    expect($errors["rows.0.{$field}"][0] ?? null)->toBe($message);

    expect(ScheduleAgreement::query()->count())->toBe(0);
})->with([
    'kelompok Draf' => ['draft', 'learning_group_id', 'Kelompok 5 masih Draf. Tetapkan pembagian kelompok Final terlebih dahulu.'],
    'tingkat di luar sasaran' => ['grade', 'learning_group_id', 'Kelompok A memuat siswa kelas 4, di luar sasaran TIK-LANJUT (Kelas 5–6).'],
    'program nonaktif' => ['inactive', 'program_id', 'Pilih program aktif dari katalog.'],
    'kelompok sekolah lain' => ['other_school', 'learning_group_id', 'Pilih kelompok milik sekolah dan tahun ajaran ini.'],
    'sebagian di luar jam sekolah' => ['outside', 'starts_at', 'Sesi 11.00–12.10 di luar jam sekolah hari Senin.'],
    'jam sekolah hari itu belum dicatat' => ['unrecorded', 'weekday', 'Jam sekolah hari Sabtu belum dicatat. Catat di tab Jam Sekolah terlebih dahulu.'],
    'hari Minggu' => ['sunday', 'weekday', 'Hari harus Senin sampai Sabtu.'],
]);

it('kesepakatan Belum Lengkap dilengkapi langsung; yang sudah Lengkap tidak dapat diubah langsung', function () {
    actingAsRole(Role::Admin);
    agreementWorld();
    $id = $this->postJson(agreementsUrl(), agreementPayload(['blanko' => null]))->json('data.id');

    $this->patch(agreementsUrl()."/{$id}", ['blanko' => UploadedFile::fake()->create('blanko-final.pdf', 30, 'application/pdf')], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.status', 'complete')
        ->assertJsonPath('data.supersedes_id', null)
        ->assertJsonPath('data.rows.0.starts_at', '07.30');

    expect(ScheduleAgreement::query()->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'schedule_agreement.updated')->exists())->toBeTrue();

    $this->patchJson(agreementsUrl()."/{$id}", ['school_representative' => 'Pak Bambang'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'AGREEMENT_COMPLETE');
});

it('perubahan kesepakatan Lengkap disimpan sebagai versi baru yang merujuk versi lama', function () {
    actingAsRole(Role::Admin);
    agreementWorld();
    $oldId = $this->postJson(agreementsUrl(), agreementPayload())->json('data.id');
    $oldBlanko = ScheduleAgreement::query()->value('blanko_path');

    $new = $this->postJson(agreementsUrl()."/{$oldId}/revisions", [
        'agreed_on' => '2026-09-01',
        'rows' => [agreementRow(['weekday' => 2, 'starts_at' => '09.00'])],
        'note' => 'Sekolah memindahkan jam olahraga.',
    ])->assertCreated()
        ->assertJsonPath('data.supersedes_id', $oldId)
        ->assertJsonPath('data.status', 'complete')
        ->assertJsonPath('data.school_representative', 'Dra. Endang Wuryani')
        ->json('data');

    $old = ScheduleAgreement::with(['rows', 'supersededBy'])->findOrFail($oldId);
    expect($old->rows->map->label()->all())->toBe(['Senin · 07.30', 'Rabu · 08.50']);
    expect($old->agreed_on->toDateString())->toBe('2026-07-15');
    expect($old->supersededBy->id)->toBe($new['id']);
    expect(ScheduleAgreement::query()->findOrFail($new['id'])->blanko_path)->toBe($oldBlanko);
    expect(AuditLog::query()->where('action', 'schedule_agreement.revised')->value('reason'))->toBe('Sekolah memindahkan jam olahraga.');

    $this->getJson(agreementsUrl())->assertOk()->assertJsonPath('data.0.is_current', true)->assertJsonPath('data.1.is_current', false);

    // Versi yang sudah diganti tidak dapat diubah lagi.
    $this->postJson(agreementsUrl()."/{$oldId}/revisions", ['note' => 'lagi'])->assertStatus(409)->assertJsonPath('code', 'AGREEMENT_SUPERSEDED');
    $this->patchJson(agreementsUrl()."/{$oldId}", ['note' => 'lagi'])->assertStatus(409)->assertJsonPath('code', 'AGREEMENT_SUPERSEDED');

    // Kesepakatan Belum Lengkap tidak memakai versi baru.
    $incomplete = $this->postJson(agreementsUrl(), ['academic_year' => '2026/2027', 'semester' => 'odd'])->json('data.id');
    $this->postJson(agreementsUrl()."/{$incomplete}/revisions", ['note' => 'x'])->assertStatus(409)->assertJsonPath('code', 'AGREEMENT_INCOMPLETE');
});

it('kesepakatan sekolah lain tidak dapat dibuka atau diubah lewat sekolah ini', function () {
    actingAsRole(Role::Admin);
    $agreement = ScheduleAgreement::factory()->create();

    $this->getJson(agreementsUrl()."/{$agreement->id}")->assertNotFound();
    $this->patchJson(agreementsUrl()."/{$agreement->id}", ['note' => 'x'])->assertNotFound();
    $this->postJson(agreementsUrl()."/{$agreement->id}/revisions", ['note' => 'x'])->assertNotFound();
    $this->getJson(agreementsUrl()."/{$agreement->id}/blanko")->assertNotFound();
});

it('sekolah nonaktif tidak dapat dibuatkan kesepakatan', function () {
    actingAsRole(Role::Admin);
    agreementWorld();
    $this->school->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();

    $this->postJson(agreementsUrl(), agreementPayload())
        ->assertStatus(409)
        ->assertJsonPath('code', 'SCHOOL_INACTIVE');
});

it('program yang sudah dipilih pada kesepakatan tidak dapat dihapus, hanya dinonaktifkan', function () {
    actingAsRole(Role::Admin);
    agreementWorld();
    $this->postJson(agreementsUrl(), agreementPayload())->assertCreated();

    expect($this->dasar->isUsed())->toBeTrue();
    $this->deleteJson("/api/v1/programs/{$this->dasar->id}")->assertStatus(409)->assertJsonPath('code', 'REFERENCE_IN_USE');
    $this->deleteJson("/api/v1/programs/{$this->lanjut->id}")->assertNoContent();
});

// --- Jam sekolah Senin–Sabtu (AC-AD-06.3) ---

it('menyimpan jam sekolah Senin sampai Sabtu dan mencatat nilai sebelum-sesudah', function () {
    actingAsRole(Role::Admin);
    $put = fn (array $ranges) => $this->putJson("/api/v1/schools/{$this->school->id}/school-hours", ['academic_year' => '2026/2027', 'semester' => 'odd', 'ranges' => $ranges]);

    $put([
        ['weekday' => 6, 'starts_at' => '07.00', 'ends_at' => '11.00'],
        ['weekday' => 1, 'starts_at' => '07.30', 'ends_at' => '12.00'],
    ])->assertOk()->assertJsonPath('data.0.weekday', 1)->assertJsonPath('data.1.weekday', 6);

    $put([['weekday' => 1, 'starts_at' => '07.00', 'ends_at' => '12.00']])->assertOk();

    $audit = AuditLog::query()->where('action', 'school_hours.replaced')->latest('id')->firstOrFail();
    expect($audit->before['hours'])->toBe(['Senin 07.30–12.00', 'Sabtu 07.00–11.00']);
    expect($audit->after['hours'])->toBe(['Senin 07.00–12.00']);
});

it('jam sekolah hanya satu rentang per hari dan tanpa hari Minggu', function () {
    actingAsRole(Role::Admin);
    $put = fn (array $ranges) => $this->putJson("/api/v1/schools/{$this->school->id}/school-hours", ['academic_year' => '2026/2027', 'semester' => 'odd', 'ranges' => $ranges]);

    $put([['weekday' => 1, 'starts_at' => '07.30', 'ends_at' => '09.30'], ['weekday' => 1, 'starts_at' => '10.00', 'ends_at' => '12.00']])
        ->assertStatus(422)->assertJsonPath('message', 'Jam sekolah hari Senin diisi lebih dari sekali.');

    $put([['weekday' => 7, 'starts_at' => '07.30', 'ends_at' => '09.30']])
        ->assertStatus(422)->assertJsonPath('errors', ['ranges.0.weekday' => ['Jam sekolah hanya untuk Senin sampai Sabtu.']]);

    $put([['weekday' => 1, 'starts_at' => '09.30', 'ends_at' => '07.30']])
        ->assertStatus(422)->assertJsonPath('message', 'Jam selesai harus setelah jam mulai.');
});

it('sesi harus muat utuh di dalam jam sekolah hari itu', function () {
    SchoolHours::replace($this->school, '2026/2027', Semester::Odd, [['weekday' => 1, 'starts_at' => '07.30', 'ends_at' => '09.30']]);
    $hours = SchoolCalendar::hours($this->school, '2026/2027', Semester::Odd);

    expect(SchoolCalendar::checkSessionWithinHours($hours, 1, 7 * 60 + 30, 70))->toBe(SchoolCalendar::WITHIN);    // 07.30–08.40
    expect(SchoolCalendar::checkSessionWithinHours($hours, 1, 8 * 60 + 30, 70))->toBe(SchoolCalendar::OUTSIDE);   // 08.30–09.40
    expect(SchoolCalendar::checkSessionWithinHours($hours, 2, 7 * 60 + 30, 70))->toBe(SchoolCalendar::UNCHECKED); // Selasa belum diisi
});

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

it('sekolah yang punya kesepakatan dan kelas yang dibagi ke kelompok tidak dapat dihapus', function () {
    actingAsRole(Role::Admin);
    agreementWorld();
    $this->postJson(agreementsUrl(), agreementPayload())->assertCreated();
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
    'jam sekolah' => ['jam', 'Sabtu'],
    'libur' => ['libur', 'Hari Kemerdekaan'],
    'tidak efektif' => ['tidak-efektif', 'November 2026'],
]);

it('admin mencatat kesepakatan lewat halaman lalu melengkapinya', function () {
    $this->withoutVite();
    actingAsRole(Role::Admin);
    agreementWorld();

    $this->post(route('admin.kesepakatan-kalender.agreements.store', $this->school), [
        ...agreementPayload(['blanko' => null]),
        'rows' => [
            ['program_id' => (string) $this->dasar->id, 'learning_group_id' => (string) $this->groupA->id, 'weekday' => '1', 'starts_at' => '07.30'],
            ['program_id' => '', 'learning_group_id' => '', 'weekday' => '', 'starts_at' => ''],
        ],
    ])->assertRedirect()->assertSessionHas('status', 'Kesepakatan jadwal dicatat (Belum Lengkap).');

    $agreement = ScheduleAgreement::query()->sole();
    $page = fn () => $this->get(route('admin.kesepakatan-kalender', ['sekolah' => $this->school->id, 'tahun' => '2026/2027', 'semester' => 'odd']));

    $page()->assertOk()
        ->assertSee('Belum Lengkap')
        ->assertSee('Belum diisi: berkas blangko')
        ->assertSee('07.30–08.40')
        ->assertSee('Lengkapi');

    $this->patch(route('admin.kesepakatan-kalender.agreements.update', [$this->school, $agreement]), [
        '_bag' => 'agreementEdit', 'agreement_id' => $agreement->id,
        ...collect(agreementPayload())->except(['academic_year', 'semester', 'rows'])->all(),
        'rows' => [['program_id' => (string) $this->dasar->id, 'learning_group_id' => (string) $this->groupA->id, 'weekday' => '1', 'starts_at' => '07.30']],
    ])->assertRedirect()->assertSessionHas('status', 'Kesepakatan disimpan (Lengkap).');

    $page()->assertOk()->assertSee('Ubah kesepakatan')->assertSee('blanko.pdf');
});

it('galat baris jadwal di halaman tampil pada dialog', function () {
    $this->withoutVite();
    actingAsRole(Role::Admin);
    agreementWorld();

    $this->withHeaders(['Accept' => 'text/html'])
        ->from(route('admin.kesepakatan-kalender', ['sekolah' => $this->school->id]))
        ->post(route('admin.kesepakatan-kalender.agreements.store', $this->school), [
            '_bag' => 'agreement', 'academic_year' => '2026/2027', 'semester' => 'odd',
            'rows' => [['program_id' => (string) $this->dasar->id, 'learning_group_id' => (string) $this->groupDraft->id, 'weekday' => '1', 'starts_at' => '07.30']],
        ])->assertRedirect()->assertSessionHasErrors(['rows.0.learning_group_id'], null, 'agreement');
});

// --- Hak akses ---

it('peran selain admin tidak dapat mengakses Kesepakatan & Kalender', function (Role $role) {
    actingAsRole($role);
    $agreement = ScheduleAgreement::factory()->for($this->school)->create();

    $this->getJson('/api/v1/national-holidays?year=2026')->assertForbidden();
    $this->getJson(agreementsUrl())->assertForbidden();
    $this->postJson(agreementsUrl(), ['academic_year' => '2026/2027', 'semester' => 'odd'])->assertForbidden();
    $this->patchJson(agreementsUrl()."/{$agreement->id}", ['note' => 'x'])->assertForbidden();
    $this->postJson(agreementsUrl()."/{$agreement->id}/revisions", ['note' => 'x'])->assertForbidden();
    $this->getJson(agreementsUrl()."/{$agreement->id}/blanko")->assertForbidden();
    $this->get('/admin/kesepakatan-kalender')->assertForbidden();
})->with('all_roles_except_admin');

it('tamu menerima 401', function () {
    $this->getJson("/api/v1/schools/{$this->school->id}/calendar?from=2026-11-01&to=2026-11-30")
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('dialog Tambah Kesepakatan menyiapkan satu baris per kelompok Final, dan baris kosong tidak menahan simpan', function () {
    $this->withoutVite();
    actingAsRole(Role::Admin);
    agreementWorld();
    $page = "/admin/kesepakatan-kalender?tab=kesepakatan&sekolah={$this->school->id}&tahun=2026/2027&semester=odd";

    $this->get($page)->assertOk()
        ->assertSee('name="rows[0][learning_group_id]" value="'.$this->groupA->id.'"', false)
        ->assertSee($this->groupA->label());

    $this->post(route('admin.kesepakatan-kalender.agreements.store', $this->school), [
        ...agreementPayload(['blanko' => null]),
        'rows' => [['program_id' => '', 'learning_group_id' => (string) $this->groupA->id, 'weekday' => '', 'starts_at' => '']],
    ])->assertRedirect()->assertSessionHas('status', 'Kesepakatan jadwal dicatat (Belum Lengkap).');
});

it('dialog Tambah Kesepakatan tanpa kelompok Final menyembunyikan baris jadwal dan memberi tautan ke Kelompok', function () {
    $this->withoutVite();
    actingAsRole(Role::Admin);
    agreementWorld();
    \App\Models\GroupDivision::query()->update(['status' => \App\Enums\GroupDivisionStatus::Draft]);

    $this->get("/admin/kesepakatan-kalender?tab=kesepakatan&sekolah={$this->school->id}&tahun=2026/2027&semester=odd")->assertOk()
        ->assertSee('Kelompok belum final. Simpan dulu, lalu lengkapi setelah kelompok selesai.')
        ->assertSee('Buka Kelompok');
});
