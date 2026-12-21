<?php

use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Inventory\DeviceIssues;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Domain\Reference\ReferenceUsage;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\IssueReportStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DeviceReferenceItem;
use App\Models\DistributionAssignment;
use App\Models\RepairTicket;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00'); // Rabu
    Storage::fake();
    $this->withHeaders(spaHeaders());
    $this->admin = actingAsRole(Role::Admin);
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $this->cat = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Layar rusak');
});

function issueDeviceUnit(string $sn = 'IS-1'): Device
{
    return Devices::create(['device_type_id' => test()->type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => $sn, 'acquired_on' => '2026-01-01', 'condition' => 'good']);
}

function deviceIssuePayload(Device $d, array $over = []): array
{
    return ['device_id' => $d->id, 'category_id' => test()->cat->id, 'description' => 'Layar retak', ...$over];
}

function newDeviceIssue(?Device $d = null): DeviceIssueReport
{
    return DeviceIssues::report(deviceIssuePayload($d ?? issueDeviceUnit('IS-'.uniqid())));
}

it('AC-33.1 laporan masuk: perangkat Rusak, nomor, Admin diberi tahu, foto tersimpan', function () {
    Notification::fake();
    $d = issueDeviceUnit();

    $r = $this->post('/api/v1/device-issues', deviceIssuePayload($d, ['photo' => UploadedFile::fake()->createWithContent('a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='))]), ['Accept' => 'application/json'])->assertCreated()->json('data');

    expect($r['status'])->toBe('submitted')->and($r['number'])->toBe(sprintf('LKP-%06d', $r['id']))->and($r['has_photo'])->toBeTrue()->and($d->fresh()->status)->toBe(DeviceStatus::Damaged);
    Notification::assertSentTo($this->admin, EdukomNotification::class);
    Storage::assertExists(DeviceIssueReport::query()->find($r['id'])->photo_path);
    $this->get("/api/v1/device-issues/{$r['id']}/photo")->assertOk();
    expect(AuditLog::query()->where('action', 'device_issue.reported')->count())->toBe(1);
});

