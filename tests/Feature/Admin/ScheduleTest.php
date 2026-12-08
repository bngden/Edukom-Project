<?php

use App\Domain\Calendar\SchoolHours;
use App\Enums\DeviceSource;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupDivisionStatus;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Enums\ScheduleStatus;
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
use App\Models\Schedule;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolCooperation;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Tutor;
use App\Models\TutorStatusChange;
use App\Models\User;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    // Rabu, 25 Nov 2026 pukul 10.00. Baris kesepakatan Senin 07.30 → Pertemuan 30 Nov, 7 Des, 14 Des.
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    // Durasi sesi 70 menit dan jeda antarsekolah 30 menit.
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes']);

    $this->world = scheduleWorld();
});

/**
 * Sekolah dengan semua prasyarat: kerja sama 13 Jul–18 Des (komputer sekolah), jam sekolah Senin–Jumat 07.00–12.00,
 * kelompok Final berisi 3 siswa, dan kesepakatan Lengkap (13 Jul–18 Des) dengan satu baris Senin 07.30.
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

    $program = Program::query()->firstWhere('code', 'TIK-DASAR') ?? Program::factory()->grades(1, 4)->create(['code' => 'TIK-DASAR']);
    $row = addAgreementRow($agreement, $group, $program, 1, '07:30:00');

    return [
        'school' => $school, 'agreement' => $agreement, 'row' => $row, 'group' => $group, 'program' => $program,
        'tutor' => Tutor::factory()->create(['name' => 'Rizky Pratama']),
        'tutor2' => Tutor::factory()->create(['name' => 'Nadia Putri']),
    ];
}

function addAgreementRow(ScheduleAgreement $agreement, LearningGroup $group, Program $program, int $weekday, string $startsAt): ScheduleAgreementRow
{
    return ScheduleAgreementRow::query()->create([
        'schedule_agreement_id' => $agreement->id, 'program_id' => $program->id, 'learning_group_id' => $group->id,
        'weekday' => $weekday, 'starts_at' => $startsAt,
    ]);
}

function scheduleUrl(array $w, ?int $scheduleId = null, string $suffix = ''): string
{
    return "/api/v1/schools/{$w['school']->id}/schedules".($scheduleId ? "/{$scheduleId}" : '').$suffix;
}

/**
 * @return array<string, mixed>
 */
function createSchedule(array $w): array
{
    return test()->postJson(scheduleUrl($w), ['schedule_agreement_id' => $w['agreement']->id])->assertCreated()->json('data');
}

/**
 * Tunjuk tentor untuk satu baris (bawaan: tentor utama dengan dasar koordinasi) dan kembalikan data jadwal.
 *
 * @return array<string, mixed>
 */
function assignRow(array $w, int $scheduleId, array $overrides = [], ?ScheduleAgreementRow $row = null): array
{
    $payload = ['tutor_id' => $w['tutor']->id, 'coordination_notes' => [$w['tutor']->id => 'Dikonfirmasi lewat telepon 24 Nov.'], ...$overrides];

    return test()->putJson(scheduleUrl($w, $scheduleId, '/rows/'.($row ?? $w['row'])->id), $payload)->assertOk()->json('data');
}

/**
 * Jadwal baru dengan baris utama sudah diberi tentor.
 *
 * @return array<string, mixed>
 */
function assignedSchedule(array $w, array $overrides = []): array
{
    return assignRow($w, createSchedule($w)['id'], $overrides);
}

function checkOf(array $data, string $key, int $meeting = 0): array
{
    return collect($data['meetings'][$meeting]['checks'])->firstWhere('key', $key);
}

function refreshSchedule(array $w, int $id): array
{
    return test()->getJson(scheduleUrl($w, $id))->assertOk()->json('data');
}

/**
 * Pertemuan lain (jadwal lain) pada sekolah, kelompok, dan tentor tertentu.
 */
function otherMeeting(School $school, LearningGroup $group, Tutor $tutor, string $date, string $start, string $end, MeetingStatus $status = MeetingStatus::Published): Meeting
{
    $agreement = ScheduleAgreement::factory()->for($school)->create();
    $schedule = Schedule::query()->create([
        'school_id' => $school->id, 'schedule_agreement_id' => $agreement->id, 'academic_year' => '2026/2027',
        'semester' => Semester::Odd, 'status' => ScheduleStatus::Published,
    ]);
    $meeting = Meeting::query()->create([
        'schedule_id' => $schedule->id, 'school_id' => $school->id, 'program_id' => Program::query()->value('id'),
        'learning_group_id' => $group->id, 'date' => $date, 'starts_at' => $start, 'ends_at' => $end, 'status' => $status,
    ]);
    MeetingTutor::query()->create(['meeting_id' => $meeting->id, 'tutor_id' => $tutor->id, 'is_valid_assignment' => true]);

    return $meeting;
}

function otherGroup(array $w, string $name = 'Kelompok B'): LearningGroup
{
    return LearningGroup::query()->create(['group_division_id' => $w['group']->group_division_id, 'name' => $name]);
}

// --- Membuat jadwal dari kesepakatan (AC-AD-07.1, 07.2) ---

it('membuat jadwal dari kesepakatan Lengkap dan menampilkan kelompok yang belum memiliki Pertemuan', function () {
    actingAsRole(Role::Admin);

    $data = createSchedule($this->world);

    expect($data['status'])->toBe('draft')
        ->and($data['rows'])->toHaveCount(1)
        ->and($data['rows'][0])->toMatchArray(['weekday_label' => 'Senin', 'starts_at' => '07.30', 'assigned' => false])
        ->and($data['rows'][0]['program']['code'])->toBe('TIK-DASAR')
        ->and($data['unassigned'][0]['group']['name'])->toBe('Kelompok A')
        ->and($data['meetings'])->toBe([]);
    expect(AuditLog::query()->where('action', 'schedule.created')->where('subject_id', $this->world['school']->id)->exists())->toBeTrue();
});

