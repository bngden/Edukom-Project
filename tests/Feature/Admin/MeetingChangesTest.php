<?php

use App\Enums\FollowUpCause;
use App\Enums\FollowUpStatus;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\FollowUp;
use App\Models\Meeting;
use App\Models\MeetingReschedule;
use App\Models\NationalHoliday;
use App\Models\School;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    // Rabu, 25 Nov 2026. Jadwal Senin 07.30: Pertemuan 30 Nov, 7 Des, 14 Des (sesi 70 menit, jam sekolah 07.00–12.00).
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days']);

    $this->world = scheduleWorld();
});

/**
 * Jadwal Terbit dengan tiga Pertemuan. Mengembalikan id jadwal.
 */
function publishedForChanges(array $w): int
{
    $id = readySchedule($w);
    test()->postJson(scheduleUrl($w, $id, '/publish'))->assertOk();

    return $id;
}

function meetingOn(string $date): Meeting
{
    return Meeting::query()->whereDate('date', $date)->orderBy('id')->firstOrFail();
}

function meetingUrl(array $w, int $scheduleId, Meeting $meeting, string $action): string
{
    return scheduleUrl($w, $scheduleId, "/meetings/{$meeting->id}/{$action}");
}

function cancelPayload(array $overrides = []): array
{
    return ['category' => 'cancelled_by_school', 'reason' => 'Sekolah mengadakan ujian praktik.', 'coordination_result' => 'Kepala sekolah menyetujui tanpa tanggal pengganti.', ...$overrides];
}

// --- Jadwalkan ulang (AC-AD-09.1, 09.2) ---

it('menjadwalkan ulang satu Pertemuan: tetap Pertemuan yang sama, riwayat tersimpan, Pertemuan lain tidak berubah', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $others = Meeting::query()->whereKeyNot($meeting->id)->orderBy('id')->get(['id', 'date', 'starts_at', 'status'])->toArray();
    $tutorsBefore = $meeting->tutors()->get(['tutor_id', 'is_valid_assignment'])->toArray();

    $data = $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '08.00', 'reason' => 'Sekolah ujian pada 7 Des.'])
        ->assertOk()->json('data');

    $meeting->refresh();
    expect($data['id'])->toBe($meeting->id)
        ->and($meeting->date->toDateString())->toBe('2026-12-09')
        ->and(substr((string) $meeting->starts_at, 0, 5))->toBe('08:00')
        ->and(substr((string) $meeting->ends_at, 0, 5))->toBe('09:10')
        ->and($meeting->status)->toBe(MeetingStatus::Published)
        ->and($data['reschedules'])->toHaveCount(1)
        ->and($data['reschedules'][0])->toMatchArray(['old_date' => '2026-12-07', 'old_starts_at' => '07.30', 'new_date' => '2026-12-09', 'new_starts_at' => '08.00'])
        ->and(MeetingReschedule::query()->where('meeting_id', $meeting->id)->count())->toBe(1)
        ->and(Meeting::query()->count())->toBe(3)
        ->and(Meeting::query()->whereKeyNot($meeting->id)->orderBy('id')->get(['id', 'date', 'starts_at', 'status'])->toArray())->toBe($others)
        ->and($meeting->tutors()->get(['tutor_id', 'is_valid_assignment'])->toArray())->toBe($tutorsBefore)
        ->and(AuditLog::query()->where('action', 'meeting.rescheduled')->exists())->toBeTrue();
});

it('jadwal ulang tidak mengurangi hitungan Terbit terhadap target, pembatalan mengurangi', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $w['program']->update(['planned_meetings' => 3]);
    $id = publishedForChanges($w);
    $url = "/api/v1/schools/{$w['school']->id}/program-targets?academic_year=2026/2027&semester=odd";

    $this->getJson($url)->assertJsonPath('data.rows.0.published', 3)->assertJsonPath('data.rows.0.unmet', false);

    $this->postJson(meetingUrl($w, $id, meetingOn('2026-12-07'), 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '07.30'])->assertOk();
    $this->getJson($url)->assertJsonPath('data.rows.0.published', 3)->assertJsonPath('data.rows.0.unmet', false);

    $this->postJson(meetingUrl($w, $id, meetingOn('2026-12-09'), 'cancel'), cancelPayload())->assertOk();
    $this->getJson($url)->assertJsonPath('data.rows.0.published', 2)->assertJsonPath('data.rows.0.unmet', true);
});

