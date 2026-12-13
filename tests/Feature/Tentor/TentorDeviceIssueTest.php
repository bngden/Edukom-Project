<?php

use App\Domain\Inventory\DeviceIssues;
use App\Domain\Inventory\Devices;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\Role;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\School;
use App\Models\Tutor;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function tt53As($u): void
{
    auth()->forgetGuards();
    test()->actingAs($u, 'web');
}

function tt53Unit(string $sn, ?int $schoolId): Device
{
    return Devices::create(['device_type_id' => test()->type->id, 'brand' => 'Acer', 'model_name' => 'A3', 'serial_number' => $sn, 'acquired_on' => '2026-01-01', 'condition' => 'good', 'school_id' => $schoolId]);
}

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    Storage::fake();
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run(['session_duration_minutes', 'inter_school_gap_warning_minutes', 'follow_up_urgent_days', 'damage_report_verification_workdays']);
    $this->world = scheduleWorld();
    $this->admin = actingAsRole(Role::Admin);
    $id = readySchedule($this->world);
    $this->postJson(scheduleUrl($this->world, $id, '/publish'), ['confirm_laptop_check' => true])->assertOk();
    $this->tutor = $this->world['tutor'];
    $this->user = tutorAccount($this->tutor);
    $this->other = tutorAccount(Tutor::factory()->create(['name' => 'Candra Wijaya']));
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $this->damage = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Layar rusak');
    $this->minor = DeviceReferences::create(DeviceReferenceKind::IssueCategory, 'Aplikasi lambat');
    DeviceReferences::rename($this->minor, 'Aplikasi lambat', false);
    $this->device = tt53Unit('TN-1', $this->world['school']->id);
    $this->foreign = tt53Unit('TN-2', School::factory()->create()->id);
    $this->office = tt53Unit('TN-3', null);
    tt53As($this->user);
    $this->body = fn (array $o = []) => $o + ['device_id' => $this->device->id, 'category_id' => $this->damage->id, 'description' => 'Layar retak', 'photo' => UploadedFile::fake()->create('p.jpg', 20, 'image/jpeg')];
});

it('AC-TN-18.1: kode aset membuka profil singkat perangkat di sekolah tentor', function () {
    $d = $this->getJson('/api/v1/tentor/devices/lookup?code='.strtolower($this->device->asset_code))->assertOk()->json('data');
    expect($d['id'])->toBe($this->device->id)->and($d['school'])->toBe($this->world['school']->name)->and($d['reportable'])->toBeTrue()
        ->and(collect($d['categories'])->pluck('is_damage', 'name')->all())->toBe(['Layar rusak' => true, 'Aplikasi lambat' => false]);
    $this->getJson('/api/v1/tentor/devices/lookup?code=TIDAK-ADA')->assertNotFound();
    $this->getJson('/api/v1/tentor/devices/lookup?code='.$this->foreign->asset_code)->assertNotFound();
    $this->getJson('/api/v1/tentor/devices/lookup?code='.$this->office->asset_code)->assertNotFound();
    $this->getJson('/api/v1/tentor/devices/lookup')->assertStatus(422);
});