it('menolak kesepakatan Belum Lengkap, versi lama, dan jadwal ganda', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;

    $w['agreement']->update(['blanko_path' => null]);
    $this->postJson(scheduleUrl($w), ['schedule_agreement_id' => $w['agreement']->id])->assertStatus(409)->assertJsonPath('code', 'AGREEMENT_INCOMPLETE');

    $w['agreement']->update(['blanko_path' => 'blanko/contoh.pdf']);
    $newer = ScheduleAgreement::factory()->for($w['school'])->filled()->create(['supersedes_id' => $w['agreement']->id]);
    $this->postJson(scheduleUrl($w), ['schedule_agreement_id' => $w['agreement']->id])->assertStatus(409)->assertJsonPath('code', 'AGREEMENT_SUPERSEDED');

    $newer->delete();
    createSchedule($w);
    $this->postJson(scheduleUrl($w), ['schedule_agreement_id' => $w['agreement']->id])->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_EXISTS');
});

it('kesepakatan sekolah lain tidak dapat dipakai', function () {
    actingAsRole(Role::Admin);
    $other = scheduleWorld(School::factory()->create());

    $this->postJson(scheduleUrl($this->world), ['schedule_agreement_id' => $other['agreement']->id])->assertNotFound();
});

// --- Menunjuk tentor dan pembentukan Pertemuan (AC-AD-07.3, 07.4) ---

it('membentuk Pertemuan setiap pekan dengan jam selesai dari durasi sesi, dan semua pemeriksaan lolos', function () {
    actingAsRole(Role::Admin);

    $data = assignedSchedule($this->world);

    expect(array_column($data['meetings'], 'date'))->toBe(['2026-11-30', '2026-12-07', '2026-12-14'])
        ->and($data['meetings'][0])->toMatchArray(['starts_at' => '07.30', 'ends_at' => '08.40', 'status' => 'draft'])
        ->and($data['rows'][0])->toMatchArray(['assigned' => true, 'ends_at' => '08.40', 'meeting_count' => 3, 'failed_count' => 0])
        ->and($data['unassigned'])->toBe([])
        ->and(collect($data['meetings'][0]['checks'])->pluck('key')->all())->toHaveCount(10)
        ->and(collect($data['meetings'])->flatMap(fn ($m) => array_column($m['checks'], 'result'))->unique()->values()->all())->toBe(['passed'])
        ->and($data['summary'])->toBe(['failed' => [], 'unchecked' => 0, 'passed' => true]);

    // Senin 13 Jul–23 Nov sudah lewat saat jadwal disusun.
    $skipped = collect($data['rows'][0]['skipped_dates']);
    expect($skipped)->toHaveCount(20)
        ->and($skipped->first())->toBe(['date' => '2026-07-13', 'reason' => 'Sudah lewat saat jadwal disusun']);
});

it('melewati libur nasional dan tanggal tidak efektif beserta alasannya', function () {
    actingAsRole(Role::Admin);
    NationalHoliday::factory()->create(['date' => '2026-12-07', 'name' => 'Libur contoh']);
    NonEffectiveDate::factory()->for($this->world['school'])->create(['starts_on' => '2026-12-14', 'ends_on' => '2026-12-18', 'description' => 'Penilaian Akhir Semester']);

    $data = assignedSchedule($this->world);

    expect(array_column($data['meetings'], 'date'))->toBe(['2026-11-30'])
        ->and(collect($data['rows'][0]['skipped_dates'])->slice(-2)->values()->all())->toBe([
            ['date' => '2026-12-07', 'reason' => 'Libur nasional: Libur contoh'],
            ['date' => '2026-12-14', 'reason' => 'Tanggal tidak efektif: Penilaian Akhir Semester'],
        ]);
});

it('menunjuk ulang tentor tidak menggandakan Pertemuan dan mempertahankan id', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $data = assignedSchedule($w);
    $ids = array_column($data['meetings'], 'id');

    $updated = assignRow($w, $data['id'], [
        'tutor_id' => $w['tutor2']->id, 'second_tutor_id' => $w['tutor']->id,
        'coordination_notes' => [$w['tutor2']->id => 'WA 24 Nov', $w['tutor']->id => 'Telepon 24 Nov'],
    ]);

    expect(array_column($updated['meetings'], 'id'))->toBe($ids)
        ->and(array_column($updated['meetings'][0]['tutors'], 'name'))->toBe(['Nadia Putri', 'Rizky Pratama'])
        ->and(Meeting::query()->count())->toBe(3)
        ->and(AuditLog::query()->where('action', 'schedule.row_assigned')->count())->toBe(2);
});

it('tentor kedua harus berbeda dan tentor wajib terdaftar', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = createSchedule($w)['id'];
    $url = scheduleUrl($w, $id, '/rows/'.$w['row']->id);

    $this->putJson($url, ['tutor_id' => $w['tutor']->id, 'second_tutor_id' => $w['tutor']->id])->assertStatus(422)->assertJsonValidationErrors(['second_tutor_id']);
    $this->putJson($url, ['tutor_id' => 999999])->assertStatus(422)->assertJsonValidationErrors(['tutor_id']);
    $this->putJson($url, [])->assertStatus(422)->assertJsonValidationErrors(['tutor_id']);
});

it('baris kesepakatan lain tidak dapat dipakai pada jadwal ini', function () {
    actingAsRole(Role::Admin);
    $other = scheduleWorld(School::factory()->create());
    $id = createSchedule($this->world)['id'];

    $this->putJson(scheduleUrl($this->world, $id, '/rows/'.$other['row']->id), ['tutor_id' => $this->world['tutor']->id])->assertNotFound();
});

