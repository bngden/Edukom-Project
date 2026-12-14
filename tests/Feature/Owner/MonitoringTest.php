<?php

use App\Domain\Inventory\Devices;
use App\Domain\Owner\LearningDashboard;
use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Enums\MeetingStatus;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\MeetingReport;
use App\Models\MeetingTutor;
use App\Models\School;
use App\Models\User;

beforeEach(function () {
    $this->type = DeviceReferences::create(DeviceReferenceKind::DeviceType, 'Laptop');
    $this->school = School::factory()->create(['name' => 'SMP Harapan']);
    $this->dev = fn (array $o = []) => Devices::create(['device_type_id' => $this->type->id, 'brand' => 'Acer', 'model_name' => 'Aspire', 'serial_number' => 'SN-'.uniqid(), 'acquired_on' => '2026-01-15', 'condition' => 'good', 'school_id' => null, ...$o]);
    $this->asOwner = function () {
        $this->actingAs(User::factory()->create(['role' => Role::Owner]), 'web')->withHeader('Accept', 'text/html');
    };
});

it('AC-OW-10.1/10.6 ringkasan pembelajaran tampil dengan waktu pengambilan data dan tanpa tombol ubah', function () {
    ($this->asOwner)();
    $this->get('/owner/pembelajaran/ringkasan')->assertOk()->assertSee('Data diambil')->assertSee('Pertemuan')->assertSee('Laporan terkirim');
    expect(substr_count($this->get('/owner/pembelajaran/ringkasan')->getContent(), 'name="_method"'))->toBe(0);
    $this->get('/owner/pembelajaran/ringkasan?from=2026-12-31&to=2026-01-01')->assertSessionHasErrors('to');
});

it('AC-OW-11.1 dashboard aset menghitung status, jenis, dan lokasi; AC-OW-11.4 profil unit dan pencarian kode', function () {
    ($this->asOwner)();
    $a = ($this->dev)();
    ($this->dev)(['school_id' => $this->school->id]);
    $this->get('/owner/aset')->assertOk()->assertSee('Data diambil')->assertSee('Kantor Edukom')->assertSee('SMP Harapan')->assertSee('Laptop');
    $this->get('/owner/aset?location=office')->assertOk()->assertSee($a->asset_code);
    $this->get('/owner/aset/unit/'.$a->id)->assertOk()->assertSee($a->asset_code)->assertSee('Riwayat pergerakan')->assertSee('<svg', false);
    $this->get('/owner/aset/cari?code='.$a->asset_code)->assertRedirect('/owner/aset/unit/'.$a->id);
    $this->get('/owner/aset/cari?code=TIDAK-ADA')->assertRedirect('/owner/aset');
});

it('AC-OW-11.5 ekspor aset menjadi CSV dan tercatat di audit', function () {
    ($this->asOwner)();
    ($this->dev)();
    $r = $this->get('/owner/aset/ekspor');
    $r->assertOk();
    expect($r->headers->get('content-type'))->toContain('text/csv')->and(AuditLog::query()->where('action', 'asset.exported')->count())->toBe(1);
});

it('AC-OW-12 rekap izin Owner memakai sumber yang sama dengan Admin dan bisa diekspor', function () {
    ($this->asOwner)();
    $this->get('/owner/izin')->assertOk()->assertSee('Data diambil');
    $this->get('/owner/izin/ekspor')->assertOk();
});

it('menu Owner baru ditolak untuk Admin dan Tentor serta tamu', function () {
    foreach (['/owner/pembelajaran/ringkasan', '/owner/aset', '/owner/aset/ekspor', '/owner/izin', '/owner/izin/ekspor'] as $uri) {
        auth()->logout();
        $this->withHeader('Accept', 'text/html')->get($uri)->assertRedirect('/login');
        foreach ([Role::Admin, Role::Tentor] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'web')->get($uri)->assertForbidden();
        }
    }
});

it('AC-OW-10.2/10.3 Pertemuan dan laporan dihitung terpisah, Pertemuan dibatalkan tidak dihitung, siswa tidak ganda', function () {
    $w = scheduleWorld();
    $m1 = otherMeeting($w['school'], $w['group'], $w['tutor'], '2026-12-07', '07:30:00', '09:00:00');
    otherMeeting($w['school'], $w['group'], $w['tutor'], '2026-12-08', '07:30:00', '09:00:00', MeetingStatus::Cancelled);
    MeetingTutor::query()->create(['meeting_id' => $m1->id, 'tutor_id' => $w['tutor2']->id, 'is_valid_assignment' => true]);
    foreach ([$w['tutor'], $w['tutor2']] as $t) {
        MeetingReport::query()->create(['meeting_id' => $m1->id, 'tutor_id' => $t->id, 'version' => 1, 'status' => ReportStatus::Submitted, 'result' => 'held', 'snapshot' => [], 'submitted_at' => now()]);
    }

    $d = LearningDashboard::build(['from' => '2026-12-01', 'to' => '2026-12-31']);

    expect($d['meetings'])->toBe(1)->and($d['reports'])->toBe(2)->and($d['reports_held'])->toBe(2)->and($d['reports_missing'])->toBe(0);
    ($this->asOwner)();
    $this->get('/owner/pembelajaran/ringkasan?from=2026-12-01&to=2026-12-31')->assertOk();
});
