<?php

use App\Domain\Inventory\DeviceIssues;
use App\Domain\Repair\RepairTickets;
use App\Enums\DeviceStatus;
use App\Enums\IssueReportStatus;
use App\Enums\RepairTicketStatus as S;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\AuditLog;
use App\Models\RepairTicket;

/**
 * TTK4 (INT-10, REL-08): mesin status tiket perbaikan diuji lengkap. Setiap aksi dicoba pada setiap status;
 * hanya transisi yang diizinkan boleh berhasil, selebihnya ditolak tanpa mengubah tiket, perangkat, atau laporan.
 */

/** Tiket pada status tertentu lewat alur sungguhan (bukan menimpa kolom), dengan data siap selesai. */
function ttk4Ticket(S $status): RepairTicket
{
    $t = ttk1Ticket();
    actingAsRole(Role::Teknisi);
    if ($status === S::Open) {
        return $t->fresh();
    }
    RepairTickets::start($t, now()->subDay()->toDateString());
    RepairTickets::addAction($t, now()->toDateString(), 'Ganti komponen');
    RepairTickets::update($t, ['finished_at' => now()->toDateString()]);
    if ($status === S::UnrepairableProposed || $status === S::Unrepairable) {
        RepairTickets::requestUnrepairable($t, 'Tidak ekonomis untuk diperbaiki.');
        if ($status === S::Unrepairable) {
            actingAsRole(Role::Admin);
            DeviceIssues::confirmUnrepairable($t);
        }
    }
    if ($status === S::Repaired) {
        RepairTickets::complete($t);
    }

    return $t->fresh();
}

function ttk4Actions(): array
{
    return [
        'start' => fn ($t) => RepairTickets::start($t),
        'update' => fn ($t) => RepairTickets::update($t, ['cost' => 1000]),
        'addAction' => fn ($t) => RepairTickets::addAction($t, now()->toDateString(), 'Tindakan baru'),
        'addPart' => fn ($t) => RepairTickets::addPart($t, 'Komponen', 1),
        'complete' => fn ($t) => RepairTickets::complete($t),
        'requestUnrepairable' => fn ($t) => RepairTickets::requestUnrepairable($t, 'Alasan yang cukup jelas.'),
        'confirmUnrepairable' => fn ($t) => DeviceIssues::confirmUnrepairable($t),
    ];
}

/** status asal => aksi yang diizinkan */
const TTK4_ALLOWED = [
    'open' => ['start'],
    'in_progress' => ['update', 'addAction', 'addPart', 'complete', 'requestUnrepairable'],
    'unrepairable_proposed' => ['confirmUnrepairable'],
    'repaired' => [],
    'unrepairable' => [],
];

it('setiap aksi pada setiap status: hanya transisi yang diizinkan yang berhasil', function (string $status, string $action) {
    $t = ttk4Ticket(S::from($status));
    $actor = in_array($action, ['confirmUnrepairable'], true) ? Role::Admin : Role::Teknisi;
    actingAsRole($actor);
    $snapshot = fn () => [$t->fresh()->only(['status', 'cost', 'closed_at', 'active_device_id']), $t->device->fresh()->status, $t->report->fresh()->status, $t->statusChanges()->count(), $t->actions()->count(), $t->parts()->count()];
    $before = $snapshot();

    if (in_array($action, TTK4_ALLOWED[$status], true)) {
        ttk4Actions()[$action]($t);
        expect($snapshot())->not->toEqual($before);
    } else {
        expect(fn () => ttk4Actions()[$action]($t))->toThrow(ApiException::class);
        expect($snapshot())->toEqual($before);
    }
})->with(fn () => collect(array_keys(TTK4_ALLOWED))->crossJoin(array_keys(ttk4Actions()))->all());

