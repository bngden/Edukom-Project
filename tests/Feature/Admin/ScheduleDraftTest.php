<?php

use App\Domain\Calendar\SchoolHours;
use App\Enums\DeviceSource;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupDivisionStatus;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\AuditLog;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\NationalHoliday;
use App\Models\NonEffectiveDate;
use App\Models\Program;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\ScheduleDraft;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolCooperation;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Tutor;
use App\Models\TutorStatusChange;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    // Rabu, 25 Nov 2026. Pertemuan pada pekan-pekan berikutnya.
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    // Hanya parameter yang dipakai: durasi sesi (70) dan jeda antarsekolah (30).
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes']);

    $this->world = scheduleWorld();
});

/**
 * Sekolah lengkap dengan semua prasyarat jadwal terpenuhi: kerja sama berjalan, kesepakatan Lengkap, jam sekolah Senin–Jumat
 * 07.00–12.00, kelas 4A dengan 3 siswa dalam kelompok Final, program kelas 1–4 dari katalog, dan dua tentor.
 *
 * @return array<string, mixed>
 */
function scheduleWorld(?School $school = null): array
{
    $school ??= School::factory()->create(['name' => 'SD Negeri 2 Depok']);
    SchoolCooperation::factory()->for($school)->schoolComputer()->create(['academic_year' => '2026/2027', 'start_date' => '2026-07-13', 'end_date' => '2026-12-18']);
    $agreement = ScheduleAgreement::factory()->for($school)->filled()->create();
    SchoolHours::replace($school, '2026/2027', Semester::Odd, collect(range(1, 5))->map(fn ($d) => ['weekday' => $d, 'starts_at' => '07.00', 'ends_at' => '12.00'])->all());

    $class = SchoolClass::factory()->for($school)->create(['name' => '4A', 'grade' => 4, 'academic_year' => '2026/2027']);
    $division = GroupDivision::factory()->for($school)->create(['status' => GroupDivisionStatus::Final, 'finalized_on' => '2026-07-13']);
    $division->classes()->attach($class->id);
    $group = LearningGroup::query()->create(['group_division_id' => $division->id, 'name' => 'Kelompok A']);

    foreach (range(1, 3) as $i) {
        $student = Student::factory()->create();
        StudentEnrollment::factory()->for($school)->for($class, 'schoolClass')->for($student)
            ->create(['academic_year' => '2026/2027', 'started_on' => '2026-07-13', 'status' => EnrollmentStatus::Validated]);
        GroupMembership::query()->create(['learning_group_id' => $group->id, 'student_id' => $student->id, 'effective_from' => '2026-07-13']);
    }

    // Satu program katalog dipakai bersama bila scheduleWorld dipanggil untuk sekolah kedua.
    $program = Program::query()->firstWhere('code', 'TIK-DASAR') ?? Program::factory()->grades(1, 4)->create(['code' => 'TIK-DASAR']);
    ScheduleAgreementRow::query()->create([
        'schedule_agreement_id' => $agreement->id, 'program_id' => $program->id, 'learning_group_id' => $group->id,
        'weekday' => 1, 'starts_at' => '07:30:00',
    ]);

    return [
        'school' => $school, 'class' => $class, 'group' => $group, 'program' => $program,
        'tutor' => Tutor::factory()->create(['name' => 'Rizky Pratama']),
        'tutor2' => Tutor::factory()->create(['name' => 'Nadia Putri']),
    ];
}

/**
 * Isian draf: pola Senin 07.30 dari 30 Nov sampai 14 Des 2026 (3 Pertemuan), dasar koordinasi terisi.
 *
 * @param  array<string, mixed>  $w
 * @return array<string, mixed>
 */
function draftPayload(array $w, array $overrides = []): array
{
    return [
        'academic_year' => '2026/2027', 'semester' => 'odd',
        'program_id' => $w['program']->id, 'learning_group_id' => $w['group']->id,
        'tutor_id' => $w['tutor']->id, 'starts_at' => '07.30',
        'weekday' => 1, 'first_date' => '2026-11-30', 'last_date' => '2026-12-14',
        'coordination_notes' => [$w['tutor']->id => 'Dikonfirmasi lewat telepon 24 Nov.'],
        ...$overrides,
    ];
}

/**
 * Buat draf lewat API dan kembalikan data JSON-nya.
 *
 * @return array<string, mixed>
 */
