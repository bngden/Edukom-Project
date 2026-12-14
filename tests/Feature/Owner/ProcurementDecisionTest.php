<?php

use App\Domain\Inventory\Devices;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Procurement\ProcurementDecisions;
use App\Domain\Procurement\ProcurementRequests;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\ProcurementStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\ProcurementRequest;
use App\Notifications\EdukomNotification;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    $this->withHeaders(spaHeaders());
    $this->admin = actingAsRole(Role::Admin);
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $this->other = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Proyektor');
    $this->req = ProcurementRequests::create([
        'note' => 'Mendesak',
        'items' => [['device_type_id' => $this->type->id, 'quantity' => 5, 'reason' => 'Stok menipis'], ['device_type_id' => $this->other->id, 'quantity' => 2, 'reason' => 'Rusak']],
    ], [UploadedFile::fake()->create('nota.pdf', 50, 'application/pdf')]);
    $this->owner = actingAsRole(Role::Owner);
});

function approvePayload(ProcurementRequest $r, array $over = []): array
{
    $r->load('items');

    return ['note' => 'Beli bertahap', 'items' => [
        ['id' => $r->items[0]->id, 'approved_quantity' => 3, 'specification' => 'Laptop 14 inci RAM 8 GB', 'estimated_budget' => 18000000],
        ['id' => $r->items[1]->id, 'approved_quantity' => 0],
    ], ...$over];
}

function registerDevice(int $typeId, ?int $itemId, string $serial = 'SN-1'): Device
{
    return Devices::create(['device_type_id' => $typeId, 'brand' => 'Acer', 'model_name' => 'A1', 'serial_number' => $serial, 'procurement_request_item_id' => $itemId]);
}

it('AC-09.1 Owner melihat daftar dan detail dengan lampiran; yang dibatalkan tidak tampil', function () {
    $cancelled = ProcurementRequests::create(['items' => [['device_type_id' => $this->type->id, 'quantity' => 1, 'reason' => 'x']]]);
    ProcurementRequests::cancel($cancelled);
    $this->actingAs($this->owner, 'web');

    $rows = $this->getJson('/api/v1/owner/procurement-requests')->assertOk()->json('data');
    expect(collect($rows)->pluck('number')->all())->toBe([$this->req->number]);

    $show = $this->getJson("/api/v1/owner/procurement-requests/{$this->req->id}")->assertOk()->json('data');
    expect($show['items'])->toHaveCount(2)->and($show['attachments'])->toHaveCount(1);
    $this->getJson("/api/v1/owner/procurement-requests/{$cancelled->id}")->assertNotFound();
    $this->get('/owner/pengadaan')->assertOk()->assertSee($this->req->number)->assertSee('1 pengajuan menunggu');
    $this->get("/owner/pengadaan/{$this->req->id}")->assertOk()->assertSee('Setujui')->assertSee('nota.pdf');
    $this->get("/owner/pengadaan/{$this->req->id}/lampiran/{$this->req->attachments()->first()->id}")->assertOk();
});

it('AC-09.1 Admin menerima tautan dari notifikasi Owner ke halaman keputusan', function () {
    Notification::fake();
    actingAsRole(Role::Admin);
    $r = ProcurementRequests::create(['items' => [['device_type_id' => $this->type->id, 'quantity' => 1, 'reason' => 'x']]]);

    Notification::assertSentTo($this->owner, EdukomNotification::class, fn ($n) => $n->actionUrl === "/owner/pengadaan/{$r->id}");
});

it('AC-09.2 dan 09.3 menyetujui: spesifikasi, jumlah, anggaran tersimpan; Admin diberi tahu; tercatat di riwayat', function () {
    Notification::fake();
    $this->actingAs($this->owner, 'web');

    $json = $this->postJson("/api/v1/owner/procurement-requests/{$this->req->id}/approve", approvePayload($this->req))->assertOk()->json('data');

    expect($json['status'])->toBe('approved')->and($json['items'][0]['approved_quantity'])->toBe(3)
        ->and($json['items'][0]['specification'])->toBe('Laptop 14 inci RAM 8 GB')->and($json['items'][0]['estimated_budget'])->toBe(18000000)
        ->and($json['items'][1]['approved_quantity'])->toBe(0)->and($json['receipt']['label'])->toBe('Belum Diterima');
    Notification::assertSentTo($this->admin, EdukomNotification::class, fn ($n) => $n->event === 'procurement_request.approved');
    expect(AuditLog::query()->where('action', 'procurement_request.approved')->exists())->toBeTrue();
});

