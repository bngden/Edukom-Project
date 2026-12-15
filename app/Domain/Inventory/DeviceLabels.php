<?php

namespace App\Domain\Inventory;

use App\Domain\Audit\Audit;
use App\Models\Device;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;

/**
 * Label QR perangkat (AC-AD-30.7). QR memuat tautan `/p/{kode aset}` (kode tetap seumur perangkat), jadi cetak ulang tidak mengubah identitas.
 * Dibuat sebagai SVG di server, tanpa layanan luar.
 */
class DeviceLabels
{
    /** Batas label per cetak agar halaman tetap ringan. */
    public const MAX = 200;

    /** Isi QR: tautan profil perangkat. Kode aset tetap menjadi identitas; tautan hanya membuka halaman setelah masuk. */
    public static function payload(string $assetCode): string
    {
        return url('/p/'.rawurlencode($assetCode));
    }

    public static function svg(string $assetCode): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd));

        return $writer->writeString(self::payload($assetCode));
    }

    /**
     * Susun label untuk dicetak dan catat cetaknya (cetak ulang tercatat terpisah dari data perangkat).
     *
     * @param  list<int>  $ids
     * @return Collection<int, array{device: Device, svg: string}>
     */
    public static function forPrint(array $ids): Collection
    {
        $devices = Device::query()->with(['type:id,name'])->whereIn('id', $ids)->orderBy('asset_code')->get();

        if ($devices->isNotEmpty()) {
            Audit::record('device.label_printed', ['type' => 'device', 'label' => $devices->count().' label'], null, ['codes' => $devices->pluck('asset_code')->all()]);
        }

        return $devices->map(fn (Device $d) => ['device' => $d, 'svg' => self::svg($d->asset_code)]);
    }
}