function storeDraft(array $w, array $overrides = []): array
{
    return test()->postJson("/api/v1/schools/{$w['school']->id}/schedule-drafts", draftPayload($w, $overrides))->assertCreated()->json('data');
}

/**
 * Hasil satu pemeriksaan pada Pertemuan pertama draf.
 *
 * @param  array<string, mixed>  $data
 * @return array<string, mixed>
 */
function checkOf(array $data, string $key, int $meeting = 0): array
{
    return collect($data['meetings'][$meeting]['checks'])->firstWhere('key', $key);
}

/**
 * Terbitkan Pertemuan secara langsung (penerbitan lewat API menyusul pada TA2.3b).
 */
function publishedMeeting(array $w, Tutor $tutor, string $date, string $start, string $end, ?School $school = null, ?LearningGroup $group = null): Meeting
{
    $school ??= $w['school'];
    $draft = ScheduleDraft::query()->create([
        'school_id' => $school->id, 'academic_year' => '2026/2027', 'semester' => Semester::Odd,
        'program_id' => $w['program']->id, 'learning_group_id' => ($group ?? $w['group'])->id,
        'tutor_id' => $tutor->id, 'starts_at' => $start, 'first_date' => $date, 'last_date' => $date, 'status' => 'published',
    ]);
    $meeting = Meeting::query()->create([
        'schedule_draft_id' => $draft->id, 'school_id' => $school->id, 'program_id' => $w['program']->id,
        'learning_group_id' => ($group ?? $w['group'])->id, 'date' => $date, 'starts_at' => $start, 'ends_at' => $end,
        'status' => MeetingStatus::Published,
    ]);
    MeetingTutor::query()->create(['meeting_id' => $meeting->id, 'tutor_id' => $tutor->id, 'is_valid_assignment' => true]);

    return $meeting;
}

// --- Draf dan pembentukan Pertemuan ---

it('membentuk satu Pertemuan per tanggal pola dengan jam selesai dari durasi sesi', function () {
    actingAsRole(Role::Admin);

    $data = storeDraft($this->world);

    expect(array_column($data['meetings'], 'date'))->toBe(['2026-11-30', '2026-12-07', '2026-12-14']);
    expect($data['meetings'][0]['starts_at'])->toBe('07.30');
    expect($data['meetings'][0]['ends_at'])->toBe('08.40');
    expect($data['meetings'][0]['status'])->toBe('draft');
    expect(AuditLog::query()->where('action', 'schedule_draft.created')->where('subject_id', $this->world['school']->id)->exists())->toBeTrue();
});

it('semua pemeriksaan lolos bila prasyarat lengkap, dan draf dapat terbit', function () {
    actingAsRole(Role::Admin);

    $data = storeDraft($this->world);

    expect(collect($data['meetings'][0]['checks'])->pluck('result')->unique()->values()->all())->toBe(['passed']);
    expect($data['summary'])->toBe(['failed' => [], 'unchecked' => 0, 'publishable' => true]);
});

it('pola melewati libur nasional dan tanggal tidak efektif, dengan alasan', function () {
    actingAsRole(Role::Admin);
    NationalHoliday::factory()->create(['date' => '2026-12-07', 'name' => 'Libur contoh']);
    NonEffectiveDate::factory()->for($this->world['school'])->create(['starts_on' => '2026-12-14', 'ends_on' => '2026-12-18', 'description' => 'Penilaian Akhir Semester']);

    $data = storeDraft($this->world);

    expect(array_column($data['meetings'], 'date'))->toBe(['2026-11-30']);
    expect($data['skipped_dates'])->toBe([
        ['date' => '2026-12-07', 'reason' => 'Libur nasional: Libur contoh'],
        ['date' => '2026-12-14', 'reason' => 'Tanggal tidak efektif: Penilaian Akhir Semester'],
    ]);
});

it('mengubah draf tidak menggandakan Pertemuan dan mempertahankan id pada tanggal yang tetap', function () {
    actingAsRole(Role::Admin);
    $data = storeDraft($this->world);
    $firstId = $data['meetings'][0]['id'];

    $updated = $this->putJson("/api/v1/schools/{$this->world['school']->id}/schedule-drafts/{$data['id']}", draftPayload($this->world, ['last_date' => '2026-12-07', 'starts_at' => '08.00']))
        ->assertOk()->json('data');

    expect(array_column($updated['meetings'], 'date'))->toBe(['2026-11-30', '2026-12-07']);
    expect($updated['meetings'][0]['id'])->toBe($firstId);
    expect($updated['meetings'][0]['starts_at'])->toBe('08.00');
    expect(Meeting::query()->where('schedule_draft_id', $data['id'])->count())->toBe(2);
});