it('jadwal ulang yang tidak lolos pemeriksaan ditolak dan tidak ada yang berubah', function (string $date, string $start, string $expected) {
    actingAsRole(Role::Admin);
    $w = $this->world;
    NationalHoliday::factory()->create(['date' => '2026-12-08', 'name' => 'Hari Contoh']);
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $before = Meeting::query()->orderBy('id')->get(['id', 'date', 'starts_at', 'ends_at', 'status'])->toArray();

    $response = $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => $date, 'starts_at' => $start])
        ->assertStatus(409)->assertJsonPath('code', 'RESCHEDULE_FAILED');

    expect($response->json('message'))->toContain($expected)
        ->and(Meeting::query()->orderBy('id')->get(['id', 'date', 'starts_at', 'ends_at', 'status'])->toArray())->toBe($before)
        ->and(MeetingReschedule::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'meeting.rescheduled')->exists())->toBeFalse();
})->with([
    'libur nasional' => ['2026-12-08', '07.30', 'Libur nasional'],
    'di luar jam sekolah' => ['2026-12-09', '13.00', 'di luar jam sekolah'],
    'di luar masa kesepakatan' => ['2026-12-21', '07.30', 'di luar masa pelaksanaan'],
    'sudah lewat' => ['2026-11-24', '07.30', 'sudah lewat'],
]);

it('jadwal ulang ditolak bila bentrok dengan Pertemuan tentor atau kelompok lain', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    otherMeeting($w['school'], otherGroup($w), $w['tutor'], '2026-12-09', '07:30:00', '08:40:00');
    $id = publishedForChanges($w);

    $response = $this->postJson(meetingUrl($w, $id, meetingOn('2026-12-07'), 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '08.00'])
        ->assertStatus(409)->assertJsonPath('code', 'RESCHEDULE_FAILED');

    expect($response->json('errors.checks.0.title'))->toBe('1. Tentor tidak bentrok')
        ->and(meetingOn('2026-12-07')->date->toDateString())->toBe('2026-12-07');
});

it('jadwal ulang ditolak ke tanggal yang sudah dipakai Pertemuan pada baris jadwal yang sama', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);

    $this->postJson(meetingUrl($w, $id, meetingOn('2026-12-07'), 'reschedule'), ['date' => '2026-12-14', 'starts_at' => '09.00'])
        ->assertStatus(409)->assertJsonPath('code', 'RESCHEDULE_FAILED');
});

it('jadwal ulang menolak tanggal dan jam yang sama dan isian yang salah', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');

    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-07', 'starts_at' => '07.30'])->assertStatus(422);
    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), [])->assertStatus(422)->assertJsonPath('code', 'VALIDATION_ERROR');
    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '09-12-2026', 'starts_at' => '07.30'])->assertStatus(422);
    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '25.99'])->assertStatus(422);
});

it('hanya Pertemuan Terbit yang belum dimulai yang dapat diubah', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = readySchedule($w);
    $meeting = meetingOn('2026-12-07');

    // Siap Terbit belum Terbit.
    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '07.30'])->assertStatus(409)->assertJsonPath('code', 'MEETING_NOT_PUBLISHED');
    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload())->assertStatus(409)->assertJsonPath('code', 'MEETING_NOT_PUBLISHED');

    $this->postJson(scheduleUrl($w, $id, '/publish'))->assertOk();

    // Pertemuan yang jam mulainya sudah lewat tidak diubah (presensi dan laporan belum tersedia).
    $this->travelTo('2026-12-07 08:00:00');
    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '07.30'])->assertStatus(409)->assertJsonPath('code', 'MEETING_PAST');
    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload())->assertStatus(409)->assertJsonPath('code', 'MEETING_PAST');
});

// --- Pembatalan (AC-AD-09.3, 09.7) ---