it('AC-09.3 menolak setuju bila jumlah melebihi, spesifikasi kosong, tanpa item, atau semua nol', function () {
    $this->actingAs($this->owner, 'web');
    $url = "/api/v1/owner/procurement-requests/{$this->req->id}/approve";
    $items = approvePayload($this->req)['items'];

    $this->postJson($url, ['items' => [['id' => $items[0]['id'], 'approved_quantity' => 6, 'specification' => 'x'], $items[1]]])->assertUnprocessable();
    $this->postJson($url, ['items' => [['id' => $items[0]['id'], 'approved_quantity' => 2], $items[1]]])->assertUnprocessable();
    $this->postJson($url, ['items' => [$items[0]]])->assertUnprocessable();
    $this->postJson($url, ['items' => [['id' => $items[0]['id'], 'approved_quantity' => 0], $items[1]]])->assertUnprocessable();
    expect($this->req->fresh()->status)->toBe(ProcurementStatus::Submitted);
});

it('AC-09.2 menolak wajib beralasan, final, Admin diberi tahu, dan dapat disalin Admin', function () {
    Notification::fake();
    $this->actingAs($this->owner, 'web');
    $url = "/api/v1/owner/procurement-requests/{$this->req->id}/reject";

    $this->postJson($url, [])->assertUnprocessable();
    $this->postJson($url, ['reason' => 'Anggaran habis'])->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.decision_note', 'Anggaran habis');
    Notification::assertSentTo($this->admin, EdukomNotification::class, fn ($n) => $n->event === 'procurement_request.rejected');

    $this->postJson($url, ['reason' => 'lagi'])->assertConflict()->assertJsonPath('code', 'REQUEST_NOT_OPEN');
    $this->postJson("/api/v1/owner/procurement-requests/{$this->req->id}/approve", approvePayload($this->req))->assertConflict();
    expect(ProcurementRequests::copyRejected($this->req->fresh())->status)->toBe(ProcurementStatus::Submitted);
});

it('AC-09.4 membatalkan keputusan: alasan wajib, kembali Diajukan, isian dikosongkan, riwayat tersimpan', function () {
    $this->actingAs($this->owner, 'web');
    ProcurementDecisions::approve($this->req, approvePayload($this->req));
    $url = "/api/v1/owner/procurement-requests/{$this->req->id}/revoke";

    $this->postJson($url, [])->assertUnprocessable();
    $this->postJson($url, ['reason' => 'Salah ketik jumlah'])->assertOk()->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.items.0.approved_quantity', null);

    $log = AuditLog::query()->where('action', 'procurement_request.revoked')->sole();
    expect($log->reason)->toBe('Salah ketik jumlah')->and($log->before['items'][0]['approved_quantity'])->toBe(3);
    $this->postJson($url, ['reason' => 'lagi'])->assertConflict()->assertJsonPath('code', 'REQUEST_NOT_DECIDED');
});

it('AC-09.4 pembatalan ditolak bila perangkat sudah diterima atau pengajuan ditolak sudah disalin', function () {
    $this->actingAs($this->owner, 'web');
    ProcurementDecisions::approve($this->req, approvePayload($this->req));
    registerDevice($this->type->id, $this->req->items()->first()->id);

    $this->postJson("/api/v1/owner/procurement-requests/{$this->req->id}/revoke", ['reason' => 'x'])->assertConflict()->assertJsonPath('code', 'ALREADY_RECEIVED');

    $rejected = ProcurementRequests::create(['items' => [['device_type_id' => $this->type->id, 'quantity' => 1, 'reason' => 'x']]]);
    ProcurementDecisions::reject($rejected, 'Tidak perlu');
    ProcurementRequests::copyRejected($rejected->fresh());
    $this->postJson("/api/v1/owner/procurement-requests/{$rejected->id}/revoke", ['reason' => 'x'])->assertConflict()->assertJsonPath('code', 'ALREADY_COPIED');
});

it('AC-09.5 penerimaan: Belum, Sebagian, Lengkap dihitung dari perangkat tertaut', function () {
    ProcurementDecisions::approve($this->req, approvePayload($this->req));
    $item = $this->req->items()->first();

    expect(ProcurementDecisions::receipt($this->req->fresh())['status']->label())->toBe('Belum Diterima');
    registerDevice($this->type->id, $item->id, 'A');
    expect(ProcurementDecisions::receipt($this->req->fresh())['status']->label())->toBe('Diterima Sebagian');
    registerDevice($this->type->id, $item->id, 'B');
    registerDevice($this->type->id, $item->id, 'C');
    $receipt = ProcurementDecisions::receipt($this->req->fresh());
    expect($receipt['status']->label())->toBe('Diterima Lengkap')->and($receipt['received'])->toBe(3)->and($receipt['approved'])->toBe(3);

    $this->actingAs($this->owner, 'web');
    $this->getJson("/api/v1/owner/procurement-requests/{$this->req->id}")->assertJsonPath('data.receipt.label', 'Diterima Lengkap');
});