it('draf satu tanggal tanpa pola', function () {
    actingAsRole(Role::Admin);

    $data = storeDraft($this->world, ['weekday' => null, 'first_date' => '2026-12-02', 'last_date' => null]);

    expect(array_column($data['meetings'], 'date'))->toBe(['2026-12-02']);
});

it('validasi draf: tentor kedua berbeda, pola wajib tanggal akhir, dan tanggal di dalam semester', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $url = "/api/v1/schools/{$w['school']->id}/schedule-drafts";

    $this->postJson($url, draftPayload($w, ['second_tutor_id' => $w['tutor']->id]))->assertStatus(422)->assertJsonValidationErrors(['second_tutor_id']);
    $this->postJson($url, draftPayload($w, ['last_date' => null]))->assertStatus(422)->assertJsonValidationErrors(['last_date']);
    $this->postJson($url, draftPayload($w, ['last_date' => '2027-01-11']))->assertStatus(422)->assertJsonPath('errors.first_date.0', 'Tanggal di luar semester yang dipilih.');
    $this->postJson($url, draftPayload($w, ['starts_at' => '7.30']))->assertStatus(422)->assertJsonValidationErrors(['starts_at']);
});

it('draf boleh disimpan walau pemeriksaan belum terpenuhi', function () {
    actingAsRole(Role::Admin);

    $data = storeDraft($this->world, ['coordination_notes' => []]);

    expect($data['status'])->toBe('draft');
    expect($data['summary']['publishable'])->toBeFalse();
});

// --- Pemeriksaan a–k (AC-ADM-08.5) ---

it('a. kelompok dari pembagian Draf ditolak', function () {
    actingAsRole(Role::Admin);
    $this->world['group']->division->update(['status' => GroupDivisionStatus::Draft]);

    $check = checkOf(storeDraft($this->world), 'scope');

    expect($check['result'])->toBe('failed');
    expect($check['messages'])->toContain('Pembagian kelompok masih Draf; tetapkan Final terlebih dahulu.');
});

it('a. program nonaktif ditolak', function () {
    actingAsRole(Role::Admin);
    $data = storeDraft($this->world);
    $this->world['program']->forceFill(['is_active' => false])->save();

    $check = checkOf($this->getJson("/api/v1/schools/{$this->world['school']->id}/schedule-drafts/{$data['id']}")->json('data'), 'scope');

    expect($check['result'])->toBe('failed');
    expect($check['messages'])->toContain('Program TIK-DASAR sudah nonaktif.');
});

it('b. anggota kelompok di luar tingkat sasaran program ditampilkan namanya', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    // Siswa kelas 5B masuk kelompok, padahal program hanya untuk kelas 1–4.
    $c5b = SchoolClass::factory()->for($w['school'])->create(['name' => '5B', 'grade' => 5, 'academic_year' => '2026/2027']);
    $outsider = Student::factory()->named('Budi Luar')->create();
    StudentEnrollment::factory()->for($w['school'])->for($c5b, 'schoolClass')->for($outsider)->create(['academic_year' => '2026/2027', 'started_on' => '2026-07-13']);
    GroupMembership::query()->create(['learning_group_id' => $w['group']->id, 'student_id' => $outsider->id, 'effective_from' => '2026-07-13']);

    $check = checkOf(storeDraft($w), 'coverage');

    expect($check['result'])->toBe('failed');
    expect($check['messages'][0])->toBe('Siswa di luar sasaran TIK-DASAR (Kelas 1–4): Budi Luar.');
});

it('c. tanggal di luar masa kerja sama ditolak', function () {
    actingAsRole(Role::Admin);

    // Kerja sama berakhir 18 Des; Senin 21 Des di luar.
    $data = storeDraft($this->world, ['first_date' => '2026-12-21', 'last_date' => '2026-12-21']);

    expect(checkOf($data, 'agreement')['messages'])->toBe(['Tanggal di luar masa kerja sama sekolah.']);
});

