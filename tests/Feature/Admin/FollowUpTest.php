<?php

use App\Domain\Calendar\NationalHolidays;
use App\Domain\Calendar\NonEffectiveDates;
use App\Domain\Calendar\SchoolHours;
use App\Domain\Enrollment\EnrollmentChanges;
use App\Domain\FollowUp\FollowUps;
use App\Domain\Grouping\GroupMemberships;
use App\Domain\School\SchoolCooperations;
use App\Domain\Tutor\Tutors;
use App\Enums\FollowUpCause;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\AuditLog;
use App\Models\FollowUp;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\NationalHoliday;
use App\Models\PolicyParameter;
use App\Models\School;
use App\Models\StudentEnrollment;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    // Rabu, 25 Nov 2026. Jadwal Senin 07.30: Pertemuan 30 Nov, 7 Des, 14 Des. Mendesak = Pertemuan sampai 2 Des.
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days']);

    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
});

function publishedWorld(array $w, bool $laptop = false): int
{
    $id = readySchedule($w, $laptop);
    test()->postJson(scheduleUrl($w, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();

    return $id;
}

/**
 * @return array<string, FollowUp> tanggal Pertemuan => butir Terbuka
 */
function openReviews(?FollowUpCause $cause = null): array
{
    return FollowUp::query()->where('status', FollowUpStatus::Open)->where('type', FollowUpType::MeetingReview)
        ->when($cause, fn ($q) => $q->where('cause', $cause))->orderBy('meeting_date')->get()
        ->keyBy(fn (FollowUp $f) => $f->meeting_date->toDateString())->all();
}

function meetingSnapshot(): array
{
    return Meeting::query()->orderBy('id')->get(['id', 'status', 'date', 'starts_at', 'ends_at'])->toArray();
}

// --- Sumber penanda Perlu Ditinjau (AC-AD-15.6, 15.7) ---

it('masa kerja sama dipersingkat menandai Pertemuan di luar masa baru, dan selesai otomatis saat dipulihkan (AC-AD-01.11)', function () {
    $w = $this->world;
    publishedWorld($w);
    $before = meetingSnapshot();
    $cooperation = $w['school']->cooperations()->sole();

    SchoolCooperations::update($cooperation, ['end_date' => '2026-12-10']);

    $open = openReviews();
    expect(array_keys($open))->toBe(['2026-12-14'])
        ->and($open['2026-12-14'])->toMatchArray(['cause' => 'cooperation', 'source_type' => 'school_cooperation', 'source_id' => $cooperation->id])
        ->and($open['2026-12-14']->reason)->toContain('kerja sama')
        ->and($open['2026-12-14']->raised_at)->not->toBeNull()
        ->and(meetingSnapshot())->toBe($before);

    SchoolCooperations::update($cooperation->refresh(), ['end_date' => '2026-12-18']);

    $item = FollowUp::query()->sole();
    expect($item->status)->toBe(FollowUpStatus::Resolved)
        ->and($item->resolved_automatically)->toBeTrue()
        ->and($item->resolution_note)->toBe('Pemeriksaan "Dalam masa kerja sama" lolos kembali.')
        ->and($item->open_key)->toBeNull();
});

it('tentor dinonaktifkan menandai Pertemuannya sejak tanggal berlaku, dan selesai otomatis saat aktif lagi', function () {
    $w = $this->world;
    publishedWorld($w);

    Tutors::changeStatus($w['tutor'], ['status' => 'inactive', 'effective_from' => '2026-12-05', 'reason_code' => 'resign']);

    $open = openReviews(FollowUpCause::TutorStatus);
    expect(array_keys($open))->toBe(['2026-12-07', '2026-12-14'])
        ->and($open['2026-12-07']->reason)->toBe('Tentor tidak berstatus Aktif pada tanggal ini: Rizky Pratama.')
        ->and($open['2026-12-07']->source_label)->toBe('Rizky Pratama');

    Tutors::changeStatus($w['tutor'], ['status' => 'active', 'effective_from' => '2026-12-06']);

    expect(openReviews())->toBe([])
        ->and(FollowUp::query()->where('resolved_automatically', true)->count())->toBe(2);
});

it('perubahan anggota kelompok Final menandai Pertemuan kelompok sejak tanggal berlaku dan tidak selesai otomatis (AC-AD-04.7)', function () {
    $w = $this->world;
    publishedWorld($w);
    $membership = GroupMembership::query()->where('learning_group_id', $w['group']->id)->with('student')->firstOrFail();

    GroupMemberships::change($w['group']->division, $membership->student, otherGroup($w), '2026-12-07', 'Permintaan sekolah');

    $open = openReviews(FollowUpCause::GroupMembership);
    expect(array_keys($open))->toBe(['2026-12-07', '2026-12-14'])
        ->and($open['2026-12-07']->reason)->toBe("Anggota kelompok berubah mulai 7 Des 2026: {$membership->student->name} pindah dari Kelompok A ke Kelompok B.")
        ->and($open['2026-12-07']->learning_group_id)->toBe($w['group']->id);
});

it('siswa keluar menandai Pertemuan kelompoknya sejak tanggal berlaku (AC-AD-02.9)', function () {
    $w = $this->world;
    publishedWorld($w);
    $enrollment = StudentEnrollment::query()->with('student')->firstOrFail();

    EnrollmentChanges::withdraw($enrollment, '2026-12-01', 'Pindah sekolah', 'Telepon wali kelas');

    $open = openReviews(FollowUpCause::Enrollment);
    expect(array_keys($open))->toBe(['2026-12-07', '2026-12-14'])
        ->and($open['2026-12-07']->reason)->toBe("Keikutsertaan {$enrollment->student->name} berubah mulai 1 Des 2026: keluar.");
});

it('jam sekolah diubah menandai Pertemuan di luar jam baru, dan selesai otomatis saat dipulihkan (AC-AD-06.10)', function () {
    $w = $this->world;
    publishedWorld($w);
    $before = meetingSnapshot();
    $hours = fn (string $start) => collect(range(1, 5))->map(fn ($d) => ['weekday' => $d, 'starts_at' => $start, 'ends_at' => '12.00'])->all();

    SchoolHours::replace($w['school'], '2026/2027', Semester::Odd, $hours('08.00'));

    expect(openReviews(FollowUpCause::SchoolHours))->toHaveCount(3)
        ->and(meetingSnapshot())->toBe($before);

    SchoolHours::replace($w['school'], '2026/2027', Semester::Odd, $hours('07.00'));

    expect(openReviews())->toBe([]);
});

it('libur nasional baru menandai Pertemuan pada tanggal itu, diubah tidak menggandakan, dihapus menyelesaikan otomatis', function () {
    $w = $this->world;
    publishedWorld($w);

    $holiday = NationalHolidays::create(['date' => '2026-12-07', 'name' => 'Libur Contoh']);
    NationalHolidays::update($holiday, ['name' => 'Libur Contoh Diubah']);

    $open = openReviews(FollowUpCause::Calendar);
    expect(array_keys($open))->toBe(['2026-12-07'])
        ->and(FollowUp::query()->count())->toBe(1)
        ->and($open['2026-12-07']->reason)->toContain('Libur Contoh Diubah');

    NationalHolidays::delete($holiday->refresh());

    expect(openReviews())->toBe([])
        ->and(FollowUp::query()->sole()->resolved_automatically)->toBeTrue();
});

it('tanggal tidak efektif dipindah: tanggal lama selesai otomatis, tanggal baru ditandai', function () {
    $w = $this->world;
    publishedWorld($w);
    $data = ['starts_on' => '2026-12-14', 'ends_on' => '2026-12-14', 'description' => 'Ujian sekolah', 'source' => 'Surat sekolah', 'scope' => 'whole_school', 'all_day' => true];

    $date = NonEffectiveDates::create($w['school'], $data);
    expect(array_keys(openReviews()))->toBe(['2026-12-14']);

    NonEffectiveDates::update($date, [...$data, 'starts_on' => '2026-12-07', 'ends_on' => '2026-12-07']);

    expect(array_keys(openReviews()))->toBe(['2026-12-07'])
        ->and(FollowUp::query()->where('meeting_date', '2026-12-14')->sole()->resolved_automatically)->toBeTrue();
});

it('Pertemuan Draf, Siap Terbit, dan yang sudah lewat tidak ditandai', function () {
    $w = $this->world;
    $id = readySchedule($w);

    NationalHolidays::create(['date' => '2026-12-07', 'name' => 'Libur Contoh']);
    expect(FollowUp::query()->count())->toBe(0);

    NationalHoliday::query()->delete();
    $this->postJson(scheduleUrl($w, $id, '/publish'))->assertOk();
    $this->travelTo('2026-12-08 10:00:00');
    NationalHolidays::create(['date' => '2026-12-07', 'name' => 'Libur Susulan']);

    expect(FollowUp::query()->count())->toBe(0);
});

// --- Laptop Belum Diperiksa (AC-AD-07.7) ---

it('laptop Belum Diperiksa muncul satu butir per jadwal dan selesai otomatis saat jadwal dikembalikan ke Draf', function () {
    $w = $this->world;
    $id = readySchedule($w, laptop: true);

    $item = FollowUp::query()->sole();
    expect($item)->toMatchArray(['type' => 'laptop_unchecked', 'schedule_id' => $id, 'status' => 'open'])
        ->and($item->reason)->toBe('Jumlah laptop pada 3 Pertemuan Belum Diperiksa karena data laptop belum dicatat.')
        ->and($item->meeting_date->toDateString())->toBe('2026-11-30');

    $this->postJson(scheduleUrl($w, $id, '/return-to-draft'), ['note' => 'Perbaiki jam.'])->assertOk();
    expect($item->refresh()->status)->toBe(FollowUpStatus::Resolved)->and($item->resolved_automatically)->toBeTrue();

    $this->postJson(scheduleUrl($w, $id, '/complete'))->assertOk();
    expect(FollowUp::query()->where('status', FollowUpStatus::Open)->count())->toBe(1);
});

// --- Daftar, saringan, dan tandai selesai (AC-AD-15.1–15.5) ---

it('daftar: mendesak dulu lalu tanggal terdekat, setiap butir lengkap dengan tautan', function () {
    $w = $this->world;
    publishedWorld($w, laptop: true);
    NationalHolidays::create(['date' => '2026-12-14', 'name' => 'Libur A']);
    NationalHolidays::create(['date' => '2026-11-30', 'name' => 'Libur B']);

    $data = $this->getJson('/api/v1/follow-ups')->assertOk()->assertJsonPath('meta.total', 3)->json('data');

    expect(array_column($data, 'meeting_date'))->toBe(['2026-11-30', '2026-11-30', '2026-12-14'])
        ->and(array_column($data, 'type'))->toBe(['meeting_review', 'laptop_unchecked', 'meeting_review'])
        ->and(array_column($data, 'urgent'))->toBe([true, false, false])
        ->and($data[0])->toMatchArray([
            'type_label' => 'Perlu Ditinjau',
            'cause_label' => 'Libur atau tanggal tidak efektif berubah',
            'status_label' => 'Terbuka',
            'reason' => 'Libur nasional: Libur B.',
            'school' => ['id' => $w['school']->id, 'name' => 'SD Negeri 2 Depok'],
            'group' => ['id' => $w['group']->id, 'name' => 'Kelompok A'],
            'source' => ['type' => 'national_holiday', 'id' => NationalHoliday::query()->where('name', 'Libur B')->value('id'), 'label' => 'Libur nasional: Libur B'],
        ])
        ->and($data[0]['meeting'])->toMatchArray(['date' => '2026-11-30', 'time' => '07.30–08.40', 'status' => 'published'])
        ->and($data[0]['raised_at'])->not->toBeNull()
        ->and($data[0]['links']['schedule'])->toContain('/admin/jadwal?sekolah='.$w['school']->id)
        ->and($data[0]['links']['source'])->toContain('tab=libur');
});

it('daftar dapat disaring menurut jenis, sekolah, tanggal Pertemuan, dan status', function () {
    $w = $this->world;
    publishedWorld($w, laptop: true);
    NationalHolidays::create(['date' => '2026-12-14', 'name' => 'Libur A']);
    $other = scheduleWorld(School::factory()->create(['name' => 'SD Lain']));

    $count = fn (string $query) => $this->getJson('/api/v1/follow-ups?'.$query)->assertOk()->json('meta.total');

    expect($count('type=laptop_unchecked'))->toBe(1)
        ->and($count('type=meeting_review'))->toBe(1)
        ->and($count('school_id='.$w['school']->id))->toBe(2)
        ->and($count('school_id='.$other['school']->id))->toBe(0)
        ->and($count('date_from=2026-12-01&date_to=2026-12-31'))->toBe(1)
        ->and($count('status=resolved'))->toBe(0)
        ->and($count('status=all'))->toBe(2);

    $this->getJson('/api/v1/follow-ups?status=x&type=y&date_from=kemarin')->assertStatus(422)->assertJsonValidationErrors(['status', 'type', 'date_from']);
});

it('tandai selesai wajib catatan, tidak mengubah jadwal, tersimpan sebagai riwayat, dan tidak dapat diulang', function () {
    $w = $this->world;
    publishedWorld($w);
    NationalHolidays::create(['date' => '2026-12-07', 'name' => 'Libur Contoh']);
    $item = FollowUp::query()->sole();
    $before = meetingSnapshot();

    $this->postJson("/api/v1/follow-ups/{$item->id}/resolve", ['note' => ''])->assertStatus(422)->assertJsonValidationErrors('note');

    $data = $this->postJson("/api/v1/follow-ups/{$item->id}/resolve", ['note' => 'Sekolah tetap masuk; Pertemuan berjalan.'])->assertOk()->json('data');

    expect($data)->toMatchArray(['status' => 'resolved', 'resolved_automatically' => false, 'resolution_note' => 'Sekolah tetap masuk; Pertemuan berjalan.', 'resolved_by' => $this->admin->name])
        ->and(meetingSnapshot())->toBe($before)
        ->and(Meeting::query()->pluck('status')->unique()->all())->toBe([MeetingStatus::Published])
        ->and(AuditLog::query()->where('action', 'follow_up.resolved')->value('reason'))->toBe('Sekolah tetap masuk; Pertemuan berjalan.')
        ->and($this->getJson('/api/v1/follow-ups?status=resolved')->json('meta.total'))->toBe(1);

    $this->postJson("/api/v1/follow-ups/{$item->id}/resolve", ['note' => 'Lagi'])->assertStatus(409)->assertJsonPath('code', 'FOLLOW_UP_RESOLVED');

    // Penyebab yang sama muncul lagi → butir baru, riwayat lama tetap.
    NationalHolidays::update(NationalHoliday::query()->sole(), ['name' => 'Libur Contoh 2']);
    expect(FollowUp::query()->count())->toBe(2)->and(openReviews())->toHaveCount(1);
});

it('tanpa parameter mendesak, tidak ada butir yang mendesak', function () {
    $w = $this->world;
    publishedWorld($w);
    NationalHolidays::create(['date' => '2026-11-30', 'name' => 'Libur B']);
    PolicyParameter::query()->where('key', 'follow_up_urgent_days')->sole()->versions()->delete();

    expect(FollowUps::urgentDays())->toBeNull()
        ->and($this->getJson('/api/v1/follow-ups')->json('data.0.urgent'))->toBeFalse();
});

// --- Halaman web ---

it('halaman Tindak Lanjut: butir mendesak di atas, saringan, dan tandai selesai lewat dialog', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    $w = $this->world;
    publishedWorld($w);
    NationalHolidays::create(['date' => '2026-11-30', 'name' => 'Libur B']);
    NationalHolidays::create(['date' => '2026-12-14', 'name' => 'Libur A']);
    $item = FollowUp::query()->where('meeting_date', '2026-11-30')->sole();

    $this->get(route('admin.tindak-lanjut'))->assertOk()->assertDontSee('Halaman ini belum tersedia')
        ->assertSeeInOrder(['Mendesak: Pertemuan dalam 7 hari ke depan', 'Libur nasional: Libur B', 'Berikutnya', 'Libur nasional: Libur A'])
        ->assertSee('Perlu Ditinjau: Kelompok A, SD Negeri 2 Depok')->assertSee('Buka jadwal')->assertSee('Tandai selesai');

    $this->get(route('admin.tindak-lanjut', ['dari' => '2026-12-01']))->assertOk()->assertDontSee('Libur nasional: Libur B')->assertSee('Libur nasional: Libur A');

    $this->post(route('admin.tindak-lanjut.resolve', $item), ['note' => '', 'follow_up_id' => $item->id])->assertSessionHasErrorsIn('resolve', ['note']);
    $this->post(route('admin.tindak-lanjut.resolve', $item), ['note' => 'Sudah dikonfirmasi.', 'follow_up_id' => $item->id])->assertRedirect()->assertSessionHas('status');

    $this->get(route('admin.tindak-lanjut', ['status' => 'selesai']))->assertOk()->assertSee('Sudah dikonfirmasi.')->assertSee($this->admin->name);
    $this->get(route('admin.tindak-lanjut'))->assertDontSee('Libur nasional: Libur B');
});

it('halaman Tindak Lanjut kosong memberi arahan', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);

    $this->get(route('admin.tindak-lanjut'))->assertOk()->assertSee('Tidak ada yang perlu ditindaklanjuti.');
});

// --- Akses ---

it('peran selain admin tidak dapat mengakses Daftar Tindak Lanjut', function (Role $role) {
    $w = $this->world;
    publishedWorld($w);
    NationalHolidays::create(['date' => '2026-12-07', 'name' => 'Libur Contoh']);
    $item = FollowUp::query()->sole();

    actingAsRole($role);

    $this->getJson('/api/v1/follow-ups')->assertForbidden();
    $this->postJson("/api/v1/follow-ups/{$item->id}/resolve", ['note' => 'x'])->assertForbidden();
    $this->get('/admin/tindak-lanjut')->assertForbidden();
    $this->post(route('admin.tindak-lanjut.resolve', $item), ['note' => 'x'])->assertForbidden();
    expect($item->refresh()->isOpen())->toBeTrue();
})->with('all_roles_except_admin');

it('tamu menerima 401 pada Daftar Tindak Lanjut', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/follow-ups')->assertUnauthorized();
    $this->postJson('/api/v1/follow-ups/1/resolve', ['note' => 'x'])->assertUnauthorized();
});