it('mengosongkan baris menghapus Pertemuan Drafnya', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $data = assignedSchedule($w);

    $cleared = $this->deleteJson(scheduleUrl($w, $data['id'], '/rows/'.$w['row']->id))->assertOk()->json('data');

    expect($cleared['meetings'])->toBe([])
        ->and($cleared['unassigned'])->toHaveCount(1)
        ->and(Meeting::query()->exists())->toBeFalse();
});

it('jadwal Draf boleh disimpan walau ada Pertemuan Tidak Lolos', function () {
    actingAsRole(Role::Admin);

    $data = assignedSchedule($this->world, ['coordination_notes' => []]);

    expect($data['status'])->toBe('draft')
        ->and($data['summary']['passed'])->toBeFalse()
        ->and($data['summary']['failed'])->toHaveCount(3)
        ->and($data['rows'][0]['failed_count'])->toBe(3);
});

// --- Sepuluh pemeriksaan (AC-AD-07.5): contoh Lolos dan Tidak Lolos ---

it('1. bentrok tentor: irisan sebagian Tidak Lolos, bersentuhan Lolos, Pertemuan dibatalkan diabaikan', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $b = otherGroup($w);
    otherMeeting($w['school'], $b, $w['tutor'], '2026-11-30', '08:00:00', '09:10:00', MeetingStatus::Ready);
    otherMeeting($w['school'], $b, $w['tutor'], '2026-12-07', '06:20:00', '07:30:00');
    otherMeeting($w['school'], $b, $w['tutor'], '2026-12-14', '07:30:00', '08:40:00', MeetingStatus::Cancelled);

    $data = assignedSchedule($w);

    expect(checkOf($data, 'tutor_conflict', 0))->toMatchArray(['result' => 'failed', 'messages' => ['Tentor Rizky Pratama sudah mengajar di SD Negeri 2 Depok pukul 08.00–09.10.']])
        ->and(checkOf($data, 'tutor_conflict', 1)['result'])->toBe('passed')
        ->and(checkOf($data, 'tutor_conflict', 2)['result'])->toBe('passed');
});

it('1. bentrok tentor di dalam jadwal yang sama ikut diperiksa', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $second = addAgreementRow($w['agreement'], otherGroup($w), $w['program'], 1, '08:00:00');
    $id = createSchedule($w)['id'];
    assignRow($w, $id);

    $data = assignRow($w, $id, [], $second);

    expect(collect($data['meetings'])->every(fn ($m) => collect($m['checks'])->firstWhere('key', 'tutor_conflict')['result'] === 'failed'))->toBeTrue();
});

it('2. bentrok kelompok Tidak Lolos walau tentornya berbeda', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    otherMeeting($w['school'], $w['group'], $w['tutor2'], '2026-11-30', '07:00:00', '08:10:00', MeetingStatus::Draft);

    $data = assignedSchedule($w);

    expect(checkOf($data, 'group_conflict', 0)['messages'])->toBe(['Kelompok sudah memiliki Pertemuan pukul 07.00–08.10.'])
        ->and(checkOf($data, 'group_conflict', 1)['result'])->toBe('passed')
        ->and(checkOf($data, 'tutor_conflict', 0)['result'])->toBe('passed');
});

it('3. jeda antarsekolah kurang dari parameter Tidak Lolos, cukup Lolos', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $other = scheduleWorld(School::factory()->create(['name' => 'SD Kanisius']));
    otherMeeting($other['school'], $other['group'], $w['tutor'], '2026-11-30', '06:00:00', '07:10:00');
    otherMeeting($other['school'], $other['group'], $w['tutor'], '2026-12-07', '05:50:00', '07:00:00');

    $data = assignedSchedule($w);

    expect(checkOf($data, 'gap', 0)['messages'])->toBe(['Jeda tentor Rizky Pratama dengan Pertemuan di SD Kanisius hanya 20 menit (minimal 30 menit).'])
        ->and(checkOf($data, 'gap', 1)['result'])->toBe('passed');
});

it('4. tentor yang tidak berstatus Aktif pada tanggal Pertemuan Tidak Lolos', function () {
    actingAsRole(Role::Admin);
    TutorStatusChange::query()->forceCreate(['tutor_id' => $this->world['tutor']->id, 'status' => 'inactive', 'effective_from' => '2026-12-01', 'reason_code' => 'resign']);

    $data = assignedSchedule($this->world);

    expect(checkOf($data, 'tutor_active', 0)['result'])->toBe('passed')
        ->and(checkOf($data, 'tutor_active', 1)['messages'])->toBe(['Tentor tidak berstatus Aktif pada tanggal ini: Rizky Pratama.']);
});

it('5. tentor Belum Mengisi tanpa dasar koordinasi Tidak Lolos, dengan dasar koordinasi Lolos', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;

    $data = assignedSchedule($w, ['second_tutor_id' => $w['tutor2']->id]);

    expect(checkOf($data, 'availability')['messages'])->toBe(['Ketersediaan Nadia Putri Belum Mengisi; catat dasar koordinasi dengan tentor.'])
        ->and($data['meetings'][0]['tutors'][0]['availability_unconfirmed'])->toBeTrue();

    $data = assignRow($w, $data['id'], ['second_tutor_id' => $w['tutor2']->id, 'coordination_notes' => [$w['tutor']->id => 'Telepon', $w['tutor2']->id => 'WA']]);
    expect(checkOf($data, 'availability')['result'])->toBe('passed');
});