it('AC-33.1 validasi: kategori nonaktif/tak dikenal, perangkat tak dapat dilaporkan, foto salah', function () {
    $d = issueDeviceUnit();
    $this->postJson('/api/v1/device-issues', deviceIssuePayload($d, ['category_id' => 9999]))->assertUnprocessable()->assertJsonValidationErrors('category_id');
    $this->postJson('/api/v1/device-issues', deviceIssuePayload($d, ['description' => '']))->assertUnprocessable();
    $this->post('/api/v1/device-issues', deviceIssuePayload($d, ['photo' => UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4 x')]), ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('photo');

    newDeviceIssue($d);
    $this->postJson('/api/v1/device-issues', deviceIssuePayload($d))->assertConflict()->assertJsonPath('code', 'DEVICE_NOT_REPORTABLE');
});

it('AC-33.1 prioritas: belum diverifikasi lewat batas hari kerja', function () {
    $old = newDeviceIssue();
    $old->forceFill(['reported_at' => '2026-11-20 09:00:00'])->save(); // Jumat; batas 2 hari kerja terlewati
    $fresh = newDeviceIssue();

    $ids = collect($this->getJson('/api/v1/device-issues?priority=1')->assertOk()->json('data'))->pluck('id')->all();
    expect($ids)->toBe([$old->id])->and($this->getJson('/api/v1/device-issues')->json('data.0.overdue'))->toBeTrue();
    expect($fresh->id)->not->toBe($old->id);
});

it('AC-33.2 menolak laporan: alasan wajib, status perangkat dipulihkan, pelapor diberi tahu', function () {
    Notification::fake();
    $reporter = User::factory()->role(Role::Tentor)->create();
    $d = issueDeviceUnit();
    $r = DeviceIssues::report(deviceIssuePayload($d), null, $reporter);

    $this->postJson("/api/v1/device-issues/{$r->id}/reject", [])->assertUnprocessable();
    $this->postJson("/api/v1/device-issues/{$r->id}/reject", ['reason' => 'Hanya kotor'])->assertOk()->assertJsonPath('data.status', 'rejected');
    expect($d->fresh()->status)->toBe(DeviceStatus::Available);
    Notification::assertSentTo($reporter, EdukomNotification::class);
    $this->postJson("/api/v1/device-issues/{$r->id}/reject", ['reason' => 'x'])->assertConflict()->assertJsonPath('code', 'REPORT_ALREADY_DECIDED');
});

it('AC-33.3 konfirmasi kerusakan: Perbaikan dan tiket untuk Teknisi', function () {
    Notification::fake();
    $tech = User::factory()->role(Role::Teknisi)->create();
    $d = issueDeviceUnit();
    $r = newDeviceIssue($d);

    $res = $this->postJson("/api/v1/device-issues/{$r->id}/confirm", ['note' => 'Ganti layar'])->assertOk()->json('data');

    expect($res['status'])->toBe('confirmed')->and($res['ticket']['number'])->toBe(sprintf('RPR-%06d', $res['ticket']['id']))->and($res['ticket']['status'])->toBe('open')
        ->and($d->fresh()->status)->toBe(DeviceStatus::Repair);
    Notification::assertSentTo($tech, EdukomNotification::class);
});

it('AC-33.4 menutup laporan bukan kerusakan dengan catatan; perangkat kembali semula', function () {
    $d = issueDeviceUnit();
    $r = newDeviceIssue($d);

    $this->postJson("/api/v1/device-issues/{$r->id}/close", [])->assertUnprocessable();
    $this->postJson("/api/v1/device-issues/{$r->id}/close", ['reason' => 'Salah pakai, sudah diedukasi'])->assertOk()->assertJsonPath('data.status', 'closed');
    expect($d->fresh()->status)->toBe(DeviceStatus::Available);
});

it('AC-33.5 tiket Tidak Dapat Diperbaiki dikonfirmasi: perangkat Nonaktif', function () {
    Notification::fake();
    $d = issueDeviceUnit();
    $r = newDeviceIssue($d);
    DeviceIssues::confirmDamage($r);
    $ticket = RepairTicket::query()->sole();

    $this->postJson("/api/v1/repair-tickets/{$ticket->id}/confirm-unrepairable")->assertConflict()->assertJsonPath('code', 'TICKET_NOT_PROPOSED');
    DeviceIssues::proposeUnrepairable($ticket, 'Papan induk mati');
    Notification::assertSentTo($this->admin, EdukomNotification::class);

    $this->postJson("/api/v1/repair-tickets/{$ticket->id}/confirm-unrepairable")->assertOk();
    expect($d->fresh()->status)->toBe(DeviceStatus::Inactive)->and($ticket->fresh()->status)->toBe(RepairTicketStatus::Unrepairable);
});

it('AC-33.6 detail memuat riwayat status, tiket, dan penugasan terkait; AC-31.7 penugasan dari laporan', function () {
    $w = scheduleWorld();
    $school = $w['school'];
    $courier = User::factory()->role(Role::Kurir)->create();
    $meeting = otherMeeting($school, $w['group'], $w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    $d = issueDeviceUnit('SCH');
    $d->forceFill(['status' => DeviceStatus::Distributed, 'school_id' => $school->id])->save();
    $spare = issueDeviceUnit('SP');
    $r = newDeviceIssue($d);
    $base = ['school_id' => $school->id, 'courier_id' => $courier->id, 'scheduled_at' => '2026-12-06 15:00', 'meeting_ids' => [$meeting->id], 'source_issue_id' => $r->id];

    $this->postJson('/api/v1/distribution-assignments', [...$base, 'kind' => 'spare_delivery', 'device_ids' => [$spare->id]])->assertUnprocessable()->assertJsonValidationErrors('source_issue_id');
    DeviceIssues::confirmDamage($r);
    $this->postJson('/api/v1/distribution-assignments', [...$base, 'kind' => 'delivery', 'device_ids' => [$spare->id]])->assertUnprocessable();
    $this->postJson('/api/v1/distribution-assignments', [...$base, 'kind' => 'spare_delivery', 'device_ids' => [$spare->id]])->assertCreated();
    $pick = $this->postJson('/api/v1/distribution-assignments', [...$base, 'kind' => 'pickup', 'device_ids' => [$d->id]])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/distribution-assignments', [...$base, 'kind' => 'pickup', 'device_ids' => [$spare->id]])->assertUnprocessable();

    $a = DistributionAssignment::query()->find($pick);
    DistributionAssignments::start($a);
    DistributionAssignments::scan($a, $d->id);
    expect($d->fresh()->status)->toBe(DeviceStatus::Repair)->and($d->fresh()->school_id)->toBeNull();

    $detail = $this->getJson("/api/v1/device-issues/{$r->id}")->assertOk()->json('data');
    expect($detail['assignments'])->toHaveCount(2)->and(collect($detail['events'])->pluck('event')->all())->toBe(['reported', 'confirmed'])->and($detail['ticket']['status'])->toBe('open');
});

it('AC-33 daftar menyaring status, sekolah, dan tanggal', function () {
    $a = newDeviceIssue();
    $b = newDeviceIssue();
    DeviceIssues::reject($b, 'x');
    $n = fn (string $q) => count($this->getJson("/api/v1/device-issues?$q")->assertOk()->json('data'));

    expect($n(''))->toBe(2)->and($n('status=rejected'))->toBe(1)->and($n('from=2026-11-26'))->toBe(0)->and($n('to=2026-11-25'))->toBe(2);
    $this->getJson('/api/v1/device-issues?status=zzz')->assertUnprocessable();
    expect($a->status)->toBe(IssueReportStatus::Submitted);
});

it('kategori kendala yang dipakai laporan tidak dapat dihapus', function () {
    newDeviceIssue();
    expect(ReferenceUsage::countsFor(DeviceReferenceItem::class, [$this->cat->id])[$this->cat->id] ?? 0)->toBeGreaterThan(0);
});

it('halaman Laporan Kendala: daftar, buat, putuskan', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => '']);
    $d = issueDeviceUnit();
    $this->get('/admin/laporan-kendala')->assertOk()->assertSee('Belum ada laporan kendala.');
    $this->post('/admin/laporan-kendala', deviceIssuePayload($d))->assertRedirect();
    $r = DeviceIssueReport::query()->sole();
    $this->get('/admin/laporan-kendala')->assertOk()->assertSee($r->number);
    $this->get("/admin/laporan-kendala/{$r->id}")->assertOk()->assertSee('Layar retak')->assertSee('Konfirmasi kerusakan');
    $this->post("/admin/laporan-kendala/{$r->id}/konfirmasi")->assertRedirect();
    expect($r->fresh()->status)->toBe(IssueReportStatus::Confirmed);
    $this->get("/admin/laporan-kendala/{$r->id}")->assertOk()->assertSee('RPR-');
});

it('peran selain Admin ditolak di API dan halaman', function (Role $role) {
    $r = newDeviceIssue();
    DeviceIssues::confirmDamage(newDeviceIssue());
    actingAsRole($role);

    $this->getJson('/api/v1/device-issues')->assertForbidden();
    $this->postJson('/api/v1/device-issues', deviceIssuePayload(issueDeviceUnit('Z')))->assertForbidden();
    $this->getJson("/api/v1/device-issues/{$r->id}")->assertForbidden();
    $this->getJson("/api/v1/device-issues/{$r->id}/photo")->assertForbidden();
    $this->postJson("/api/v1/device-issues/{$r->id}/reject", ['reason' => 'x'])->assertForbidden();
    $this->postJson("/api/v1/device-issues/{$r->id}/close", ['reason' => 'x'])->assertForbidden();
    $this->postJson("/api/v1/device-issues/{$r->id}/confirm")->assertForbidden();
    $this->postJson('/api/v1/repair-tickets/'.RepairTicket::query()->value('id').'/confirm-unrepairable')->assertForbidden();
    $this->get('/admin/laporan-kendala')->assertForbidden();
    expect($r->fresh()->status)->toBe(IssueReportStatus::Submitted);
})->with('all_roles_except_admin');

it('tamu menerima 401', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/device-issues')->assertUnauthorized();
});

it('REV-2 kirim laporan dari form admin lalu halaman detail tampil tanpa error', function () {
    $this->withoutVite()->withHeaders(['Accept' => 'text/html']);
    $d = issueDeviceUnit('IS-REV2');
    $this->post('/admin/laporan-kendala', deviceIssuePayload($d, ['photo' => UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg')]))->assertRedirect();
    $r = DeviceIssueReport::query()->latest('id')->firstOrFail();
    $this->get('/admin/laporan-kendala/'.$r->id)->assertOk()->assertSee($r->number);
    $this->get('/admin/laporan-kendala')->assertOk();
});
