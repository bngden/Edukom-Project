<?php

namespace App\Domain\Procurement;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Policy\PolicyParameters;
use App\Enums\ProcurementReceipt;
use App\Enums\ProcurementStatus;
use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Notifications\EdukomNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan Owner atas pengajuan pengadaan (OW-09). Disetujui menetapkan spesifikasi, jumlah, dan perkiraan
 * anggaran per item; Ditolak final dan beralasan. Pengajuan yang sudah diputuskan tidak berubah; Owner hanya dapat
 * membatalkan keputusan dengan alasan, dan pengajuan kembali Diajukan.
 */
class ProcurementDecisions
{
    /**
     * @param  array{status?: ?string}  $filters
     * @return Builder<ProcurementRequest>
     */
    public static function query(array $filters = []): Builder
    {
        return ProcurementRequest::query()
            ->with(['items.type:id,name', 'items' => fn ($q) => $q->withCount('devices')])
            ->withCount('attachments')
            ->where('status', '!=', ProcurementStatus::Cancelled->value)
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            // Yang menunggu keputusan tampil lebih dulu, lalu yang terbaru.
            ->orderByRaw("case when status = 'submitted' then 0 else 1 end")
            ->orderByDesc('submitted_at')->orderByDesc('id');
    }

    /**
     * @param  array{note?: ?string, items: list<array{id: int, approved_quantity: int, specification?: ?string, estimated_budget?: ?int}>}  $data
     */
    public static function approve(ProcurementRequest $request, array $data): ProcurementRequest
    {
        return DB::transaction(function () use ($request, $data) {
            $request = self::lockOpen($request);
            $request->load('items.type:id,name');
            $before = self::snapshot($request);
            $input = collect($data['items'] ?? [])->keyBy(fn ($i) => (int) $i['id']);

            if ($input->keys()->sort()->values()->all() !== $request->items->pluck('id')->sort()->values()->all()) {
                throw ApiException::validation('Keputusan harus memuat seluruh item pengajuan.', ['items' => ['Lengkapi seluruh item pengajuan.']]);
            }

            $total = 0;
            foreach ($request->items as $item) {
                $row = $input[$item->id];
                $qty = (int) $row['approved_quantity'];

                if ($qty < 0 || $qty > $item->quantity) {
                    throw ApiException::validation('Jumlah disetujui tidak valid.', ['items' => ["Jumlah disetujui {$item->type?->name} harus 0 sampai {$item->quantity}."]]);
                }
                $spec = filled($row['specification'] ?? null) ? trim($row['specification']) : null;
                if ($qty > 0 && $spec === null) {
                    throw ApiException::validation('Spesifikasi wajib diisi.', ['items' => ["Spesifikasi {$item->type?->name} wajib diisi."]]);
                }

                $item->forceFill([
                    'approved_quantity' => $qty, 'specification' => $spec,
                    'estimated_budget' => filled($row['estimated_budget'] ?? null) ? (int) $row['estimated_budget'] : null,
                ])->save();
                $total += $qty;
            }

            if ($total === 0) {
                throw ApiException::validation('Tidak ada perangkat yang disetujui.', ['items' => ['Setujui minimal satu perangkat, atau tolak pengajuan.']]);
            }

            $request->forceFill([
                'status' => ProcurementStatus::Approved, 'decided_at' => now(), 'decided_by' => auth()->id(),
                'decision_note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
            ])->save();
            $request->load('items.type:id,name');

            Audit::record('procurement_request.approved', $request, $before, self::snapshot($request));
            self::tellAdmins('procurement_request.approved', 'Pengajuan pengadaan disetujui', "Pengajuan {$request->number} disetujui Owner.", $request);

            return $request;
        });
    }