it('6. tanggal di luar masa kerja sama Tidak Lolos', function () {
    actingAsRole(Role::Admin);
    // Kesepakatan sampai 31 Des, kerja sama berakhir 18 Des → Senin 21 dan 28 Des di luar.
    $this->world['agreement']->update(['ends_on' => '2026-12-31']);

    $data = assignedSchedule($this->world);

    expect(array_column($data['meetings'], 'date'))->toBe(['2026-11-30', '2026-12-07', '2026-12-14', '2026-12-21', '2026-12-28'])
        ->and(checkOf($data, 'cooperation', 2)['result'])->toBe('passed')
        ->and(checkOf($data, 'cooperation', 3)['messages'])->toBe(['Tanggal di luar masa kerja sama sekolah.']);
});

it('7. libur atau tanggal tidak efektif yang dicatat setelah penyusunan Tidak Lolos', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = assignedSchedule($w)['id'];
    NationalHoliday::factory()->create(['date' => '2026-11-30', 'name' => 'Libur contoh']);
    NonEffectiveDate::factory()->for($w['school'])->create(['starts_on' => '2026-12-07', 'ends_on' => '2026-12-07', 'description' => 'Rapat guru']);

    $data = refreshSchedule($w, $id);

    expect(checkOf($data, 'calendar', 0)['messages'])->toBe(['Libur nasional: Libur contoh.'])
        ->and(checkOf($data, 'calendar', 1)['messages'])->toBe(['Tanggal tidak efektif: Rapat guru.'])
        ->and(checkOf($data, 'calendar', 2)['result'])->toBe('passed');
});

it('8. di luar jam sekolah atau jam sekolah belum dicatat Tidak Lolos', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = assignedSchedule($w)['id'];
    expect(checkOf(refreshSchedule($w, $id), 'school_hours')['result'])->toBe('passed');

    SchoolHours::replace($w['school'], '2026/2027', Semester::Odd, [['weekday' => 1, 'starts_at' => '07.00', 'ends_at' => '08.00']]);
    expect(checkOf(refreshSchedule($w, $id), 'school_hours')['messages'])->toBe(['Pukul 07.30–08.40 di luar jam sekolah.']);

    SchoolHours::replace($w['school'], '2026/2027', Semester::Odd, []);
    expect(checkOf(refreshSchedule($w, $id), 'school_hours')['messages'])->toBe(['Jam sekolah hari Senin belum dicatat.']);
});

it('9. Pertemuan yang jam mulainya sudah lewat Tidak Lolos', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = assignedSchedule($w)['id'];

    $this->travelTo('2026-11-30 08:00:00');
    $data = refreshSchedule($w, $id);

    expect(checkOf($data, 'not_past', 0)['messages'])->toBe(['Jam mulai 30-11-2026 07.30 sudah lewat.'])
        ->and(checkOf($data, 'not_past', 1)['result'])->toBe('passed');
});

it('10. laptop Belum Diperiksa untuk Laptop Edukom dan tidak menyebabkan Tidak Lolos', function () {
    actingAsRole(Role::Admin);
    $this->world['school']->cooperations()->update(['device_source' => DeviceSource::EdukomLaptop->value]);

    $data = assignedSchedule($this->world);

    expect(checkOf($data, 'laptops'))->toMatchArray(['result' => 'unchecked', 'result_label' => 'Belum Diperiksa'])
        ->and($data['summary'])->toBe(['failed' => [], 'unchecked' => 3, 'passed' => true]);
});

it('10. laptop Lolos untuk sekolah dengan komputer sendiri', function () {
    actingAsRole(Role::Admin);

    expect(checkOf(assignedSchedule($this->world), 'laptops')['result'])->toBe('passed');
});

// --- Selesaikan Penyusunan (AC-AD-07.9, 07.10) ---

it('Selesaikan Penyusunan ditolak bila masih ada kelompok tanpa Pertemuan', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    addAgreementRow($w['agreement'], otherGroup($w), $w['program'], 2, '07:30:00');
    $id = assignedSchedule($w)['id'];

    $this->postJson(scheduleUrl($w, $id, '/complete'))->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_ROWS_UNASSIGNED');
});

it('Selesaikan Penyusunan ditolak selama ada Pertemuan Tidak Lolos, beserta daftarnya', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $data = assignedSchedule($w, ['coordination_notes' => []]);

    $response = $this->postJson(scheduleUrl($w, $data['id'], '/complete'))->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_HAS_FAILED_MEETINGS');

    expect($response->json('errors.meetings'))->toHaveCount(3)
        ->and(Schedule::query()->find($data['id'])->status)->toBe(ScheduleStatus::Draft);
});

it('Selesaikan Penyusunan mengubah jadwal dan Pertemuan menjadi Siap Terbit lalu terkunci', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $w['school']->cooperations()->update(['device_source' => DeviceSource::EdukomLaptop->value]);
    $id = assignedSchedule($w)['id'];

    $data = $this->postJson(scheduleUrl($w, $id, '/complete'))->assertOk()->json('data');

    expect($data['status'])->toBe('ready')
        ->and($data['status_label'])->toBe('Siap Terbit')
        ->and(array_unique(array_column($data['meetings'], 'status')))->toBe(['ready'])
        ->and(AuditLog::query()->where('action', 'schedule.completed')->exists())->toBeTrue();

    $this->putJson(scheduleUrl($w, $id, '/rows/'.$w['row']->id), ['tutor_id' => $w['tutor2']->id])->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_NOT_DRAFT');
    $this->deleteJson(scheduleUrl($w, $id, '/rows/'.$w['row']->id))->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_NOT_DRAFT');
    $this->postJson(scheduleUrl($w, $id, '/complete'))->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_NOT_DRAFT');
});

// --- Kesepakatan versi baru (D13) ---

