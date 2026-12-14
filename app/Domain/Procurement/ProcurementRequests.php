<?php

namespace App\Domain\Procurement;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Policy\PolicyParameters;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Enums\ProcurementStatus;
use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\DeviceReferenceItem;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Notifications\EdukomNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pengajuan pengadaan aset oleh Admin (AD-29). Pengajuan terkirim berstatus Diajukan, bernomor, dan diteruskan ke
 * Owner. Diubah atau dibatalkan hanya selama belum diputuskan; yang ditolak tidak diubah tetapi dapat disalin.
 * Keputusan Owner ada di ProcurementDecisions (OW-09).
 */
class ProcurementRequests
{
    public const DIR = 'procurement';

    private const AUDITED_ITEM = ['device_type_id', 'quantity', 'reason'];

    /**
     * @param  array{status?: ?string, device_type_id?: ?int, from?: ?string, to?: ?string}  $filters
     * @return Builder<ProcurementRequest>
     */
    public static function query(array $filters = []): Builder
    {
        return ProcurementRequest::query()
            ->with(['items.type:id,name'])
            ->withCount('attachments')
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(filled($filters['device_type_id'] ?? null), fn (Builder $q) => $q->whereHas('items', fn (Builder $i) => $i->where('device_type_id', $filters['device_type_id'])))
            ->when(filled($filters['from'] ?? null), fn (Builder $q) => $q->whereDate('submitted_at', '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null), fn (Builder $q) => $q->whereDate('submitted_at', '<=', $filters['to']))
            ->orderByDesc('submitted_at')->orderByDesc('id');
    }

    /**
     * Peringatan yang tidak menghalangi pengajuan (AC-AD-29.2, AC-AD-29.3).
     *
     * @param  list<int>  $typeIds
     * @return list<array{type: string, device_type_id: int, device_type: string, message: string, available?: int, minimum?: int, request_numbers?: list<string>}>
     */
    public static function warnings(array $typeIds, ?int $exceptRequestId = null): array
    {
        $typeIds = array_values(array_unique(array_map('intval', $typeIds)));
        $names = DeviceReferenceItem::query()->whereIn('id', $typeIds)->pluck('name', 'id');
        $minimum = app(PolicyParameters::class)->getOrNull('min_device_stock');
        $available = Device::query()->whereIn('device_type_id', $typeIds)->where('status', DeviceStatus::Available)
            ->selectRaw('device_type_id, count(*) as total')->groupBy('device_type_id')->pluck('total', 'device_type_id');
        $warnings = [];

        foreach ($typeIds as $id) {
            $name = $names[$id] ?? null;
            if ($name === null) {
                continue;
            }

            $have = (int) ($available[$id] ?? 0);
            if (is_numeric($minimum) && $have < (int) $minimum) {
                $warnings[] = ['type' => 'low_stock', 'device_type_id' => $id, 'device_type' => $name, 'available' => $have, 'minimum' => (int) $minimum,
                    'message' => "Stok {$name} yang tersedia {$have}, di bawah batas minimum {$minimum}."];
            }

            $numbers = ProcurementRequest::query()->where('status', ProcurementStatus::Submitted)
                ->when($exceptRequestId, fn (Builder $q) => $q->where('id', '!=', $exceptRequestId))
                ->whereHas('items', fn (Builder $i) => $i->where('device_type_id', $id))->orderBy('id')->pluck('number')->all();
            if ($numbers !== []) {
                $warnings[] = ['type' => 'pending_similar', 'device_type_id' => $id, 'device_type' => $name, 'request_numbers' => $numbers,
                    'message' => "Sudah ada pengajuan {$name} yang menunggu keputusan: ".implode(', ', $numbers).'.'];
            }
        }

        return $warnings;
    }

    /**
     * @param  array{note?: ?string, items: list<array{device_type_id: int, quantity: int, reason: string}>}  $data
     * @param  list<UploadedFile>  $files
     */
    public static function create(array $data, array $files = [], ?int $copiedFromId = null): ProcurementRequest
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($data, $files, $copiedFromId, &$stored) {
                self::assertItems($data['items']);

                $request = new ProcurementRequest;
                $request->forceFill([
                    'number' => 'TMP-'.bin2hex(random_bytes(6)), 'status' => ProcurementStatus::Submitted, 'note' => $data['note'] ?? null,
                    'copied_from_id' => $copiedFromId, 'submitted_by' => auth()->id(), 'submitted_at' => now(),
                ])->save();
                $request->forceFill(['number' => sprintf('PGD-%06d', $request->id)])->save();

                self::writeItems($request, $data['items']);
                self::attach($request, $files, $stored);

                $request->load('items.type:id,name', 'attachments');
                Audit::record('procurement_request.submitted', $request, null, self::snapshot($request));

                Notifier::send(Recipients::owners(), new EdukomNotification(
                    'procurement_request.submitted', 'Pengajuan pengadaan baru',
                    "Pengajuan {$request->number} menunggu keputusan Owner.", 'procurement_request', $request->id, '/owner/pengadaan/'.$request->id,
                ));

                return $request;
            });
        } catch (\Throwable $e) {
            Storage::delete($stored);

            throw $e;
        }
    }

    /**
     * Ubah pengajuan selama belum diputuskan. `items` mengganti seluruh daftar kebutuhan; lampiran baru ditambahkan.
     *
     * @param  array{note?: ?string, items?: list<array{device_type_id: int, quantity: int, reason: string}>}  $data
     * @param  list<UploadedFile>  $files
     */
    public static function update(ProcurementRequest $request, array $data, array $files = []): ProcurementRequest
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($request, $data, $files, &$stored) {
                $request = ProcurementRequest::query()->lockForUpdate()->findOrFail($request->id);
                self::assertOpen($request);
                $request->load('items.type:id,name', 'attachments');
                $before = self::snapshot($request);

                if (array_key_exists('items', $data)) {
                    self::assertItems($data['items']);
                    $request->items()->delete();
                    self::writeItems($request, $data['items']);
                }
                if (array_key_exists('note', $data)) {
                    $request->forceFill(['note' => $data['note']])->save();
                }
                self::attach($request, $files, $stored);

                $request->unsetRelation('items')->unsetRelation('attachments')->load('items.type:id,name', 'attachments');
                $after = self::snapshot($request);

                if ($before !== $after) {
                    Audit::record('procurement_request.updated', $request, $before, $after);
                }

                return $request;
            });
        } catch (\Throwable $e) {
            Storage::delete($stored);

            throw $e;
        }
    }

    public static function cancel(ProcurementRequest $request, ?string $reason = null): ProcurementRequest
    {
        return DB::transaction(function () use ($request, $reason) {
            $request = ProcurementRequest::query()->lockForUpdate()->findOrFail($request->id);
            self::assertOpen($request);
            $request->forceFill(['status' => ProcurementStatus::Cancelled, 'cancelled_at' => now()])->save();

            Audit::record('procurement_request.cancelled', $request, ['status' => 'submitted'], ['status' => 'cancelled'], $reason);

            Notifier::send(Recipients::owners(), new EdukomNotification(
                'procurement_request.cancelled', 'Pengajuan pengadaan dibatalkan',
                "Pengajuan {$request->number} dibatalkan Admin.", 'procurement_request', $request->id, '/owner/pengadaan/'.$request->id,
            ));

            return $request->load('items.type:id,name', 'attachments');
        });
    }

    /**
     * Salin pengajuan yang ditolak menjadi pengajuan baru; pengajuan asal tidak berubah (AC-AD-29.4).
     */
    public static function copyRejected(ProcurementRequest $source): ProcurementRequest
    {
        if ($source->status !== ProcurementStatus::Rejected) {
            throw ApiException::conflict('Hanya pengajuan yang ditolak yang dapat disalin.', code: 'NOT_REJECTED');
        }

        $source->load('items');

        return self::create([
            'note' => $source->note,
            'items' => $source->items->map(fn (ProcurementRequestItem $i) => ['device_type_id' => $i->device_type_id, 'quantity' => $i->quantity, 'reason' => $i->reason])->all(),
        ], [], $source->id);
    }

    public static function assertOpen(ProcurementRequest $request): void
    {
        if (! $request->isOpen()) {
            throw ApiException::conflict('Pengajuan sudah diputuskan atau dibatalkan sehingga tidak dapat diubah.', code: 'REQUEST_NOT_OPEN');
        }
    }

    /**
     * @param  list<array{device_type_id: int, quantity: int, reason: string}>  $items
     */
    private static function assertItems(array $items): void
    {
        if ($items === []) {
            throw ApiException::validation('Pengajuan belum berisi kebutuhan.', ['items' => ['Tambahkan minimal satu kebutuhan.']]);
        }

        $ids = array_map(fn ($i) => (int) $i['device_type_id'], $items);
        $active = DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::DeviceType)->where('is_active', true)->whereIn('id', $ids)->count();

        if ($active !== count(array_unique($ids))) {
            throw ApiException::validation('Jenis perangkat tidak valid.', ['items' => ['Pilih jenis perangkat yang aktif.']]);
        }
    }

    /**
     * @param  list<array{device_type_id: int, quantity: int, reason: string}>  $items
     */
    private static function writeItems(ProcurementRequest $request, array $items): void
    {
        foreach ($items as $item) {
            $request->items()->create(['device_type_id' => (int) $item['device_type_id'], 'quantity' => (int) $item['quantity'], 'reason' => trim($item['reason'])]);
        }
    }

    /**
     * @param  list<UploadedFile>  $files
     * @param  list<string>  $stored
     */
    private static function attach(ProcurementRequest $request, array $files, array &$stored): void
    {
        foreach ($files as $file) {
            $path = $file->store(self::DIR);

            if ($path === false) {
                throw ApiException::conflict('Lampiran gagal disimpan.');
            }

            $stored[] = $path;
            $request->attachments()->create(['file_path' => $path, 'original_name' => $file->getClientOriginalName()]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(ProcurementRequest $request): array
    {
        return [
            'number' => $request->number,
            'note' => $request->note,
            'items' => $request->items->map(fn ($i) => ['device_type_id' => $i->device_type_id, 'device_type' => $i->type?->name, 'quantity' => $i->quantity, 'reason' => $i->reason])->all(),
            'attachments' => $request->attachments->pluck('original_name')->all(),
        ];
    }
}