    public static function reject(ProcurementRequest $request, string $reason): ProcurementRequest
    {
        return DB::transaction(function () use ($request, $reason) {
            $request = self::lockOpen($request);
            $reason = trim($reason);

            if ($reason === '') {
                throw ApiException::validation('Alasan penolakan wajib diisi.', ['reason' => ['Alasan penolakan wajib diisi.']]);
            }

            $request->forceFill(['status' => ProcurementStatus::Rejected, 'decided_at' => now(), 'decided_by' => auth()->id(), 'decision_note' => $reason])->save();

            Audit::record('procurement_request.rejected', $request, ['status' => 'submitted'], ['status' => 'rejected', 'decision_note' => $reason], $reason);
            self::tellAdmins('procurement_request.rejected', 'Pengajuan pengadaan ditolak', "Pengajuan {$request->number} ditolak Owner: {$reason}", $request);

            return $request->load('items.type:id,name');
        });
    }

    /**
     * Batalkan keputusan (AC-OW-09.4). Ditolak bila perangkat sudah diterima atau pengajuan Ditolak sudah disalin.
     */
    public static function revoke(ProcurementRequest $request, string $reason): ProcurementRequest
    {
        return DB::transaction(function () use ($request, $reason) {
            $request = ProcurementRequest::query()->lockForUpdate()->findOrFail($request->id);
            $reason = trim($reason);

            if (! in_array($request->status, [ProcurementStatus::Approved, ProcurementStatus::Rejected], true)) {
                throw ApiException::conflict('Hanya pengajuan yang sudah diputuskan yang keputusannya dapat dibatalkan.', code: 'REQUEST_NOT_DECIDED');
            }
            if ($reason === '') {
                throw ApiException::validation('Alasan pembatalan wajib diisi.', ['reason' => ['Alasan pembatalan wajib diisi.']]);
            }

            $request->load('items.type:id,name', 'items');
            $received = Device::query()->whereIn('procurement_request_item_id', $request->items->pluck('id'))->count();
            if ($received > 0) {
                throw ApiException::conflict('Keputusan tidak dapat dibatalkan karena sebagian perangkat sudah diterima.', code: 'ALREADY_RECEIVED');
            }
            if ($request->status === ProcurementStatus::Rejected && ProcurementRequest::query()->where('copied_from_id', $request->id)->exists()) {
                throw ApiException::conflict('Keputusan tidak dapat dibatalkan karena pengajuan ini sudah disalin menjadi pengajuan baru.', code: 'ALREADY_COPIED');
            }

            $before = self::snapshot($request);
            $request->items->each(fn (ProcurementRequestItem $i) => $i->forceFill(['approved_quantity' => null, 'specification' => null, 'estimated_budget' => null])->save());
            $request->forceFill(['status' => ProcurementStatus::Submitted, 'decided_at' => null, 'decided_by' => null, 'decision_note' => null, 'reminded_at' => null])->save();
            $request->load('items.type:id,name');

            Audit::record('procurement_request.revoked', $request, $before, self::snapshot($request), $reason);
            self::tellAdmins('procurement_request.revoked', 'Keputusan pengadaan dibatalkan', "Keputusan atas pengajuan {$request->number} dibatalkan Owner: {$reason}", $request);

            return $request;
        });
    }

    /**
     * Penerimaan per item dan keseluruhan (AC-OW-09.5). Hanya bermakna untuk pengajuan Disetujui.
     *
     * @return array{status: ProcurementReceipt, approved: int, received: int}
     */
    public static function receipt(ProcurementRequest $request): array
    {
        $request->loadMissing('items');
        $approved = (int) $request->items->sum('approved_quantity');
        $received = (int) Device::query()->whereIn('procurement_request_item_id', $request->items->pluck('id'))->count();

        $status = match (true) {
            $received === 0 => ProcurementReceipt::NotReceived,
            $received >= $approved => ProcurementReceipt::Complete,
            default => ProcurementReceipt::Partial,
        };

        return ['status' => $status, 'approved' => $approved, 'received' => $received];
    }