it('versi baru kesepakatan memindahkan jadwal Draf: baris sama membawa tentor, baris hilang dihapus, baris baru tanpa Pertemuan', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $groupB = otherGroup($w);
    $rowB = addAgreementRow($w['agreement'], $groupB, $w['program'], 2, '07:30:00');
    $id = createSchedule($w)['id'];
    assignRow($w, $id);
    assignRow($w, $id, [], $rowB);

    // Versi baru: baris Senin tetap, baris Selasa diganti Kamis, tanggal akhir dimajukan ke 11 Des.
    $this->postJson("/api/v1/schools/{$w['school']->id}/schedule-agreements/{$w['agreement']->id}/revisions", [
        'ends_on' => '2026-12-11',
        'note' => 'Sekolah memindah kelompok B ke Kamis',
        'rows' => [
            ['program_id' => $w['program']->id, 'learning_group_id' => $w['group']->id, 'weekday' => 1, 'starts_at' => '07.30'],
            ['program_id' => $w['program']->id, 'learning_group_id' => $groupB->id, 'weekday' => 4, 'starts_at' => '07.30'],
        ],
    ])->assertCreated();

    $schedule = Schedule::query()->find($id);
    $newAgreement = ScheduleAgreement::query()->where('supersedes_id', $w['agreement']->id)->sole();
    $data = refreshSchedule($w, $id);

    expect($schedule->schedule_agreement_id)->toBe($newAgreement->id)
        ->and($data['rows'])->toHaveCount(2)
        ->and(collect($data['rows'])->firstWhere('weekday', 1))->toMatchArray(['assigned' => true, 'meeting_count' => 2])
        ->and(collect($data['rows'])->firstWhere('weekday', 1)['tutors'][0]['name'])->toBe('Rizky Pratama')
        ->and(collect($data['rows'])->firstWhere('weekday', 4)['assigned'])->toBeFalse()
        ->and(array_column($data['meetings'], 'date'))->toBe(['2026-11-30', '2026-12-07'])
        ->and(checkOf($data, 'availability')['result'])->toBe('passed')
        ->and(AuditLog::query()->where('action', 'schedule.agreement_revised')->exists())->toBeTrue();
});

it('kesepakatan tidak dapat diubah bila jadwalnya sudah Siap Terbit', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = assignedSchedule($w)['id'];
    $this->postJson(scheduleUrl($w, $id, '/complete'))->assertOk();

    $this->postJson("/api/v1/schools/{$w['school']->id}/schedule-agreements/{$w['agreement']->id}/revisions", ['note' => 'Ganti jam'])
        ->assertStatus(409)->assertJsonPath('code', 'AGREEMENT_SCHEDULED');

    expect(ScheduleAgreement::query()->count())->toBe(1);

    $this->withoutVite()->withHeaders(['Accept' => 'text/html'])
        ->get(route('admin.kesepakatan-kalender', ['sekolah' => $w['school']->id, 'tahun' => '2026/2027', 'semester' => 'odd']))
        ->assertOk()->assertSee('Jadwal sudah Siap Terbit')->assertDontSee('Ubah (catat versi baru)');
});

// --- Panel tentor (AC-AD-07.2) ---

it('panel tentor menampilkan tentor Aktif, ketersediaan, dan Pertemuan di sekolah lain', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $other = scheduleWorld(School::factory()->create(['name' => 'SD Kanisius']));
    otherMeeting($other['school'], $other['group'], $w['tutor2'], '2026-12-01', '09:00:00', '10:10:00');
    otherMeeting($other['school'], $other['group'], $w['tutor2'], '2026-12-08', '09:00:00', '10:10:00');
    $gone = Tutor::factory()->create(['name' => 'Tentor Keluar']);
    TutorStatusChange::query()->forceCreate(['tutor_id' => $gone->id, 'status' => 'inactive', 'effective_from' => '2026-11-01', 'reason_code' => 'resign']);
    $id = createSchedule($w)['id'];

    $tutors = collect($this->getJson(scheduleUrl($w, $id, '/tutors'))->assertOk()->json('data'))->keyBy('id');

    expect($tutors->has($gone->id))->toBeFalse()
        ->and($tutors[$w['tutor2']->id]['availability'])->toBe('Belum Mengisi')
        ->and($tutors[$w['tutor2']->id]['other_schools'])->toBe([['weekday' => 'Selasa', 'time' => '09.00–10.10', 'school' => 'SD Kanisius']])
        ->and($tutors[$w['tutor']->id]['other_schools'])->toBe([]);
});

// --- Nonaktif sekolah (AC-AD-01.12) ---

it('sebelum nonaktif Admin melihat Pertemuan yang belum lewat, dan penonaktifan tidak mengubahnya', function () {
    actingAsRole(Role::Admin);
    $school = $this->world['school'];
    assignedSchedule($this->world);

    $this->travelTo('2026-12-01 08:00:00');

    $this->getJson("/api/v1/schools/{$school->id}/upcoming-meetings")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.date', '2026-12-07')
        ->assertJsonPath('data.0.group_name', 'Kelompok A')
        ->assertJsonPath('data.0.status', MeetingStatus::Draft->value);

    $before = Meeting::query()->orderBy('id')->get(['id', 'date', 'status', 'starts_at'])->toArray();

    $this->postJson("/api/v1/schools/{$school->id}/deactivate", ['reason' => 'Kerja sama tidak dilanjutkan.'])->assertOk();

    expect(Meeting::query()->orderBy('id')->get(['id', 'date', 'status', 'starts_at'])->toArray())->toBe($before);
});

// --- Halaman /admin/jadwal ---

