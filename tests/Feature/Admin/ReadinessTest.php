<?php

use App\Domain\Policy\PolicyParameters;
use App\Domain\Readiness\DeviceCounts;
use App\Domain\Readiness\Readiness;
use App\Domain\Versioning\VersionTimeline;
use App\Enums\FollowUpCause;
use App\Enums\FollowUpStatus;
use App\Enums\MeetingStatus;
use App\Enums\ReadinessStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\FollowUp;
use App\Models\Meeting;
use App\Models\NonDeviceIssue;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
use App\Models\School;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Collection;

beforeEach(function () {
    // Rabu, 25 Nov 2026. Jadwal Senin 07.30: Pertemuan 30 Nov, 7 Des, 14 Des.
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'readiness_warning_window_days']);

    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
});

/**
 * Jadwal Terbit; $laptop = sekolah memakai Laptop Edukom.
 */
function readinessPublished(array $w, bool $laptop = true): int
{
    $id = readySchedule($w, $laptop);
    test()->postJson(scheduleUrl($w, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();

    return $id;
}

function readinessWindow(int $days): void
{
    $parameter = PolicyParameter::query()->where('key', 'readiness_warning_window_days')->sole();
    $version = new PolicyParameterVersion(['policy_parameter_id' => $parameter->id, 'value' => $days, 'effective_from' => '2026-01-01']);
    VersionTimeline::add($version->setRelation('parameter', $parameter), 'Uji');
    app()->forgetInstance(PolicyParameters::class);
}

/**
 * Ganti sumber jumlah unit: tanggal Pertemuan (Y-m-d) => [dialokasikan, terdistribusi] atau null.
 *
 * @param  array<string, array{int, int}|null>  $byDate
 */
function fakeDeviceCounts(array $byDate): void
{
    app()->instance(DeviceCounts::class, new class($byDate) implements DeviceCounts
    {
        public function __construct(public array $byDate) {}

        public function forMeetings(Collection $meetings): array
        {
            return $meetings->mapWithKeys(function (Meeting $m) {
                $c = $this->byDate[$m->date->toDateString()] ?? null;

                return [$m->id => $c === null ? null : ['allocated' => $c[0], 'distributed' => $c[1]]];
            })->all();
        }
    });
}

function readinessRow(string $date, array $query = []): ?array
{
    $rows = test()->getJson('/api/v1/readiness?'.http_build_query($query))->assertOk()->json('data.rows');

    return collect($rows)->firstWhere('date', $date);
}

function readinessMeeting(string $date): Meeting
{
    return Meeting::query()->whereDate('date', $date)->firstOrFail();
}

function issuePayload(array $w, array $meetingIds, array $over = []): array
{
    return ['school_id' => $w['school']->id, 'category' => 'power_network', 'description' => 'Listrik padam di ruang komputer.', 'party' => 'Kepala sekolah', 'meeting_ids' => $meetingIds, ...$over];
}

// --- AC-AD-10.1 status kesiapan ---

it('menghitung status otomatis dari kebutuhan, alokasi, dan distribusi', function (bool $schoolDevices, int $need, ?array $counts, ReadinessStatus $expected) {
    expect(Readiness::automatic($schoolDevices, $need, $counts))->toBe($expected);
})->with([
    'komputer sekolah' => [true, 2, ['allocated' => 0, 'distributed' => 0], ReadinessStatus::SchoolDevice],
    'data belum ada' => [false, 2, null, ReadinessStatus::Unknown],
    'terdistribusi cukup' => [false, 2, ['allocated' => 2, 'distributed' => 2], ReadinessStatus::Ready],
    'terdistribusi lebih' => [false, 2, ['allocated' => 3, 'distributed' => 3], ReadinessStatus::Ready],
    'baru dialokasikan' => [false, 2, ['allocated' => 2, 'distributed' => 0], ReadinessStatus::Partial],
    'sebagian terdistribusi' => [false, 2, ['allocated' => 2, 'distributed' => 1], ReadinessStatus::Partial],
    'tidak ada unit' => [false, 2, ['allocated' => 0, 'distributed' => 0], ReadinessStatus::NotReady],
]);

it('menampilkan Perangkat Sekolah untuk sekolah yang memakai komputer sendiri', function () {
    readinessPublished($this->world, laptop: false);

    $row = readinessRow('2026-11-30');

    expect($row['automatic']['status'])->toBe('school_device')->and($row['automatic']['label'])->toBe('Perangkat Sekolah')
        ->and($row['effective']['status'])->toBe('school_device')->and($row['laptop_need'])->toBe(0);
});

it('menampilkan Tidak Diketahui selama data pengantaran perangkat belum ada', function () {
    readinessPublished($this->world);

    $row = readinessRow('2026-11-30');

    expect($row['automatic']['label'])->toBe('Tidak Diketahui')->and($row['laptop_need'])->toBeGreaterThan(0)
        ->and($row['allocated'])->toBeNull()->and($row['distributed'])->toBeNull();
});

it('menampilkan Belum Siap, Sebagian Siap, dan Siap dari data pengantaran serta menyaring status', function () {
    readinessPublished($this->world);
    $need = readinessRow('2026-11-30')['laptop_need'];
    fakeDeviceCounts(['2026-11-30' => [0, 0], '2026-12-07' => [$need, 0], '2026-12-14' => [$need, $need]]);

    expect(readinessRow('2026-11-30')['effective']['label'])->toBe('Belum Siap')
        ->and(readinessRow('2026-12-07')['effective']['label'])->toBe('Sebagian Siap')
        ->and(readinessRow('2026-12-14')['effective']['label'])->toBe('Siap')
        ->and(readinessRow('2026-12-07')['allocated'])->toBe($need);

    $filtered = $this->getJson('/api/v1/readiness?status=ready')->assertOk()->json('data.rows');
    expect($filtered)->toHaveCount(1)->and($filtered[0]['date'])->toBe('2026-12-14');
});

it('hanya Pertemuan Terbit yang belum lewat dan sekolah yang disaring yang tampil', function () {
    $id = readinessPublished($this->world);
    $other = scheduleWorld(School::factory()->create(['name' => 'SD Lain']));
    expect($this->getJson('/api/v1/readiness')->json('data.rows'))->toHaveCount(3);

    $this->postJson("/api/v1/schools/{$this->world['school']->id}/schedules/{$id}/meetings/".readinessMeeting('2026-12-14')->id.'/cancel', [
        'category' => 'cancelled_by_school', 'reason' => 'Sekolah libur.', 'coordination_result' => 'Disepakati.',
    ])->assertOk();

    expect($this->getJson('/api/v1/readiness')->json('data.rows'))->toHaveCount(2)
        ->and($this->getJson('/api/v1/readiness?school_id='.$other['school']->id)->json('data.rows'))->toBeEmpty();
});

// --- AC-AD-10.2 Daftar Tindak Lanjut ---

it('jendela peringatan belum dikonfigurasi: tidak ada butir dan terlihat Belum Dikonfigurasi', function () {
    readinessPublished($this->world);
    fakeDeviceCounts(['2026-11-30' => [0, 0]]);

    $this->artisan('edukom:sync-readiness')->expectsOutputToContain('belum dikonfigurasi')->assertSuccessful();

    expect(FollowUp::query()->where('cause', FollowUpCause::Readiness)->count())->toBe(0)
        ->and($this->getJson('/api/v1/readiness')->json('data.window_days'))->toBeNull();
});

it('Pertemuan belum Siap dalam jendela masuk Daftar Tindak Lanjut dan selesai otomatis saat Siap', function () {
    readinessPublished($this->world);
    readinessWindow(7);
    $need = readinessRow('2026-11-30')['laptop_need'];
    // 30 Nov (5 hari lagi) Belum Siap, 7 Des (12 hari) di luar jendela, 14 Des Belum Siap tetapi di luar jendela.
    fakeDeviceCounts(['2026-11-30' => [0, 0], '2026-12-07' => [0, 0], '2026-12-14' => [0, 0]]);

    $this->artisan('edukom:sync-readiness')->assertSuccessful();

    $items = FollowUp::query()->where('cause', FollowUpCause::Readiness)->get();
    expect($items)->toHaveCount(1)->and($items[0]->status)->toBe(FollowUpStatus::Open)
        ->and($items[0]->meeting_date->toDateString())->toBe('2026-11-30')->and($items[0]->reason)->toContain('Belum Siap');

    $this->artisan('edukom:sync-readiness')->assertSuccessful();
    expect(FollowUp::query()->where('cause', FollowUpCause::Readiness)->count())->toBe(1);

    $list = collect($this->getJson('/api/v1/follow-ups')->assertOk()->json('data'))->where('cause', 'readiness')->values()->all();
    expect($list)->toHaveCount(1)->and($list[0]['cause'])->toBe('readiness')->and($list[0]['links']['source'])->toContain('/admin/kesiapan-operasional');

    fakeDeviceCounts(['2026-11-30' => [$need, $need]]);
    $this->artisan('edukom:sync-readiness')->assertSuccessful();

    $items->first()->refresh();
    expect($items->first()->status)->toBe(FollowUpStatus::Resolved)->and($items->first()->resolved_automatically)->toBeTrue();
});

it('Tidak Diketahui dan Perangkat Sekolah tidak masuk Daftar Tindak Lanjut', function () {
    readinessPublished($this->world);
    readinessWindow(30);

    $this->artisan('edukom:sync-readiness')->assertSuccessful();

    expect(FollowUp::query()->where('cause', FollowUpCause::Readiness)->count())->toBe(0);
});

// --- AC-AD-10.3 koreksi ---

it('koreksi tampil berdampingan dengan status otomatis dan tidak menimpanya', function () {
    readinessPublished($this->world);
    $meeting = readinessMeeting('2026-11-30');

    $this->postJson("/api/v1/meetings/{$meeting->id}/readiness-corrections", ['status' => 'ready', 'reason' => 'Laptop sudah diantar, belum dicatat.'])
        ->assertCreated()
        ->assertJsonPath('data.automatic.status', 'unknown')
        ->assertJsonPath('data.correction.status', 'ready')
        ->assertJsonPath('data.correction.reason', 'Laptop sudah diantar, belum dicatat.')
        ->assertJsonPath('data.effective.status', 'ready');

    $row = readinessRow('2026-11-30');
    expect($row['automatic']['label'])->toBe('Tidak Diketahui')->and($row['correction']['label'])->toBe('Siap')->and($row['correction']['by'])->toBe($this->admin->name);

    // Koreksi berikutnya menambah riwayat; yang terbaru berlaku.
    $this->postJson("/api/v1/meetings/{$meeting->id}/readiness-corrections", ['status' => 'partial', 'reason' => 'Ternyata baru separuh.'])->assertCreated();
    expect(readinessRow('2026-11-30')['effective']['status'])->toBe('partial')
        ->and($meeting->readinessCorrections()->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'meeting.readiness_corrected')->count())->toBe(2);
});

it('koreksi memperbarui butir Tindak Lanjut dalam jendela', function () {
    readinessPublished($this->world);
    readinessWindow(7);
    $meeting = readinessMeeting('2026-11-30');

    $this->postJson("/api/v1/meetings/{$meeting->id}/readiness-corrections", ['status' => 'not_ready', 'reason' => 'Laptop belum tiba di sekolah.'])->assertCreated();
    $item = FollowUp::query()->where('cause', FollowUpCause::Readiness)->sole();
    expect($item->isOpen())->toBeTrue()->and($item->reason)->toContain('koreksi Admin');

    $this->postJson("/api/v1/meetings/{$meeting->id}/readiness-corrections", ['status' => 'ready', 'reason' => 'Laptop tiba.'])->assertCreated();
    expect($item->refresh()->status)->toBe(FollowUpStatus::Resolved);
});

it('koreksi menolak alasan kosong, status tidak sah, Pertemuan bukan Terbit, dan sekolah komputer sendiri', function () {
    $id = readinessPublished($this->world);
    $meeting = readinessMeeting('2026-11-30');
    $url = "/api/v1/meetings/{$meeting->id}/readiness-corrections";

    $this->postJson($url, ['status' => 'ready', 'reason' => ''])->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->postJson($url, ['status' => 'unknown', 'reason' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->postJson($url, ['status' => 'ready', 'reason' => '   '])->assertUnprocessable();
    expect($meeting->readinessCorrections()->count())->toBe(0);

    $meeting->forceFill(['status' => MeetingStatus::Cancelled])->save();
    $this->postJson($url, ['status' => 'ready', 'reason' => 'x'])->assertConflict()->assertJsonPath('code', 'MEETING_NOT_PUBLISHED');

    $this->world['school']->cooperations()->update(['device_source' => 'school_computer']);
    $meeting->forceFill(['status' => MeetingStatus::Published])->save();
    $this->postJson($url, ['status' => 'ready', 'reason' => 'x'])->assertConflict()->assertJsonPath('code', 'SCHOOL_DEVICES');
});

// --- AC-AD-10.4 kendala nonperangkat ---

it('mencatat kendala dengan Pertemuan terdampak, lalu Ditangani dan Selesai dengan tindakan akhir', function () {
    readinessPublished($this->world);
    $ids = [readinessMeeting('2026-11-30')->id, readinessMeeting('2026-12-07')->id];

    $issue = $this->postJson('/api/v1/non-device-issues', issuePayload($this->world, $ids, ['action' => 'Menghubungi PLN.']))
        ->assertCreated()
        ->assertJsonPath('data.status', 'open')->assertJsonPath('data.status_label', 'Terbuka')
        ->assertJsonPath('data.category_label', 'Listrik atau jaringan')
        ->assertJsonCount(2, 'data.meetings')->assertJsonCount(1, 'data.updates')
        ->json('data');

    $url = "/api/v1/non-device-issues/{$issue['id']}/updates";

    // Selesai tanpa tindakan akhir ditolak dan status tidak berubah.
    $this->postJson($url, ['status' => 'resolved'])->assertUnprocessable()->assertJsonValidationErrors('final_action');
    expect(NonDeviceIssue::query()->find($issue['id'])->status->value)->toBe('open');

    $this->postJson($url, ['status' => 'in_progress', 'note' => 'Teknisi PLN dijadwalkan besok.'])->assertOk()->assertJsonPath('data.status_label', 'Ditangani');
    $this->postJson($url, ['status' => 'resolved', 'final_action' => 'Listrik menyala, Pertemuan berjalan.'])
        ->assertOk()->assertJsonPath('data.status_label', 'Selesai')->assertJsonPath('data.final_action', 'Listrik menyala, Pertemuan berjalan.')
        ->assertJsonCount(3, 'data.updates');

    // Kendala Selesai terkunci.
    $this->postJson($url, ['status' => 'in_progress'])->assertConflict()->assertJsonPath('code', 'ISSUE_RESOLVED');
    $this->postJson($url, ['status' => 'open'])->assertUnprocessable();

    expect(AuditLog::query()->where('action', 'non_device_issue.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'non_device_issue.updated')->count())->toBe(2);

    $this->getJson('/api/v1/non-device-issues')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/non-device-issues?status=all')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/non-device-issues/{$issue['id']}")->assertOk()->assertJsonPath('data.updates.2.status', 'resolved');
});

it('validasi kendala: wajib isi, kategori sah, Pertemuan milik sekolah yang sama', function () {
    readinessPublished($this->world);
    $other = scheduleWorld(School::factory()->create(['name' => 'SD Lain']));
    $meeting = readinessMeeting('2026-11-30');

    $this->postJson('/api/v1/non-device-issues', [])->assertUnprocessable()
        ->assertJsonValidationErrors(['school_id', 'category', 'description', 'party', 'meeting_ids']);
    $this->postJson('/api/v1/non-device-issues', issuePayload($this->world, [$meeting->id], ['category' => 'banjir']))->assertUnprocessable()->assertJsonValidationErrors('category');
    $this->postJson('/api/v1/non-device-issues', issuePayload($other, [$meeting->id]))->assertUnprocessable()->assertJsonValidationErrors('meeting_ids');
    expect(NonDeviceIssue::query()->count())->toBe(0);
});

// --- AC-AD-10.5 penyesuaian jadwal lewat AD-09 ---

it('kendala tidak mengubah jadwal dan menunjuk halaman Jadwal untuk penyesuaian', function () {
    readinessPublished($this->world);
    $meeting = readinessMeeting('2026-11-30');
    $before = Meeting::query()->orderBy('id')->get(['id', 'status', 'date', 'starts_at', 'ends_at'])->toArray();

    $data = $this->postJson('/api/v1/non-device-issues', issuePayload($this->world, [$meeting->id], ['category' => 'school_closed']))->assertCreated()->json('data');
    $this->postJson("/api/v1/non-device-issues/{$data['id']}/updates", ['status' => 'resolved', 'final_action' => 'Pertemuan dijadwalkan ulang lewat Jadwal.'])->assertOk();

    expect(Meeting::query()->orderBy('id')->get(['id', 'status', 'date', 'starts_at', 'ends_at'])->toArray())->toBe($before)
        ->and($data['meetings'][0]['schedule_url'])->toContain('/admin/jadwal')->toContain('semester=odd');
});

// --- Halaman web ---

it('halaman Kesiapan Operasional: status berdampingan, koreksi lewat dialog, dan kendala', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    readinessPublished($this->world);
    $meeting = readinessMeeting('2026-11-30');

    $this->get(route('admin.kesiapan-operasional'))->assertOk()->assertDontSee('Halaman ini belum tersedia')
        ->assertSee('Belum Dikonfigurasi')->assertSee('Tidak Diketahui')->assertSee('Koreksi status');

    $this->post(route('admin.kesiapan-operasional.correct', $meeting), ['meeting_id' => $meeting->id, 'status' => 'ready', 'reason' => ''])
        ->assertSessionHasErrorsIn('correct', ['reason']);
    $this->post(route('admin.kesiapan-operasional.correct', $meeting), ['meeting_id' => $meeting->id, 'status' => 'ready', 'reason' => 'Sudah diantar.'])
        ->assertRedirect()->assertSessionHas('status');
    $this->get(route('admin.kesiapan-operasional'))->assertSee('Koreksi Admin:')->assertSee('Sudah diantar.');

    $school = $this->world['school']->id;
    $this->post(route('admin.kesiapan-operasional.issues.store'), ['school_id' => $school, 'category' => 'other', 'description' => '', 'party' => '', 'meeting_ids' => []])
        ->assertSessionHasErrorsIn('issue', ['description', 'party', 'meeting_ids']);
    $this->post(route('admin.kesiapan-operasional.issues.store'), ['school_id' => $school, 'category' => 'school_closed', 'description' => 'Sekolah tutup karena banjir.', 'party' => 'Kepala sekolah', 'meeting_ids' => [$meeting->id]])
        ->assertRedirect()->assertSessionHas('status');

    $issue = NonDeviceIssue::query()->sole();
    $this->get(route('admin.kesiapan-operasional', ['tab' => 'kendala', 'sekolah' => $school]))->assertOk()
        ->assertSee('Sekolah tutup karena banjir.')->assertSee('Terbuka')->assertSee('Sesuaikan di Jadwal')->assertSee('Catat kendala');

    $this->post(route('admin.kesiapan-operasional.issues.update', $issue), ['issue_id' => $issue->id, 'status' => 'resolved', 'final_action' => ''])
        ->assertSessionHasErrorsIn('progress', ['final_action']);
    $this->post(route('admin.kesiapan-operasional.issues.update', $issue), ['issue_id' => $issue->id, 'status' => 'resolved', 'final_action' => 'Dijadwalkan ulang.'])
        ->assertRedirect()->assertSessionHas('status');
    $this->get(route('admin.kesiapan-operasional', ['tab' => 'kendala', 'status' => 'selesai']))->assertOk()->assertSee('Tindakan akhir: Dijadwalkan ulang.');
});

// --- Akses ---

it('peran selain admin tidak dapat mengakses Kesiapan Operasional', function (Role $role) {
    readinessPublished($this->world);
    $meeting = readinessMeeting('2026-11-30');
    $issue = NonDeviceIssue::query()->create(['school_id' => $this->world['school']->id, 'category' => 'other', 'description' => 'x', 'party' => 'y', 'status' => 'open']);

    actingAsRole($role);

    $this->getJson('/api/v1/readiness')->assertForbidden();
    $this->postJson("/api/v1/meetings/{$meeting->id}/readiness-corrections", ['status' => 'ready', 'reason' => 'x'])->assertForbidden();
    $this->getJson('/api/v1/non-device-issues')->assertForbidden();
    $this->postJson('/api/v1/non-device-issues', issuePayload($this->world, [$meeting->id]))->assertForbidden();
    $this->getJson("/api/v1/non-device-issues/{$issue->id}")->assertForbidden();
    $this->postJson("/api/v1/non-device-issues/{$issue->id}/updates", ['status' => 'in_progress'])->assertForbidden();
    $this->get('/admin/kesiapan-operasional')->assertForbidden();
    $this->post(route('admin.kesiapan-operasional.correct', $meeting), ['status' => 'ready', 'reason' => 'x'])->assertForbidden();
    $this->post(route('admin.kesiapan-operasional.issues.store'), [])->assertForbidden();
    $this->post(route('admin.kesiapan-operasional.issues.update', $issue), ['status' => 'in_progress'])->assertForbidden();

    expect($meeting->readinessCorrections()->count())->toBe(0)->and($issue->refresh()->status->value)->toBe('open');
})->with('all_roles_except_admin');

it('tamu menerima 401 pada Kesiapan Operasional', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/readiness')->assertUnauthorized();
    $this->postJson('/api/v1/meetings/1/readiness-corrections', [])->assertUnauthorized();
    $this->getJson('/api/v1/non-device-issues')->assertUnauthorized();
    $this->postJson('/api/v1/non-device-issues', [])->assertUnauthorized();
});