it('c. kesepakatan Belum Lengkap atau belum dicatat ditolak', function () {
    actingAsRole(Role::Admin);
    $message = 'Belum ada kesepakatan jadwal berstatus Lengkap untuk semester ini.';

    // Blangko belum diunggah → Belum Lengkap (AC-AD-06.8).
    ScheduleAgreement::query()->update(['blanko_path' => null]);
    expect(checkOf(storeDraft($this->world), 'agreement')['messages'])->toContain($message);

    ScheduleAgreementRow::query()->delete();
    ScheduleAgreement::query()->delete();
    expect(checkOf(storeDraft($this->world, ['first_date' => '2026-12-07', 'last_date' => '2026-12-07']), 'agreement')['messages'])->toContain($message);
});

it('d. jam mulai yang sudah lewat ditolak', function () {
    actingAsRole(Role::Admin);

    // Rabu 25 Nov pukul 07.30, padahal sekarang 10.00.
    $data = storeDraft($this->world, ['weekday' => 3, 'first_date' => '2026-11-25', 'last_date' => '2026-12-02']);

    expect(checkOf($data, 'not_past', 0)['result'])->toBe('failed');
    expect(checkOf($data, 'not_past', 1)['result'])->toBe('passed');
});

it('e. tentor nonaktif pada tanggal Pertemuan ditolak', function () {
    actingAsRole(Role::Admin);
    TutorStatusChange::query()->forceCreate(['tutor_id' => $this->world['tutor']->id, 'status' => 'inactive', 'effective_from' => '2026-12-01', 'reason_code' => 'resign']);

    $data = storeDraft($this->world);

    expect(checkOf($data, 'tutor_active', 0)['result'])->toBe('passed');   // 30 Nov masih aktif
    expect(checkOf($data, 'tutor_active', 1)['messages'])->toBe(['Tentor nonaktif pada tanggal ini: Rizky Pratama.']);
});

it('f. bentrok tentor: irisan sebagian ditolak, bersentuhan tidak (contoh SRS AC-ADM-08.6)', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    // Tentor sudah terbit 08.00–09.10 pada 30 Nov di kelompok lain.
    $otherGroup = LearningGroup::query()->create(['group_division_id' => $w['group']->group_division_id, 'name' => 'Kelompok B']);
    publishedMeeting($w, $w['tutor'], '2026-11-30', '08:00:00', '09:10:00', group: $otherGroup);

    $single = ['weekday' => null, 'last_date' => null, 'first_date' => '2026-11-30'];

    expect(checkOf(storeDraft($w, [...$single, 'starts_at' => '09.00']), 'conflict')['messages'])->toBe(['Tentor Rizky Pratama sudah mengajar pada SD Negeri 2 Depok 08.00–09.10.']);
    expect(checkOf(storeDraft($w, [...$single, 'starts_at' => '09.10']), 'conflict')['result'])->toBe('passed');
});

it('f. bentrok kelompok ditolak walau tentornya berbeda', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    publishedMeeting($w, $w['tutor2'], '2026-11-30', '07:00:00', '08:10:00');

    $check = checkOf(storeDraft($w, ['weekday' => null, 'last_date' => null, 'first_date' => '2026-11-30']), 'conflict');

    expect($check['messages'])->toBe(['Kelompok sudah memiliki Pertemuan pada SD Negeri 2 Depok 07.00–08.10.']);
});

it('g. jeda antarsekolah kurang dari parameter ditolak', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $other = scheduleWorld(School::factory()->create(['name' => 'SD Kanisius']));
    // Tentor yang sama mengajar di sekolah lain sampai 07.10; draf mulai 07.30 → jeda 20 menit < 30.
    publishedMeeting($other, $w['tutor'], '2026-11-30', '06:00:00', '07:10:00', $other['school'], $other['group']);

    $check = checkOf(storeDraft($w, ['weekday' => null, 'last_date' => null, 'first_date' => '2026-11-30']), 'gap');

    expect($check['messages'])->toBe(['Jeda tentor Rizky Pratama ke SD Kanisius hanya 20 menit (minimal 30 menit).']);
});