it('membatalkan Pertemuan dengan kategori, uraian alasan, dan hasil koordinasi', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');

    $data = $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload())->assertOk()->json('data');

    $meeting->refresh();
    expect($data['status'])->toBe('cancelled')
        ->and($data['cancel_category_label'])->toBe('Dibatalkan Sekolah')
        ->and($meeting->status)->toBe(MeetingStatus::Cancelled)
        ->and($meeting->cancel_reason)->toBe('Sekolah mengadakan ujian praktik.')
        ->and($meeting->coordination_result)->toBe('Kepala sekolah menyetujui tanpa tanggal pengganti.')
        ->and($meeting->cancelled_at)->not->toBeNull()
        ->and($meeting->cancelled_by)->not->toBeNull()
        ->and(Meeting::query()->where('status', MeetingStatus::Published)->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'meeting.cancelled')->exists())->toBeTrue();
});

it('semua kategori pembatalan diterima', function (string $category) {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);

    $this->postJson(meetingUrl($w, $id, meetingOn('2026-12-14'), 'cancel'), cancelPayload(['category' => $category]))->assertOk()->assertJsonPath('data.cancel_category', $category);
})->with(['cancelled_by_school', 'holiday', 'cancelled_by_edukom']);

it('pembatalan wajib kategori, uraian alasan, dan hasil koordinasi', function (array $override, string $field) {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');

    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload($override))->assertStatus(422)->assertJsonValidationErrors($field, 'errors');

    expect($meeting->refresh()->status)->toBe(MeetingStatus::Published);
})->with([
    'tanpa kategori' => [['category' => null], 'category'],
    'kategori asing' => [['category' => 'lainnya'], 'category'],
    'tanpa alasan' => [['reason' => ''], 'reason'],
    'tanpa hasil koordinasi' => [['coordination_result' => ''], 'coordination_result'],
    'alasan hanya spasi' => [['reason' => '   '], 'reason'],
]);

it('Pertemuan Dibatalkan tidak dapat dibatalkan, dijadwalkan ulang, atau diterbitkan kembali', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload())->assertOk();

    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload())->assertStatus(409)->assertJsonPath('code', 'MEETING_CANCELLED');
    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '07.30'])->assertStatus(409)->assertJsonPath('code', 'MEETING_CANCELLED');
    // Jadwal sudah Terbit, jadi tidak ada jalur menerbitkan ulang.
    $this->postJson(scheduleUrl($w, $id, '/publish'))->assertStatus(409)->assertJsonPath('code', 'SCHEDULE_NOT_READY');

    expect($meeting->refresh()->status)->toBe(MeetingStatus::Cancelled);
});

it('Pertemuan milik jadwal atau sekolah lain menghasilkan 404', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $other = scheduleWorld(School::factory()->create(['name' => 'SD Lain']));
    $foreign = Meeting::query()->where('school_id', $w['school']->id)->first();

    $this->postJson(scheduleUrl($other, $id, "/meetings/{$foreign->id}/cancel"), cancelPayload())->assertNotFound();
    $this->postJson(scheduleUrl($w, $id, '/meetings/999999/cancel'), cancelPayload())->assertNotFound();
});

// --- Tindak Lanjut dan notifikasi (AC-AD-09.7, 09.8) ---

it('pembatalan menyelesaikan butir Perlu Ditinjau pada Pertemuan itu secara otomatis', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $other = meetingOn('2026-12-14');
    foreach ([$meeting, $other] as $m) {
        FollowUp::query()->forceCreate([
            'type' => 'meeting_review', 'cause' => FollowUpCause::Calendar, 'status' => FollowUpStatus::Open, 'open_key' => "meeting_review:{$m->id}:calendar",
            'school_id' => $m->school_id, 'schedule_id' => $m->schedule_id, 'meeting_id' => $m->id, 'learning_group_id' => $m->learning_group_id,
            'meeting_date' => $m->date->toDateString(), 'raised_at' => now(), 'reason' => 'Uji',
        ]);
    }

    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload())->assertOk();

    $closed = FollowUp::query()->where('meeting_id', $meeting->id)->sole();
    expect($closed->status)->toBe(FollowUpStatus::Resolved)
        ->and($closed->resolved_automatically)->toBeTrue()
        ->and($closed->resolution_note)->toBe('Pertemuan dibatalkan.')
        ->and(FollowUp::query()->where('meeting_id', $other->id)->value('status'))->toBe(FollowUpStatus::Open);
});