it('halaman jadwal: susun dari kesepakatan, tunjuk tentor, lalu selesaikan penyusunan', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    actingAsRole(Role::Admin);
    $w = $this->world;
    $page = route('admin.jadwal', ['sekolah' => $w['school']->id, 'tahun' => '2026/2027', 'semester' => 'odd']);

    $this->get($page)->assertOk()->assertSee('Susun jadwal')->assertDontSee('Halaman ini belum tersedia');

    $this->post(route('admin.jadwal.store', $w['school']), ['schedule_agreement_id' => $w['agreement']->id])->assertRedirect()->assertSessionHas('status');
    $schedule = Schedule::query()->sole();

    $this->get($page)->assertOk()->assertSee('Kelompok tanpa Pertemuan')->assertSee('Belum ada tentor')->assertSee('Rizky Pratama');

    // Tanpa dasar koordinasi: Pertemuan Tidak Lolos dan Selesaikan ditolak.
    $this->put(route('admin.jadwal.rows.assign', [$w['school'], $schedule]), ['row_id' => $w['row']->id, 'tutor_id' => $w['tutor']->id])
        ->assertRedirect()->assertSessionHas('status', 'Tentor ditunjuk; 3 Pertemuan dibentuk.');
    $this->get($page)->assertSee('Pertemuan Tidak Lolos')->assertSee('Belum Mengisi; catat dasar koordinasi');
    $this->post(route('admin.jadwal.complete', [$w['school'], $schedule]))->assertRedirect()->assertSessionHasErrorsIn('complete', ['general']);

    $this->put(route('admin.jadwal.rows.assign', [$w['school'], $schedule]), ['row_id' => $w['row']->id, 'tutor_id' => $w['tutor']->id, 'note_1' => 'Telepon 24 Nov'])
        ->assertRedirect();
    $this->post(route('admin.jadwal.complete', [$w['school'], $schedule]))->assertRedirect()->assertSessionHas('status');

    expect($schedule->refresh()->status)->toBe(ScheduleStatus::Ready);
    $this->get($page)->assertOk()->assertSee('Siap Terbit')->assertDontSee('Selesaikan Penyusunan</button>', false);
});

it('halaman jadwal: tentor kedua sama ditolak pada dialog', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    actingAsRole(Role::Admin);
    $w = $this->world;
    $this->post(route('admin.jadwal.store', $w['school']), ['schedule_agreement_id' => $w['agreement']->id]);
    $schedule = Schedule::query()->sole();

    $this->put(route('admin.jadwal.rows.assign', [$w['school'], $schedule]), ['row_id' => $w['row']->id, 'tutor_id' => $w['tutor']->id, 'second_tutor_id' => $w['tutor']->id])
        ->assertSessionHasErrorsIn('assign', ['second_tutor_id']);
});

it('peran selain admin tidak dapat membuka halaman jadwal', function (Role $role) {
    actingAsRole($role);

    $this->get('/admin/jadwal')->assertForbidden();
})->with('all_roles_except_admin');

// --- Penerbitan (AD-08) ---

/**
 * Jadwal Siap Terbit dengan satu baris Senin 07.30 (3 Pertemuan). $laptop: sekolah memakai Laptop Edukom.
 */
function readySchedule(array $w, bool $laptop = false): int
{
    if ($laptop) {
        $w['school']->cooperations()->update(['device_source' => DeviceSource::EdukomLaptop->value]);
    }
    $id = assignedSchedule($w)['id'];
    test()->postJson(scheduleUrl($w, $id, '/complete'))->assertOk();

    return $id;
}

function tutorAccount(Tutor $tutor): User
{
    $user = User::factory()->create(['role' => Role::Tentor]);
    $tutor->forceFill(['user_id' => $user->id])->save();

    return $user;
}

it('pratinjau: Pertemuan dibanding target, beban tentor per pekan, kebutuhan laptop, dan rekap pemeriksaan', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $w['program']->forceFill(['planned_meetings' => 16])->save();
    $w['group']->division->forceFill(['students_per_laptop' => 2])->save();
    $b = otherGroup($w);
    GroupMembership::query()->create(['learning_group_id' => $b->id, 'student_id' => Student::factory()->create()->id, 'effective_from' => '2026-07-13']);
    $row2 = addAgreementRow($w['agreement'], $b, $w['program'], 1, '08:00:00');
    $w['school']->cooperations()->update(['device_source' => DeviceSource::EdukomLaptop->value]);
    $id = assignedSchedule($w)['id'];
    assignRow($w, $id, ['tutor_id' => $w['tutor2']->id, 'coordination_notes' => [$w['tutor2']->id => 'Telepon.']], $row2);
    $this->postJson(scheduleUrl($w, $id, '/complete'))->assertOk();

    $data = $this->getJson(scheduleUrl($w, $id, '/preview'))->assertOk()->json('data');

    expect($data['targets'])->toHaveCount(2)
        ->and($data['targets'][0])->toMatchArray(['group' => 'Kelompok A', 'program' => 'TIK-DASAR', 'count' => 3, 'target' => 16, 'shortfall' => 13])
        ->and($data['tutor_weeks']['weeks'])->toBe(['2026-11-30', '2026-12-07', '2026-12-14'])
        ->and($data['tutor_weeks']['tutors'][1])->toMatchArray(['name' => 'Rizky Pratama', 'max' => 1])
        // 3 siswa ÷ 2 = 2 laptop, ditambah Kelompok B 1 laptop karena 07.30–08.40 bertumpuk dengan 08.00–09.10.
        ->and($data['laptops']['dates'][0])->toMatchArray(['date' => '2026-11-30', 'need' => 3, 'overlap' => true, 'groups' => ['Kelompok A', 'Kelompok B'], 'time' => '08.00–08.40'])
        ->and($data['laptops']['school_devices'])->toBeFalse()
        ->and($data['unchecked_laptops'])->toBe(6)
        ->and($data['passed_meetings'])->toBe(6)
        ->and(collect($data['checks'])->firstWhere('key', 'laptops'))->toMatchArray(['unchecked' => 6, 'failed' => 0]);
});