it('h. di luar jam sekolah ditolak, dan jam sekolah yang belum dicatat Belum Diperiksa', function () {
    actingAsRole(Role::Admin);
    $single = ['weekday' => null, 'last_date' => null];

    // 11.00–12.10 melewati akhir jam sekolah 12.00.
    expect(checkOf(storeDraft($this->world, [...$single, 'first_date' => '2026-11-30', 'starts_at' => '11.00']), 'school_hours')['messages'])
        ->toBe(['Jam 11.00–12.10 tidak muat dalam satu rentang jam sekolah.']);

    SchoolHours::replace($this->world['school'], '2026/2027', Semester::Odd, []);
    $data = storeDraft($this->world, [...$single, 'first_date' => '2026-12-01']);

    expect(checkOf($data, 'school_hours')['result'])->toBe('unchecked');
    expect($data['summary']['publishable'])->toBeTrue();     // Belum Diperiksa tidak menghalangi (AC-ADM-08.7).
});

it('i–j. tentor tanpa dasar koordinasi ditolak (ketersediaan Belum Mengisi)', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;

    $data = storeDraft($w, ['second_tutor_id' => $w['tutor2']->id]);

    expect(checkOf($data, 'availability')['messages'])->toBe(['Ketersediaan Nadia Putri Belum Mengisi; catat dasar koordinasi dengan tentor.']);
    expect(array_column($data['meetings'][0]['tutors'], 'name'))->toBe(['Rizky Pratama', 'Nadia Putri']);
});

it('k. kebutuhan laptop Belum Diperiksa untuk sekolah berlaptop Edukom', function () {
    actingAsRole(Role::Admin);
    $this->world['school']->cooperations()->update(['device_source' => DeviceSource::EdukomLaptop->value]);

    $data = storeDraft($this->world);

    expect(checkOf($data, 'laptops')['result'])->toBe('unchecked');
    expect($data['summary']['unchecked'])->toBe(3);
    expect($data['summary']['publishable'])->toBeTrue();
});

// --- Nonaktif sekolah (AC-AD-01.12) ---

it('sebelum nonaktif Admin melihat Pertemuan yang belum lewat, dan penonaktifan tidak mengubahnya', function () {
    actingAsRole(Role::Admin);
    $school = $this->world['school'];
    $data = storeDraft($this->world);

    // Pertemuan pertama (30 Nov) dibuat sudah lewat dengan memajukan waktu ke 1 Des.
    $this->travelTo('2026-12-01 08:00:00');

    $this->getJson("/api/v1/schools/{$school->id}/upcoming-meetings")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.date', '2026-12-07')
        ->assertJsonPath('data.0.group_name', 'Kelompok A')
        ->assertJsonPath('data.0.status', MeetingStatus::Draft->value);

    $before = Meeting::query()->where('schedule_draft_id', $data['id'])->orderBy('id')->get(['id', 'date', 'status', 'starts_at'])->toArray();

    $this->postJson("/api/v1/schools/{$school->id}/deactivate", ['reason' => 'Kerja sama tidak dilanjutkan.'])->assertOk();

    expect(Meeting::query()->where('schedule_draft_id', $data['id'])->orderBy('id')->get(['id', 'date', 'status', 'starts_at'])->toArray())->toBe($before);
});

// --- Akses dan kepemilikan ---

it('draf sekolah lain tidak dapat dibuka lewat sekolah ini', function () {
    actingAsRole(Role::Admin);
    $other = scheduleWorld(School::factory()->create());
    $id = storeDraft($other)['id'];

    $this->getJson("/api/v1/schools/{$this->world['school']->id}/schedule-drafts/{$id}")->assertNotFound();
});

it('draf dapat dihapus selama belum terbit', function () {
    actingAsRole(Role::Admin);
    $id = storeDraft($this->world)['id'];

    $this->deleteJson("/api/v1/schools/{$this->world['school']->id}/schedule-drafts/{$id}")->assertNoContent();

    expect(Meeting::query()->where('schedule_draft_id', $id)->exists())->toBeFalse();
});

it('peran selain admin tidak dapat mengakses draf jadwal', function (Role $role) {
    actingAsRole($role);

    $this->getJson("/api/v1/schools/{$this->world['school']->id}/schedule-drafts")->assertForbidden();
})->with('all_roles_except_admin');

it('tamu menerima 401', function () {
    $this->getJson("/api/v1/schools/{$this->world['school']->id}/schedule-drafts")->assertUnauthorized();
});