it('AC-TN-18.2: foto, kategori, uraian wajib', function () {
    $url = '/api/v1/tentor/device-issue-reports';
    $this->postJson($url, ($this->body)(['photo' => null]))->assertStatus(422)->assertJsonValidationErrors('photo');
    $this->postJson($url, ($this->body)(['description' => '']))->assertStatus(422)->assertJsonValidationErrors('description');
    $this->postJson($url, ($this->body)(['category_id' => null]))->assertStatus(422)->assertJsonValidationErrors('category_id');
    $this->postJson($url, ($this->body)(['category_id' => 999999]))->assertStatus(422);
    $this->postJson($url, ($this->body)(['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))->assertStatus(422)->assertJsonValidationErrors('photo');
    expect(DeviceIssueReport::query()->count())->toBe(0);
});

it('AC-TN-18.3: kerusakan menandai Rusak; kendala biasa tidak mengubah status', function () {
    $r = $this->postJson('/api/v1/tentor/device-issue-reports', ($this->body)())->assertCreated()->json('data');
    expect($r['is_damage'])->toBeTrue()->and($this->device->fresh()->status)->toBe(DeviceStatus::Damaged);
    $other = tt53Unit('TN-4', $this->world['school']->id);
    $r2 = $this->postJson('/api/v1/tentor/device-issue-reports', ($this->body)(['device_id' => $other->id, 'category_id' => $this->minor->id]))->assertCreated()->json('data');
    expect($r2['is_damage'])->toBeFalse()->and($other->fresh()->status)->toBe(DeviceStatus::Available);
    $rep = DeviceIssueReport::query()->findOrFail($r2['id']);
    expect($rep->reporter_role)->toBe('tentor')->and($rep->photo_path)->not->toBeNull();
    // Admin menolak laporan kendala biasa: status perangkat tetap.
    tt53As($this->admin);
    DeviceIssues::reject($rep, 'Bukan masalah perangkat');
    expect($other->fresh()->status)->toBe(DeviceStatus::Available);
});

it('AC-TN-18.3: perangkat di luar sekolah tentor ditolak 404', function () {
    $this->postJson('/api/v1/tentor/device-issue-reports', ($this->body)(['device_id' => $this->foreign->id]))->assertNotFound();
    $this->postJson('/api/v1/tentor/device-issue-reports', ($this->body)(['device_id' => $this->office->id]))->assertNotFound();
    expect($this->foreign->fresh()->status)->toBe(DeviceStatus::Available);
});

it('AC-TN-18.4: laporan diteruskan ke Admin dan hasil verifikasi diberitahukan ke pelapor', function () {
    $r = $this->postJson('/api/v1/tentor/device-issue-reports', ($this->body)())->assertCreated()->json('data');
    expect($this->admin->notifications()->where('data->event', 'device_issue.reported')->count())->toBe(1);
    tt53As($this->admin);
    DeviceIssues::confirmDamage(DeviceIssueReport::query()->findOrFail($r['id']), 'Dikirim ke Teknisi');
    expect($this->user->notifications()->where('data->event', 'device_issue.decided')->count())->toBe(1);
    tt53As($this->user);
    $row = $this->getJson('/api/v1/tentor/device-issue-reports')->assertOk()->json('data.0');
    expect($row['status'])->toBe('confirmed')->and($row['decision_note'])->toBe('Dikirim ke Teknisi');
});

it('matriks akses: daftar hanya milik sendiri, peran lain 403, tamu 401', function () {
    $this->postJson('/api/v1/tentor/device-issue-reports', ($this->body)())->assertCreated();
    tt53As($this->other);
    expect($this->getJson('/api/v1/tentor/device-issue-reports')->assertOk()->json('data'))->toBe([]);
    $this->getJson('/api/v1/tentor/devices/lookup?code='.$this->device->asset_code)->assertNotFound();
    $this->postJson('/api/v1/tentor/device-issue-reports', ($this->body)(['device_id' => $this->device->id]))->assertNotFound();
    tt53As($this->admin);
    foreach (['/api/v1/tentor/device-issue-reports', '/api/v1/tentor/devices/lookup?code=x'] as $u) {
        $this->getJson($u)->assertForbidden();
    }
    $this->postJson('/api/v1/tentor/device-issue-reports', ($this->body)())->assertForbidden();
    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();
    $this->getJson('/api/v1/tentor/device-issue-reports')->assertUnauthorized();
    $this->getJson('/api/v1/tentor/devices/lookup?code=x')->assertUnauthorized();
    $this->postJson('/api/v1/tentor/device-issue-reports', [])->assertUnauthorized();
});

it('halaman kendala perangkat tampil dan Admin dapat mengubah jenis kategori', function () {
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/tentor/kendala-perangkat')->assertOk()->assertSee('Cari perangkat');
    expect($this->minor->fresh()->is_damage)->toBeFalse();
    DeviceReferences::rename($this->minor, 'Aplikasi lambat', true);
    expect($this->minor->fresh()->is_damage)->toBeTrue();
});
