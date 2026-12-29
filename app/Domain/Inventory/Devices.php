<?php

namespace App\Domain\Inventory;

use App\Domain\Audit\Audit;
use App\Domain\Procurement\ProcurementDecisions;
use App\Enums\DeviceCondition;
use App\Enums\DeviceReferenceKind;
use App\Enums\DeviceStatus;
use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\DeviceReferenceItem;
use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Inventaris perangkat (AD-30): daftar, pendaftaran, perubahan, status, dan penonaktifan. Perangkat tidak dihapus
 * (AC-AD-30.5); kode aset dibuat sekali dan tidak berubah, sehingga cetak ulang label tidak mengubah identitas.
 * Perubahan tercatat lewat Audit (`device.*`).
 */
class Devices
{
    private const AUDITED = ['asset_code', 'device_type_id', 'brand', 'model_name', 'serial_number', 'acquired_on', 'condition', 'status', 'school_id', 'notes'];

    /**
     * @param  array{search?: ?string, device_type_id?: ?int, status?: ?string, location?: ?string}  $filters  location: `office` atau id sekolah
     * @return Builder<Device>
     */
    public static function query(array $filters = []): Builder
    {
        $search = $filters['search'] ?? null;
        $location = $filters['location'] ?? null;

        return Device::query()
            ->with(['type:id,name', 'school:id,name'])
            ->when(filled($search), function (Builder $q) use ($search) {
                $like = '%'.addcslashes((string) $search, '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('serial_number', 'like', $like)->orWhere('asset_code', 'like', $like)
                    ->orWhere('brand', 'like', $like)->orWhere('model_name', 'like', $like));
            })
            ->when(filled($filters['device_type_id'] ?? null), fn (Builder $q) => $q->where('device_type_id', $filters['device_type_id']))
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($location === 'office', fn (Builder $q) => $q->whereNull('school_id'))
            ->when(filled($location) && $location !== 'office', fn (Builder $q) => $q->where('school_id', (int) $location))
            ->orderBy('asset_code');
    }

    /**
     * @param  array{device_type_id: int, brand: string, model_name: string, serial_number: string, acquired_on?: ?string, condition?: ?string, school_id?: ?int, notes?: ?string, procurement_request_item_id?: ?int}  $data
     */
    public static function create(array $data): Device
    {
        return DB::transaction(function () use ($data) {
            self::assertType((int) $data['device_type_id']);
            self::assertSchool($data['school_id'] ?? null);
            self::assertSerialFree($data['serial_number']);

            // Pengajuan asal (OW-09.5): opsional; perangkat dihitung sebagai penerimaan atas item pengajuan.
            $itemId = filled($data['procurement_request_item_id'] ?? null) ? (int) $data['procurement_request_item_id'] : null;
            if ($itemId !== null) {
                ProcurementDecisions::assertReceivable($itemId, (int) $data['device_type_id']);
            }

            $device = new Device;
            $device->fill(self::clean($data));
            $device->forceFill(['asset_code' => 'TMP-'.Str::random(12), 'status' => DeviceStatus::Available, 'condition' => $data['condition'] ?? DeviceCondition::Good->value, 'procurement_request_item_id' => $itemId])->save();

            // Ambil type untuk mendapatkan code_prefix
            $type = DeviceReferenceItem::query()->findOrFail((int) $data['device_type_id']);
            $prefix = $type->code_prefix ?? 'EDK';
            $device->forceFill(['asset_code' => sprintf('%s-%06d', $prefix, $device->id)])->save();

            Audit::record('device.created', $device, null, self::snapshot($device));

            return $device;
        });
    }

    /**
     * Ubah data perangkat. Kode aset tidak dapat diubah.
     *
     * @param  array<string, mixed>  $data
     */
    public static function update(Device $device, array $data): Device
    {
        return DB::transaction(function () use ($device, $data) {
            $device = Device::query()->lockForUpdate()->findOrFail($device->id);
            self::assertEditable($device);

            if (isset($data['device_type_id']) && (int) $data['device_type_id'] !== $device->device_type_id) {
                self::assertType((int) $data['device_type_id']);
            }

            if (array_key_exists('school_id', $data) && $data['school_id'] !== $device->school_id) {
                self::assertSchool($data['school_id']);
            }

            if (isset($data['serial_number']) && mb_strtolower(trim($data['serial_number'])) !== mb_strtolower($device->serial_number)) {
                self::assertSerialFree($data['serial_number'], $device->id);
            }

            $before = self::snapshot($device);
            $device->fill(self::clean($data))->save();
            $after = self::snapshot($device);

            if ($before !== $after) {
                Audit::record('device.updated', $device, array_diff_assoc($before, $after), array_diff_assoc($after, $before));
            }

            return $device;
        });
    }