it('AC-09.5 tautan perangkat: jenis salah, melebihi jumlah disetujui, atau pengajuan belum disetujui ditolak', function () {
    $item = $this->req->items()->first();
    expect(fn () => registerDevice($this->type->id, $item->id, 'S0'))->toThrow(ApiException::class);

    ProcurementDecisions::approve($this->req, approvePayload($this->req));
    expect(fn () => registerDevice($this->other->id, $item->id, 'S1'))->toThrow(ApiException::class);

    foreach (['a', 'b', 'c'] as $s) {
        registerDevice($this->type->id, $item->id, $s);
    }
    expect(fn () => registerDevice($this->type->id, $item->id, 'd'))->toThrow(ApiException::class)
        ->and(Device::query()->where('procurement_request_item_id', $item->id)->count())->toBe(3)
        ->and(ProcurementDecisions::receivableItems())->toHaveCount(0);
});

it('AC-09.5 Admin mendaftarkan perangkat dari pengajuan lewat form inventaris', function () {
    ProcurementDecisions::approve($this->req, approvePayload($this->req));
    $item = $this->req->items()->first();
    $this->actingAs($this->admin, 'web');

    $this->get('/admin/inventaris')->assertOk()->assertSee($this->req->number);
    $this->post('/admin/inventaris', ['device_type_id' => $this->type->id, 'brand' => 'Acer', 'model_name' => 'A', 'serial_number' => 'ZZ-1', 'procurement_request_item_id' => $item->id])->assertRedirect();
    expect(Device::query()->where('serial_number', 'ZZ-1')->value('procurement_request_item_id'))->toBe($item->id);
    $this->get('/admin/pengadaan')->assertOk()->assertSee('Diterima Sebagian')->assertSee('Laptop 14 inci RAM 8 GB');
});

it('AC-09.6 pengingat setelah batas hari kerja, satu kali, hanya untuk yang belum diputuskan', function () {
    Notification::fake();
    $this->travelTo(now()->addWeekdays(2));
    expect(ProcurementDecisions::sendReminders())->toBe(0);

    (new PolicyParameterSeeder)->run(['procurement_reminder_workdays']);
    app()->forgetInstance(PolicyParameters::class);
    $this->travelTo(now()->addWeekdays(5));
    expect(ProcurementDecisions::sendReminders())->toBe(1)->and(ProcurementDecisions::sendReminders())->toBe(0);
    Notification::assertSentTo($this->owner, EdukomNotification::class, fn ($n) => $n->event === 'procurement_request.reminder');
});

it('halaman web Owner: setujui, tolak, dan batalkan keputusan', function () {
    $this->withHeaders(['Accept' => 'text/html', 'Referer' => 'http://localhost']);
    $this->actingAs($this->owner, 'web');
    $p = approvePayload($this->req);
    $p['items'] = collect($p['items'])->keyBy('id')->all();
    $p['items'][$this->req->items[0]->id]['estimated_budget'] = '18.000.000';

    $this->post("/owner/pengadaan/{$this->req->id}/setujui", $p)->assertRedirect("/owner/pengadaan/{$this->req->id}");
    expect($this->req->fresh()->status)->toBe(ProcurementStatus::Approved)->and($this->req->items()->first()->estimated_budget)->toBe(18000000);
    $this->get("/owner/pengadaan/{$this->req->id}")->assertOk()->assertSee('Rp18.000.000')->assertSee('Batalkan keputusan');

    $this->post("/owner/pengadaan/{$this->req->id}/batalkan-keputusan", ['reason' => 'Koreksi'])->assertRedirect();
    $this->post("/owner/pengadaan/{$this->req->id}/tolak", ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post("/owner/pengadaan/{$this->req->id}/tolak", ['reason' => 'Tidak perlu'])->assertRedirect();
    expect($this->req->fresh()->status)->toBe(ProcurementStatus::Rejected);
});

it('matriks akses: hanya Owner; Admin, Tentor, Kurir 403 dan tamu 401', function () {
    $url = "/api/v1/owner/procurement-requests/{$this->req->id}";
    auth()->forgetGuards();
    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->getJson('/api/v1/owner/procurement-requests')->assertUnauthorized();

    foreach ([Role::Admin, Role::Tentor, Role::Kurir] as $role) {
        actingAsRole($role);
        $this->getJson('/api/v1/owner/procurement-requests')->assertForbidden();
        $this->postJson("{$url}/approve", approvePayload($this->req))->assertForbidden();
        $this->postJson("{$url}/reject", ['reason' => 'x'])->assertForbidden();
        $this->postJson("{$url}/revoke", ['reason' => 'x'])->assertForbidden();
        $this->get('/owner/pengadaan')->assertForbidden();
    }
    expect($this->req->fresh()->status)->toBe(ProcurementStatus::Submitted);
});