it('jadwal ulang membawa tanggal butir Perlu Ditinjau yang masih Terbuka', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $item = FollowUp::query()->forceCreate([
        'type' => 'meeting_review', 'cause' => FollowUpCause::Calendar, 'status' => FollowUpStatus::Open, 'open_key' => "meeting_review:{$meeting->id}:calendar",
        'school_id' => $meeting->school_id, 'schedule_id' => $meeting->schedule_id, 'meeting_id' => $meeting->id, 'learning_group_id' => $meeting->learning_group_id,
        'meeting_date' => '2026-12-07', 'raised_at' => now(), 'reason' => 'Uji',
    ]);

    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '07.30'])->assertOk();

    expect($item->refresh()->status)->toBe(FollowUpStatus::Open)
        ->and($item->meeting_date->toDateString())->toBe('2026-12-09');
});

it('tentor yang ditugaskan menerima pemberitahuan jadwal ulang dan pembatalan; tentor lain tidak', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $assigned = tutorAccount($w['tutor']);
    $bystander = tutorAccount($w['tutor2']);
    $id = publishedForChanges($w);
    $assigned->notifications()->delete();
    $meeting = meetingOn('2026-12-07');

    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '07.30'])->assertOk();
    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload(['category' => 'holiday']))->assertOk();

    $events = $assigned->notifications()->orderBy('created_at')->get()->pluck('data.event')->all();
    $message = $assigned->notifications()->get()->firstWhere('data.event', 'meeting.cancelled')->data;

    expect($events)->toEqualCanonicalizing(['meeting.rescheduled', 'meeting.cancelled'])
        ->and($message)->toMatchArray(['subject_type' => 'meeting', 'subject_id' => $meeting->id])
        ->and($message['message'])->toContain('Libur')->not->toContain('Rizky')
        ->and($bystander->notifications()->count())->toBe(0);
});

it('pemberitahuan tidak dikirim bila perubahan gagal', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $assigned = tutorAccount($w['tutor']);
    $id = publishedForChanges($w);
    $assigned->notifications()->delete();

    $this->postJson(meetingUrl($w, $id, meetingOn('2026-12-07'), 'reschedule'), ['date' => '2026-12-21', 'starts_at' => '07.30'])->assertStatus(409);
    $this->postJson(meetingUrl($w, $id, meetingOn('2026-12-07'), 'cancel'), cancelPayload(['reason' => '']))->assertStatus(422);

    expect($assigned->notifications()->count())->toBe(0);
});

// --- Halaman /admin/jadwal ---

it('halaman Jadwal Terbit menampilkan Pertemuan dengan tombol Jadwalkan ulang dan Batalkan', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    actingAsRole(Role::Admin);
    $w = $this->world;
    publishedForChanges($w);

    $this->get("/admin/jadwal?sekolah={$w['school']->id}&tahun=2026/2027&semester=odd")->assertOk()
        ->assertSee('id="pertemuan-terbit"', false)
        ->assertSee('Jadwalkan ulang')
        ->assertSee('Batalkan Pertemuan')
        ->assertSee('Hasil koordinasi dengan sekolah');
});

it('halaman Jadwal Draf dan Siap Terbit tidak menampilkan aksi Pertemuan Terbit', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    actingAsRole(Role::Admin);
    $w = $this->world;
    readySchedule($w);

    $this->get("/admin/jadwal?sekolah={$w['school']->id}&tahun=2026/2027&semester=odd")->assertOk()
        ->assertDontSee('id="pertemuan-terbit"', false)
        ->assertDontSee('Batalkan Pertemuan');
});