it('pratinjau: sekolah dengan perangkat sekolah tidak menghitung laptop', function () {
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world);

    $this->getJson(scheduleUrl($this->world, $id, '/preview'))->assertOk()
        ->assertJsonPath('data.laptops.school_devices', true)->assertJsonPath('data.laptops.dates', [])->assertJsonPath('data.unchecked_laptops', 0);
});

it('Terbitkan ditolak tanpa konfirmasi laptop Belum Diperiksa, lalu berhasil setelah dikonfirmasi', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = readySchedule($w, laptop: true);

    $this->postJson(scheduleUrl($w, $id, '/publish'))->assertStatus(409)->assertJsonPath('code', 'LAPTOP_CHECK_UNCONFIRMED');
    expect(Schedule::query()->find($id)->status)->toBe(ScheduleStatus::Ready);

    $this->postJson(scheduleUrl($w, $id, '/confirm-laptop-check'))->assertOk()->assertJsonPath('data.status', 'ready');
    $this->postJson(scheduleUrl($w, $id, '/publish'))->assertOk()->assertJsonPath('data.status', 'published');

    expect(AuditLog::query()->where('action', 'schedule.laptop_check_confirmed')->exists())->toBeTrue();
});

it('konfirmasi laptop dapat dikirim bersama Terbitkan', function () {
    actingAsRole(Role::Admin);
    $id = readySchedule($this->world, laptop: true);

    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk()->assertJsonPath('data.status', 'published');
});

it('Terbitkan: Pertemuan Terbit, Penugasan Sah, riwayat, dan satu pemberitahuan per tentor', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $user = tutorAccount($w['tutor']);
    $id = readySchedule($w);

    $data = $this->postJson(scheduleUrl($w, $id, '/publish'))->assertOk()->json('data');

    expect($data['status_label'])->toBe('Terbit')
        ->and($data['published_at'])->not->toBeNull()
        ->and(array_unique(array_column($data['meetings'], 'status')))->toBe(['published'])
        ->and(Meeting::query()->whereNull('published_at')->exists())->toBeFalse()
        ->and(MeetingTutor::query()->where('is_valid_assignment', false)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'schedule.published')->exists())->toBeTrue()
        ->and($user->notifications()->count())->toBe(1)
        ->and($user->notifications()->first()->data)->toMatchArray(['event' => 'schedule.published', 'subject_type' => 'schedule', 'subject_id' => $id])
        ->and($user->notifications()->first()->data['message'])->toContain('3 Pertemuan');

    $this->postJson(scheduleUrl($w, $id, '/publish'))->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_NOT_READY');
    $this->postJson(scheduleUrl($w, $id, '/return-to-draft'), ['note' => 'x'])->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_NOT_READY');
});

it('Terbitkan: satu Pertemuan Tidak Lolos saat diperiksa ulang mengembalikan semua ke Draf tanpa pemberitahuan', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $user = tutorAccount($w['tutor']);
    $id = readySchedule($w);
    TutorStatusChange::query()->forceCreate(['tutor_id' => $w['tutor']->id, 'status' => 'inactive', 'effective_from' => '2026-12-10', 'reason_code' => 'resign']);

    $response = $this->postJson(scheduleUrl($w, $id, '/publish'))->assertStatus(409)->assertJsonPath('code', 'PUBLISH_FAILED');

    $failed = Meeting::query()->where('date', '2026-12-14')->value('id');
    expect($response->json('errors.meetings'))->toHaveCount(1)
        ->and($response->json("errors.meetings.{$failed}"))->toBe(['Tentor tidak berstatus Aktif pada tanggal ini: Rizky Pratama.'])
        ->and(Schedule::query()->find($id)->status)->toBe(ScheduleStatus::Draft)
        ->and(Meeting::query()->pluck('status')->unique()->all())->toBe([MeetingStatus::Draft])
        ->and(MeetingTutor::query()->where('is_valid_assignment', true)->exists())->toBeFalse()
        ->and($user->notifications()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'schedule.publish_failed')->exists())->toBeTrue();
});

it('Kembalikan ke Draf wajib catatan, lalu membuka jadwal dan menghapus konfirmasi laptop', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = readySchedule($w, laptop: true);
    $this->postJson(scheduleUrl($w, $id, '/confirm-laptop-check'))->assertOk();

    $this->postJson(scheduleUrl($w, $id, '/return-to-draft'), ['note' => ''])->assertStatus(422)->assertJsonValidationErrors('note');

    $data = $this->postJson(scheduleUrl($w, $id, '/return-to-draft'), ['note' => 'Jam bentrok ujian sekolah.'])->assertOk()->json('data');

    expect($data['status'])->toBe('draft')
        ->and($data['return_note'])->toBe('Jam bentrok ujian sekolah.')
        ->and(array_unique(array_column($data['meetings'], 'status')))->toBe(['draft'])
        ->and(Schedule::query()->find($id)->laptop_check_confirmed_at)->toBeNull()
        ->and(AuditLog::query()->where('action', 'schedule.returned_to_draft')->value('reason'))->toBe('Jam bentrok ujian sekolah.');

    assignRow($w, $id, ['tutor_id' => $w['tutor2']->id, 'coordination_notes' => [$w['tutor2']->id => 'Telepon.']]);
});

it('jadwal Draf tidak dapat diterbitkan, dikonfirmasi, atau dikembalikan', function () {
    actingAsRole(Role::Admin);
    $id = assignedSchedule($this->world)['id'];

    foreach (['/publish', '/confirm-laptop-check'] as $suffix) {
        $this->postJson(scheduleUrl($this->world, $id, $suffix))->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_NOT_READY');
    }
    $this->postJson(scheduleUrl($this->world, $id, '/return-to-draft'), ['note' => 'x'])->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_NOT_READY');
    $this->getJson(scheduleUrl($this->world, $id, '/preview'))->assertOk();
});