it('jalur Selesai: Dibuka → Dikerjakan → Selesai Diperbaiki dengan perangkat, laporan, dan riwayat konsisten', function () {
    $t = ttk4Ticket(S::Open);
    expect($t->device->status)->toBe(DeviceStatus::Repair)->and($t->report->status)->toBe(IssueReportStatus::Confirmed)->and($t->active_device_id)->toBe($t->device_id);

    RepairTickets::start($t);
    expect($t->fresh()->status)->toBe(S::InProgress)->and($t->device->fresh()->status)->toBe(DeviceStatus::Repair);

    RepairTickets::addAction($t, now()->toDateString(), 'Servis');
    RepairTickets::update($t, ['finished_at' => now()->toDateString()]);
    RepairTickets::complete($t);

    $t = $t->fresh();
    expect($t->status)->toBe(S::Repaired)->and($t->device->status)->toBe(DeviceStatus::Available)->and($t->report->status)->toBe(IssueReportStatus::Closed)->and($t->active_device_id)->toBeNull()
        ->and($t->statusChanges()->orderBy('id')->get()->map(fn ($c) => [$c->from_status?->value ?? $c->from_status, $c->to_status?->value ?? $c->to_status])->all())
        ->toBe([[null, 'open'], ['open', 'in_progress'], ['in_progress', 'repaired']]);
});

it('jalur Tidak Dapat Diperbaiki: Dikerjakan → Diajukan → (Admin) Tidak Dapat Diperbaiki, perangkat Nonaktif', function () {
    $t = ttk4Ticket(S::UnrepairableProposed);
    expect($t->device->status)->toBe(DeviceStatus::Repair)->and($t->active_device_id)->toBe($t->device_id);

    actingAsRole(Role::Admin);
    DeviceIssues::confirmUnrepairable($t);

    $t = $t->fresh();
    expect($t->status)->toBe(S::Unrepairable)->and($t->device->status)->toBe(DeviceStatus::Inactive)->and($t->active_device_id)->toBeNull()
        ->and($t->statusChanges()->count())->toBe(4);
});

it('invarian: active_device_id terisi tepat untuk status aktif dan perangkat berstatus sesuai', function () {
    foreach ([S::Open, S::InProgress, S::UnrepairableProposed, S::Repaired, S::Unrepairable] as $status) {
        $t = ttk4Ticket($status);
        $active = in_array($status, [S::Open, S::InProgress, S::UnrepairableProposed], true);
        $deviceStatus = match ($status) {
            S::Repaired => DeviceStatus::Available,
            S::Unrepairable => DeviceStatus::Inactive,
            default => DeviceStatus::Repair,
        };
        expect($t->active_device_id)->toBe($active ? $t->device_id : null, $status->value)->and($t->device->fresh()->status)->toBe($deviceStatus, $status->value);
    }
});

it('dua penyelesaian bersamaan: yang kedua ditolak dan perangkat, laporan, serta notifikasi tidak ganda', function () {
    $t = ttk4Ticket(S::InProgress);
    $stale = RepairTicket::query()->findOrFail($t->id); // salinan basi dari permintaan kedua

    RepairTickets::complete($t);
    expect(fn () => RepairTickets::complete($stale))->toThrow(ApiException::class);
    expect(AuditLog::query()->where('action', 'repair_ticket.completed')->count())->toBe(1)
        ->and($t->statusChanges()->where('to_status', 'repaired')->count())->toBe(1)
        ->and($t->report->events()->where('event', 'closed')->count())->toBe(1);
});

it('mulai dan selesai bersamaan dari salinan basi: transisi kedua tidak melompati status', function () {
    $t = ttk4Ticket(S::Open);
    $stale = RepairTicket::query()->findOrFail($t->id);
    RepairTickets::start($t);
    expect(fn () => RepairTickets::start($stale))->toThrow(ApiException::class);
    expect(fn () => RepairTickets::complete($stale))->toThrow(ApiException::class); // belum ada tindakan
    expect($t->fresh()->status)->toBe(S::InProgress);
});