it('halaman: jadwal ulang dan pembatalan lewat form, riwayat tampil, galat kembali ke dialog', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $page = "/admin/jadwal?sekolah={$w['school']->id}&tahun=2026/2027&semester=odd";
    $base = "/admin/jadwal/{$w['school']->id}/{$id}/pertemuan/{$meeting->id}";

    $this->from($page)->post("{$base}/jadwal-ulang", ['date' => '2026-12-21', 'starts_at' => '07.30'])
        ->assertRedirect()->assertSessionHasErrorsIn('reschedule', ['general']);
    expect($meeting->refresh()->date->toDateString())->toBe('2026-12-07');

    $this->post("{$base}/jadwal-ulang", ['date' => '2026-12-09', 'starts_at' => '07.30', 'reason' => 'Ujian sekolah'])
        ->assertRedirect()->assertSessionHas('status');
    $this->get($page.'&bulan=2026-12')->assertOk()->assertSee('Semula')->assertSee('7 Des 2026');

    $this->from($page)->post("{$base}/batalkan", ['category' => 'holiday', 'reason' => '', 'coordination_result' => ''])
        ->assertRedirect()->assertSessionHasErrorsIn('cancel', ['reason', 'coordination_result']);
    expect($meeting->refresh()->status)->toBe(MeetingStatus::Published);

    $this->post("{$base}/batalkan", ['category' => 'holiday', 'reason' => 'Libur sekolah', 'coordination_result' => 'Disetujui kepala sekolah'])
        ->assertRedirect()->assertSessionHas('status');
    $this->get($page.'&bulan=2026-12')->assertOk()->assertSee('Dibatalkan')->assertSee('Libur sekolah')->assertSee('Disetujui kepala sekolah');
    expect($meeting->refresh()->status)->toBe(MeetingStatus::Cancelled);
});

// --- Akses ---

it('menolak peran selain admin pada jadwal ulang, pembatalan, dan halaman aksi', function (Role $role) {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $this->app['auth']->forgetGuards();

    actingAsRole($role);
    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '07.30'])->assertForbidden();
    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload())->assertForbidden();
    $this->withHeaders(['Accept' => 'text/html'])->post("/admin/jadwal/{$w['school']->id}/{$id}/pertemuan/{$meeting->id}/batalkan", cancelPayload())->assertForbidden();

    expect($meeting->refresh()->status)->toBe(MeetingStatus::Published);
})->with('all_roles_except_admin');

it('menolak pengguna yang belum login', function () {
    $w = $this->world;
    actingAsRole(Role::Admin);
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $this->app['auth']->forgetGuards();

    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-09', 'starts_at' => '07.30'])->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    $this->postJson(meetingUrl($w, $id, $meeting, 'cancel'), cancelPayload())->assertUnauthorized();
});

it('menolak menjadwalkan ulang Pertemuan ke hari Minggu (bukan hari kerja)', function () {
    actingAsRole(Role::Admin);
    $w = $this->world;
    $id = publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');

    // 13 Des 2026 adalah Minggu.
    $this->postJson(meetingUrl($w, $id, $meeting, 'reschedule'), ['date' => '2026-12-13', 'starts_at' => '07.30'])
        ->assertStatus(422)
        ->assertJsonPath('errors.date.0', 'Hari Minggu bukan hari kerja; pilih tanggal Senin sampai Sabtu.');

    expect($meeting->fresh()->date->toDateString())->toBe('2026-12-07');
});

it('halaman jadwal terbit: kalender bulanan, daftar, dan dialog detail Pertemuan', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    actingAsRole(Role::Admin);
    $w = $this->world;
    publishedForChanges($w);
    $meeting = meetingOn('2026-12-07');
    $page = "/admin/jadwal?sekolah={$w['school']->id}&tahun=2026/2027&semester=odd&bulan=2026-12";

    $this->get($page)->assertOk()
        ->assertSee('Kalender')->assertSee('Daftar')->assertSee('Desember 2026')
        ->assertSee('id="detail-'.$meeting->id.'"', false)
        ->assertSee('Jadwalkan ulang')->assertSee('Batalkan Pertemuan');
    $this->get($page.'&tampilan=daftar')->assertOk()->assertSee('Lihat detail')->assertSee('Tentor');
    $this->get($page.'&bulan=2026-02')->assertOk()->assertSee('Tidak ada Pertemuan pada bulan ini');
});
