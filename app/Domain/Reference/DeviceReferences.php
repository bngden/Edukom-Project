<?php

namespace App\Domain\Reference;

use App\Domain\Audit\Audit;
use App\Enums\DeviceReferenceKind;
use App\Exceptions\ApiException;
use App\Models\DeviceReferenceItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Daftar rujukan perangkat (AD-34): jenis perangkat dan kategori kendala. Tambah, ubah nama, nonaktifkan; butir yang
 * sudah dipakai tidak dapat dihapus. Semua perubahan tercatat di riwayat perubahan (OW-14). Modul pemakai (AD-29,
 * AD-30, AD-33) mengambil pilihan baru lewat `options()` dan mendaftarkan tabelnya di config `edukom.reference_usage`.
 */
class DeviceReferences
{
    private const AUDITED = ['kind', 'name', 'code_prefix', 'is_damage', 'sort_order', 'is_active'];

    /**
     * @return Collection<int, DeviceReferenceItem> dengan atribut usage_count
     */
    public static function listing(DeviceReferenceKind $kind, string $status = 'all', ?string $search = null): Collection
    {
        $items = DeviceReferenceItem::query()
            ->where('kind', $kind)
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->when(filled($search), fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('sort_order')->orderBy('id')
            ->get();

        $usage = ReferenceUsage::countsFor(DeviceReferenceItem::class, $items->modelKeys());

        return $items->each(fn (DeviceReferenceItem $i) => $i->usage_count = $usage[$i->id]);
    }

    /**
     * Pilihan untuk isian baru: hanya butir aktif (AC-AD-34.2). Data lama tetap menampilkan butirnya lewat relasi.
     *
     * @return Collection<int, DeviceReferenceItem>
     */
    public static function options(DeviceReferenceKind $kind): Collection
    {
        return DeviceReferenceItem::query()->where('kind', $kind)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'kind', 'name']);
    }

    public static function create(DeviceReferenceKind $kind, string $name, ?string $codePrefix = null): DeviceReferenceItem
    {
        return DB::transaction(function () use ($kind, $name, $codePrefix) {
            $item = DeviceReferenceItem::query()->forceCreate([
                'kind' => $kind, 'name' => trim($name), 'code_prefix' => $codePrefix, 'is_active' => true,
                'sort_order' => (int) DeviceReferenceItem::query()->where('kind', $kind)->max('sort_order') + 1,
            ]);

            Audit::record('device_reference.created', $item, null, self::snapshot($item));

            return $item;
        });
    }

    public static function rename(DeviceReferenceItem $item, string $name, ?bool $isDamage = null, ?string $codePrefix = ''): DeviceReferenceItem
    {
        return DB::transaction(function () use ($item, $name, $isDamage, $codePrefix) {
            $item = $item->newQuery()->lockForUpdate()->findOrFail($item->id);
            $before = $item->only(['name', 'is_damage', 'code_prefix']);

            $update = ['name' => trim($name)];
            if ($isDamage !== null && $item->kind === DeviceReferenceKind::IssueCategory) {
                $update['is_damage'] = $isDamage;
            }
            // Hanya update code_prefix jika diberikan secara eksplisit (tidak kosong string)
            if ($codePrefix !== '') {
                $update['code_prefix'] = $codePrefix;
            }

            $item->forceFill($update)->save();

            Audit::record('device_reference.renamed', $item, $before, $item->only(['name', 'is_damage', 'code_prefix']));

            return $item;
        });
    }

    public static function deactivate(DeviceReferenceItem $item): void
    {
        self::setActive($item, false);
    }

    public static function activate(DeviceReferenceItem $item): void
    {
        self::setActive($item, true);
    }

    public static function delete(DeviceReferenceItem $item): void
    {
        DB::transaction(function () use ($item) {
            $item = $item->newQuery()->lockForUpdate()->findOrFail($item->id);

            if ($item->isUsed()) {
                throw ApiException::conflict('Butir sudah pernah dipakai, hanya dapat dinonaktifkan.', [], 'REFERENCE_IN_USE');
            }

            Audit::record('device_reference.deleted', $item, self::snapshot($item), null);
            $item->delete();
        });
    }

    /**
     * Geser satu posisi ke atas (-1) atau ke bawah (+1) dalam jenis yang sama.
     */
    public static function move(DeviceReferenceItem $item, int $direction): void
    {
        DB::transaction(function () use ($item, $direction) {
            $order = DeviceReferenceItem::query()->where('kind', $item->kind)->lockForUpdate()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
            $from = array_search($item->id, $order, true);
            $to = $from === false ? null : $from + $direction;

            if ($to === null || ! isset($order[$to])) {
                return;
            }

            $ids = $order;
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $i => $id) {
                DeviceReferenceItem::query()->whereKey($id)->update(['sort_order' => $i + 1, 'updated_at' => now()]);
            }

            Audit::record('device_reference.reordered', ['type' => $item->getMorphClass(), 'label' => $item->kind->label()], ['ids' => $order], ['ids' => $ids]);
        });
    }

    private static function setActive(DeviceReferenceItem $item, bool $active): void
    {
        DB::transaction(function () use ($item, $active) {
            $item = $item->newQuery()->lockForUpdate()->findOrFail($item->id);

            if ($item->is_active === $active) {
                throw ApiException::conflict($active ? 'Butir sudah aktif.' : 'Butir sudah nonaktif.');
            }

            $item->forceFill(['is_active' => $active, 'deactivated_at' => $active ? null : now()])->save();

            Audit::record('device_reference.'.($active ? 'activated' : 'deactivated'), $item, ['is_active' => ! $active], ['is_active' => $active]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(DeviceReferenceItem $item): array
    {
        return array_merge($item->only(self::AUDITED), ['kind' => $item->kind->value]);
    }
}
