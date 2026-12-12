<?php

use App\Domain\Inventory\Devices;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Procurement\ProcurementRequests;
use App\Domain\Reference\DeviceReferences;
use App\Domain\Versioning\VersionTimeline;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\ProcurementStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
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
});

function procPayload(array $over = []): array
{
    return ['note' => 'Mendesak', 'items' => [['device_type_id' => test()->type->id, 'quantity' => 5, 'reason' => 'Stok menipis']], ...$over];
}

function makeRequest(array $over = []): ProcurementRequest
{
    return ProcurementRequests::create(procPayload($over));
}

function setMinStock(int $value): void
{
    (new PolicyParameterSeeder)->run(['min_device_stock']);
    $parameter = PolicyParameter::query()->where('key', 'min_device_stock')->sole();
    $version = new PolicyParameterVersion(['policy_parameter_id' => $parameter->id, 'value' => $value, 'effective_from' => '2026-01-01']);
    VersionTimeline::add($version->setRelation('parameter', $parameter), 'Uji');
    app()->forgetInstance(PolicyParameters::class);
}

it('AC-29.1 mengirim pengajuan: Diajukan, bernomor, lampiran tersimpan, Owner diberi tahu', function () {
    Notification::fake();
    $owner = actingAsRole(Role::Owner);
    actingAsRole(Role::Admin);

    $r = $this->postJson('/api/v1/procurement-requests', procPayload() + ['attachments' => [UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf')]])
        ->assertCreated()->json('data');

    expect($r['status'])->toBe('submitted')->and($r['number'])->toBe(sprintf('PGD-%06d', $r['id']))
        ->and($r['items'][0]['quantity'])->toBe(5)->and($r['attachments'])->toHaveCount(1);
    Storage::assertExists(ProcurementRequest::query()->find($r['id'])->attachments->first()->file_path);
    Notification::assertSentTo($owner, EdukomNotification::class);
    expect(AuditLog::query()->where('action', 'procurement_request.submitted')->count())->toBe(1);

    $this->getJson("/api/v1/procurement-requests/{$r['id']}/attachments/".$r['attachments'][0]['id'])->assertOk();
});

it('AC-29.1 validasi: kebutuhan wajib, jumlah positif, jenis aktif, lampiran jenis dan ukuran', function () {
    $off = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Tablet');
    DeviceReferences::deactivate($off);

    $this->postJson('/api/v1/procurement-requests', ['items' => []])->assertUnprocessable()->assertJsonValidationErrors('items');
    $this->postJson('/api/v1/procurement-requests', procPayload(['items' => [['device_type_id' => $this->type->id, 'quantity' => 0, 'reason' => 'x']]]))->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
    $this->postJson('/api/v1/procurement-requests', procPayload(['items' => [['device_type_id' => $this->type->id, 'quantity' => 1, 'reason' => '']]]))->assertUnprocessable()->assertJsonValidationErrors('items.0.reason');
    $this->postJson('/api/v1/procurement-requests', procPayload(['items' => [['device_type_id' => $off->id, 'quantity' => 1, 'reason' => 'x']]]))->assertUnprocessable()->assertJsonValidationErrors('items.0.device_type_id');
    $this->postJson('/api/v1/procurement-requests', procPayload(['attachments' => [UploadedFile::fake()->create('a.exe', 10)]]))->assertUnprocessable()->assertJsonValidationErrors('attachments.0');
    $this->postJson('/api/v1/procurement-requests', procPayload(['attachments' => [UploadedFile::fake()->create('a.pdf', 6000, 'application/pdf')]]))->assertUnprocessable()->assertJsonValidationErrors('attachments.0');
    expect(ProcurementRequest::query()->count())->toBe(0);
});

it('AC-29.2 memperingatkan stok di bawah batas minimum tanpa menghalangi', function () {
    setMinStock(3);
    Devices::create(['device_type_id' => $this->type->id, 'brand' => 'A', 'model_name' => 'B', 'serial_number' => 'S1']);

    $w = $this->getJson("/api/v1/procurement-requests/warnings?device_type_ids[]={$this->type->id}")->assertOk()->json('data');
    expect($w)->toHaveCount(1)->and($w[0]['type'])->toBe('low_stock')->and($w[0]['available'])->toBe(1)->and($w[0]['minimum'])->toBe(3);

    $this->postJson('/api/v1/procurement-requests', procPayload())->assertCreated()->assertJsonPath('warnings.0.type', 'low_stock');

    foreach (['S2', 'S3'] as $sn) {
        Devices::create(['device_type_id' => $this->type->id, 'brand' => 'A', 'model_name' => 'B', 'serial_number' => $sn]);
    }
    $after = $this->getJson("/api/v1/procurement-requests/warnings?device_type_ids[]={$this->type->id}")->json('data');
    expect(collect($after)->pluck('type')->all())->toBe(['pending_similar']);

    $d = Devices::create(['device_type_id' => $this->other->id, 'brand' => 'A', 'model_name' => 'B', 'serial_number' => 'P1']);
    Devices::changeStatus($d, DeviceStatus::Damaged);
    $w = $this->getJson("/api/v1/procurement-requests/warnings?device_type_ids[]={$this->other->id}")->json('data');
    expect($w[0]['available'])->toBe(0);
});

it('AC-29.2 tanpa batas minimum yang dikonfigurasi, peringatan stok tidak muncul', function () {
    expect(ProcurementRequests::warnings([$this->type->id]))->toBe([]);
});

it('AC-29.3 memperingatkan pengajuan serupa yang masih menunggu tanpa menghalangi', function () {
    $first = makeRequest();

    $w = $this->getJson("/api/v1/procurement-requests/warnings?device_type_ids[]={$this->type->id}")->json('data');
    expect($w[0]['type'])->toBe('pending_similar')->and($w[0]['request_numbers'])->toBe([$first->number]);

    $this->postJson('/api/v1/procurement-requests', procPayload())->assertCreated()->assertJsonPath('warnings.0.request_numbers.0', $first->number);
    expect(ProcurementRequest::query()->count())->toBe(2);

    ProcurementRequests::cancel($first);
    $other = $this->getJson("/api/v1/procurement-requests/warnings?device_type_ids[]={$this->other->id}")->json('data');
    expect($other)->toBe([]);
});

it('AC-29.4 mengubah dan membatalkan selama belum diputuskan', function () {
    $r = makeRequest();

    $this->patchJson("/api/v1/procurement-requests/{$r->id}", ['items' => [['device_type_id' => $this->other->id, 'quantity' => 2, 'reason' => 'Rusak']], 'note' => null])
        ->assertOk()->assertJsonPath('data.items.0.device_type.name', 'Proyektor')->assertJsonPath('data.note', null);
    expect(AuditLog::query()->where('action', 'procurement_request.updated')->count())->toBe(1);

    $this->postJson("/api/v1/procurement-requests/{$r->id}/cancel", ['reason' => 'Salah'])->assertOk()->assertJsonPath('data.status', 'cancelled');
    $this->patchJson("/api/v1/procurement-requests/{$r->id}", ['note' => 'x'])->assertConflict()->assertJsonPath('code', 'REQUEST_NOT_OPEN');
    $this->postJson("/api/v1/procurement-requests/{$r->id}/cancel")->assertConflict();
    $this->deleteJson("/api/v1/procurement-requests/{$r->id}")->assertStatus(405);
    expect(AuditLog::query()->where('action', 'procurement_request.cancelled')->first()->reason)->toBe('Salah');
});

it('AC-29.4 pengajuan yang ditolak tidak diubah tetapi dapat disalin', function () {
    $r = makeRequest();
    $r->forceFill(['status' => ProcurementStatus::Rejected, 'decided_at' => now()])->save();

    $this->patchJson("/api/v1/procurement-requests/{$r->id}", ['note' => 'x'])->assertConflict();
    $copy = $this->postJson("/api/v1/procurement-requests/{$r->id}/copy")->assertCreated()->json('data');

    expect($copy['status'])->toBe('submitted')->and($copy['copied_from_id'])->toBe($r->id)->and($copy['number'])->not->toBe($r->number)
        ->and($copy['items'][0]['quantity'])->toBe(5)->and($r->fresh()->status)->toBe(ProcurementStatus::Rejected);

    $open = makeRequest();
    $this->postJson("/api/v1/procurement-requests/{$open->id}/copy")->assertConflict()->assertJsonPath('code', 'NOT_REJECTED');
});

it('AC-29.5 menyaring berdasarkan status, jenis, dan tanggal', function () {
    $a = makeRequest();
    $b = ProcurementRequests::create(procPayload(['items' => [['device_type_id' => $this->other->id, 'quantity' => 1, 'reason' => 'x']]]));
    $b->forceFill(['submitted_at' => '2026-01-10 10:00:00'])->save();
    ProcurementRequests::cancel($a);
    $count = fn (string $q) => count($this->getJson("/api/v1/procurement-requests?{$q}")->assertOk()->json('data'));

    expect($count(''))->toBe(2)->and($count('status=cancelled'))->toBe(1)->and($count('status=submitted'))->toBe(1)
        ->and($count("device_type_id={$this->other->id}"))->toBe(1)->and($count('from=2026-01-01&to=2026-01-31'))->toBe(1)
        ->and($count('from=2026-02-01'))->toBe(1);
    $this->getJson('/api/v1/procurement-requests?status=bogus')->assertUnprocessable();
    $this->getJson('/api/v1/procurement-requests?from=2026-02-01&to=2026-01-01')->assertUnprocessable();
});

it('halaman Pengadaan: daftar, kirim dengan peringatan, ubah, batalkan, salin', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => '']);
    $this->get('/admin/pengadaan')->assertOk()->assertSee('Belum ada pengajuan pengadaan.');
    makeRequest();
    $this->post('/admin/pengadaan', procPayload())->assertRedirect('/admin/pengadaan')->assertSessionHas('warnings');
    $this->post('/admin/pengadaan', ['items' => []])->assertSessionHasErrors('items');
    $r = ProcurementRequest::query()->orderBy('id')->first();
    $this->get('/admin/pengadaan')->assertOk()->assertSee($r->number)->assertSee('Diajukan');
    $this->patch("/admin/pengadaan/{$r->id}", ['note' => 'baru'])->assertRedirect();
    $this->post("/admin/pengadaan/{$r->id}/batalkan")->assertRedirect();
    $r->forceFill(['status' => ProcurementStatus::Rejected])->save();
    $this->get('/admin/pengadaan')->assertSee('Salin jadi pengajuan baru');
    $this->post("/admin/pengadaan/{$r->id}/salin")->assertRedirect('/admin/pengadaan');
    expect(ProcurementRequest::query()->count())->toBe(3);
});