    /**
     * Item yang masih dapat menerima perangkat baru; dipakai pilihan "Pengajuan asal" di inventaris Admin.
     *
     * @return Collection<int, ProcurementRequestItem>
     */
    public static function receivableItems(): Collection
    {
        return ProcurementRequestItem::query()->with(['type:id,name', 'request:id,number'])->withCount('devices')
            ->whereHas('request', fn (Builder $q) => $q->where('status', ProcurementStatus::Approved->value))
            ->where('approved_quantity', '>', 0)
            ->orderByDesc('procurement_request_id')->orderBy('id')->get()
            ->filter(fn (ProcurementRequestItem $i) => $i->devices_count < $i->approved_quantity)->values();
    }

    /**
     * Pastikan perangkat baru boleh ditautkan ke item pengajuan: pengajuan Disetujui, jenis sama, belum melebihi
     * jumlah disetujui. Dipanggil dalam transaksi pendaftaran perangkat.
     */
    public static function assertReceivable(int $itemId, int $deviceTypeId): void
    {
        $item = ProcurementRequestItem::query()->lockForUpdate()->find($itemId);
        $field = ['procurement_request_item_id' => ['Pilih pengajuan asal yang valid.']];

        if ($item === null || $item->request->status !== ProcurementStatus::Approved) {
            throw ApiException::validation('Pengajuan asal tidak valid.', $field);
        }
        if ($item->device_type_id !== $deviceTypeId) {
            throw ApiException::validation('Jenis perangkat tidak sama dengan item pengajuan.', ['procurement_request_item_id' => ['Jenis perangkat tidak sama dengan item pengajuan.']]);
        }
        if ($item->devices()->count() >= (int) $item->approved_quantity) {
            throw ApiException::conflict('Jumlah perangkat yang diterima sudah mencapai jumlah yang disetujui.', code: 'APPROVED_QUANTITY_REACHED');
        }
    }

    /**
     * Pengingat bagi Owner atas pengajuan yang belum diputuskan melewati batas hari kerja (AC-OW-09.6); satu kali per pengajuan.
     */
    public static function sendReminders(): int
    {
        $days = (int) (app(PolicyParameters::class)->getOrNull('procurement_reminder_workdays') ?? 0);
        if ($days < 1) {
            return 0;
        }

        $sent = 0;
        ProcurementRequest::query()->where('status', ProcurementStatus::Submitted->value)->whereNull('reminded_at')->get()
            ->each(function (ProcurementRequest $r) use ($days, &$sent) {
                if (now()->lt($r->submitted_at->addWeekdays($days))) {
                    return;
                }
                $r->forceFill(['reminded_at' => now()])->save();
                Notifier::send(Recipients::owners(), new EdukomNotification(
                    'procurement_request.reminder', 'Pengajuan pengadaan belum diputuskan',
                    "Pengajuan {$r->number} sudah lebih dari {$days} hari kerja menunggu keputusan.", 'procurement_request', $r->id, '/owner/pengadaan/'.$r->id,
                ));
                $sent++;
            });

        return $sent;
    }

    private static function lockOpen(ProcurementRequest $request): ProcurementRequest
    {
        $request = ProcurementRequest::query()->lockForUpdate()->findOrFail($request->id);

        if (! $request->isOpen()) {
            throw ApiException::conflict('Pengajuan sudah diputuskan atau dibatalkan sehingga tidak dapat diubah.', code: 'REQUEST_NOT_OPEN');
        }

        return $request;
    }

    private static function tellAdmins(string $event, string $title, string $message, ProcurementRequest $request): void
    {
        Notifier::send(Recipients::admins(), new EdukomNotification($event, $title, $message, 'procurement_request', $request->id, '/admin/pengadaan'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(ProcurementRequest $request): array
    {
        return [
            'status' => $request->status->value,
            'decision_note' => $request->decision_note,
            'items' => $request->items->map(fn ($i) => [
                'device_type' => $i->type?->name, 'quantity' => $i->quantity, 'approved_quantity' => $i->approved_quantity,
                'specification' => $i->specification, 'estimated_budget' => $i->estimated_budget,
            ])->all(),
        ];
    }
}