    /**
     * Ubah status operasional (bukan Nonaktif).
     */
    public static function changeStatus(Device $device, DeviceStatus $status, ?string $note = null): Device
    {
        return DB::transaction(function () use ($device, $status, $note) {
            $device = Device::query()->lockForUpdate()->findOrFail($device->id);
            self::assertEditable($device);

            if ($status === DeviceStatus::Inactive) {
                throw ApiException::validation('Status tidak valid.', ['status' => ['Gunakan aksi nonaktifkan untuk menonaktifkan perangkat.']]);
            }

            if ($device->status === $status) {
                throw ApiException::conflict('Perangkat sudah berstatus '.$status->label().'.', [], 'DEVICE_STATUS_UNCHANGED');
            }

            $from = $device->status;
            $device->forceFill(['status' => $status])->save();

            Audit::record('device.status_changed', $device, ['status' => $from->value], array_filter(['status' => $status->value, 'note' => $note]));

            return $device;
        });
    }

    public static function deactivate(Device $device): Device
    {
        return DB::transaction(function () use ($device) {
            $device = Device::query()->lockForUpdate()->findOrFail($device->id);

            if ($device->status === DeviceStatus::Inactive) {
                throw ApiException::conflict('Perangkat sudah nonaktif.', [], 'DEVICE_INACTIVE');
            }

            if ($device->status === DeviceStatus::Distributed) {
                throw ApiException::conflict('Perangkat masih terdistribusi. Tarik atau serah-terimakan dulu sebelum menonaktifkan.', [], 'DEVICE_DISTRIBUTED');
            }

            $from = $device->status;
            $device->forceFill(['status' => DeviceStatus::Inactive, 'deactivated_at' => now()])->save();

            Audit::record('device.deactivated', $device, ['status' => $from->value], ['status' => DeviceStatus::Inactive->value]);

            return $device;
        });
    }

    /**
     * Aktifkan kembali: perangkat kembali Tersedia.
     */
    public static function activate(Device $device): Device
    {
        return DB::transaction(function () use ($device) {
            $device = Device::query()->lockForUpdate()->findOrFail($device->id);

            if ($device->status !== DeviceStatus::Inactive) {
                throw ApiException::conflict('Perangkat belum dinonaktifkan.', [], 'DEVICE_ACTIVE');
            }

            $device->forceFill(['status' => DeviceStatus::Available, 'deactivated_at' => null])->save();

            Audit::record('device.activated', $device, ['status' => DeviceStatus::Inactive->value], ['status' => DeviceStatus::Available->value]);

            return $device;
        });
    }

    private static function assertEditable(Device $device): void
    {
        if ($device->status === DeviceStatus::Inactive) {
            throw ApiException::conflict('Perangkat nonaktif. Aktifkan dulu untuk mengubahnya.', [], 'DEVICE_INACTIVE');
        }
    }

    private static function assertType(int $id): void
    {
        $ok = DeviceReferenceItem::query()->whereKey($id)->where('kind', DeviceReferenceKind::DeviceType)->where('is_active', true)->exists();

        if (! $ok) {
            throw ApiException::validation('Jenis perangkat tidak valid.', ['device_type_id' => ['Pilih jenis perangkat yang aktif.']]);
        }
    }

    private static function assertSchool(?int $id): void
    {
        if ($id !== null && ! School::query()->whereKey($id)->where('is_active', true)->exists()) {
            throw ApiException::validation('Lokasi tidak valid.', ['school_id' => ['Pilih Kantor Edukom atau sekolah mitra yang aktif.']]);
        }
    }

    private static function assertSerialFree(string $serial, ?int $ignoreId = null): void
    {
        $taken = Device::query()->where('serial_number', trim($serial))->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();

        if ($taken) {
            throw ApiException::validation('Nomor seri sudah terdaftar.', ['serial_number' => ['Nomor seri sudah dipakai perangkat lain.']]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function clean(array $data): array
    {
        $out = array_intersect_key($data, array_flip(['device_type_id', 'brand', 'model_name', 'serial_number', 'acquired_on', 'condition', 'school_id', 'notes']));

        foreach (['brand', 'model_name', 'serial_number'] as $k) {
            if (isset($out[$k])) {
                $out[$k] = trim($out[$k]);
            }
        }

        if (array_key_exists('notes', $out)) {
            $out['notes'] = blank($out['notes']) ? null : trim($out['notes']);
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(Device $device): array
    {
        return collect($device->only(self::AUDITED))->map(fn ($v) => $v instanceof \BackedEnum ? $v->value : ($v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v))->all();
    }
}