it('jenis perangkat yang dipakai pengajuan tidak dapat dihapus', function () {
    makeRequest();

    $this->deleteJson("/api/v1/device-references/items/{$this->type->id}")->assertConflict();
});

it('peran selain Admin ditolak di API dan halaman', function (Role $role) {
    $r = makeRequest();
    actingAsRole($role);

    $this->getJson('/api/v1/procurement-requests')->assertForbidden();
    $this->getJson("/api/v1/procurement-requests/warnings?device_type_ids[]={$this->type->id}")->assertForbidden();
    $this->postJson('/api/v1/procurement-requests', procPayload())->assertForbidden();
    $this->getJson("/api/v1/procurement-requests/{$r->id}")->assertForbidden();
    $this->patchJson("/api/v1/procurement-requests/{$r->id}", ['note' => 'x'])->assertForbidden();
    $this->postJson("/api/v1/procurement-requests/{$r->id}/cancel")->assertForbidden();
    $this->postJson("/api/v1/procurement-requests/{$r->id}/copy")->assertForbidden();
    $this->get('/admin/pengadaan')->assertForbidden();
    expect($r->fresh()->status)->toBe(ProcurementStatus::Submitted)->and(ProcurementRequest::query()->count())->toBe(1);
})->with('all_roles_except_admin');

it('tamu menerima 401 pada Pengadaan', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/procurement-requests')->assertUnauthorized();
    $this->postJson('/api/v1/procurement-requests', [])->assertUnauthorized();
});