it('halaman jadwal: pratinjau, konfirmasi laptop, kembalikan ke Draf, lalu terbitkan', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = readySchedule($w, laptop: true);
    $schedule = Schedule::query()->find($id);
    $page = route('admin.jadwal', ['sekolah' => $w['school']->id, 'tahun' => '2026/2027', 'semester' => 'odd']);

    $this->get($page)->assertOk()->assertSee('Pratinjau penerbitan')->assertSee('Perlu tindakan sebelum terbit')
        ->assertSee('confirm_laptop_check', false)->assertSee('3 dari 3 Pertemuan lolos.')->assertSee('Kebutuhan laptop per tanggal');

    $this->post(route('admin.jadwal.publish', [$w['school'], $schedule]))->assertRedirect()->assertSessionHasErrorsIn('publish', ['general']);
    $this->followingRedirects()->post(route('admin.jadwal.publish', [$w['school'], $schedule]))->assertSee('Centang konfirmasi jumlah laptop');

    $this->post(route('admin.jadwal.return', [$w['school'], $schedule]), ['note' => ''])->assertSessionHasErrorsIn('return', ['note']);
    $this->post(route('admin.jadwal.return', [$w['school'], $schedule]), ['note' => 'Cek ulang jam.'])->assertRedirect()->assertSessionHas('status');
    $this->get($page)->assertSee('Dikembalikan ke Draf')->assertSee('Cek ulang jam.')->assertDontSee('Pratinjau penerbitan');

    $this->post(route('admin.jadwal.complete', [$w['school'], $schedule]))->assertRedirect();
    $this->post(route('admin.jadwal.publish', [$w['school'], $schedule]), ['confirm_laptop_check' => '1'])->assertRedirect()->assertSessionHas('status');

    $this->get($page)->assertOk()->assertSee('Terbit 25 Nov 2026 10.00')->assertSee('3 Pertemuan, 1 tentor dengan Penugasan Sah')
        ->assertDontSee('Selesaikan Penyusunan</button>', false)->assertDontSee('Terbitkan</button>', false);
});

it('halaman jadwal: gagal terbit menampilkan alasan dan daftar Pertemuan Tidak Lolos', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    actingAsRole(Role::Admin);
    $w = $this->world;
    $schedule = Schedule::query()->find(readySchedule($w));
    TutorStatusChange::query()->forceCreate(['tutor_id' => $w['tutor']->id, 'status' => 'inactive', 'effective_from' => '2026-12-10', 'reason_code' => 'resign']);

    $this->post(route('admin.jadwal.publish', [$w['school'], $schedule]))->assertRedirectContains('#tidak-lolos');
    $schedule->refresh()->forceFill(['status' => ScheduleStatus::Ready])->save();
    Meeting::query()->update(['status' => MeetingStatus::Ready]);

    $this->followingRedirects()->post(route('admin.jadwal.publish', [$w['school'], $schedule]))
        ->assertSee('Penerbitan dibatalkan: 1 Pertemuan tidak lolos')->assertSee('Pertemuan Tidak Lolos')->assertSee('Tentor tidak berstatus Aktif');
});

// --- Akses dan kepemilikan ---

it('jadwal sekolah lain tidak dapat dibuka lewat sekolah ini', function () {
    actingAsRole(Role::Admin);
    $other = scheduleWorld(School::factory()->create());
    $id = createSchedule($other)['id'];

    $this->getJson(scheduleUrl($this->world, $id))->assertNotFound();
    $this->postJson(scheduleUrl($this->world, $id, '/complete'))->assertNotFound();
});

it('daftar jadwal sekolah', function () {
    actingAsRole(Role::Admin);
    createSchedule($this->world);

    $this->getJson(scheduleUrl($this->world).'?academic_year=2026/2027&semester=odd')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status_label', 'Draf');
});

it('peran selain admin tidak dapat mengakses jadwal (Draf tidak tampil untuk tentor dan Kurir)', function (Role $role) {
    $w = $this->world;
    actingAsRole(Role::Admin);
    $id = assignedSchedule($w)['id'];

    actingAsRole($role);

    $this->getJson(scheduleUrl($w))->assertForbidden();
    $this->getJson(scheduleUrl($w, $id))->assertForbidden();
    $this->getJson(scheduleUrl($w, $id, '/tutors'))->assertForbidden();
    $this->postJson(scheduleUrl($w), ['schedule_agreement_id' => $w['agreement']->id])->assertForbidden();
    $this->putJson(scheduleUrl($w, $id, '/rows/'.$w['row']->id), ['tutor_id' => $w['tutor']->id])->assertForbidden();
    $this->deleteJson(scheduleUrl($w, $id, '/rows/'.$w['row']->id))->assertForbidden();
    $this->postJson(scheduleUrl($w, $id, '/complete'))->assertForbidden();
    $this->getJson(scheduleUrl($w, $id, '/preview'))->assertForbidden();
    $this->postJson(scheduleUrl($w, $id, '/confirm-laptop-check'))->assertForbidden();
    $this->postJson(scheduleUrl($w, $id, '/return-to-draft'), ['note' => 'x'])->assertForbidden();
    $this->postJson(scheduleUrl($w, $id, '/publish'))->assertForbidden();
    $this->post(route('admin.jadwal.publish', [$w['school'], $id]))->assertForbidden();
    $this->post(route('admin.jadwal.return', [$w['school'], $id]), ['note' => 'x'])->assertForbidden();
})->with('all_roles_except_admin');

it('tamu menerima 401', function () {
    $this->getJson(scheduleUrl($this->world))->assertUnauthorized();
});
