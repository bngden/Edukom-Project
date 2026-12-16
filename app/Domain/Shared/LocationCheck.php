<?php

namespace App\Domain\Shared;

use App\Domain\Policy\PolicyParameters;
use App\Models\School;

/**
 * Pemeriksaan lokasi bukti lapangan terhadap titik dan batas area sekolah (Haversine). Dipakai serah terima Kurir
 * (KR-02, KR-03) dan dapat dipakai ulang presensi. Ketelitian lebih buruk dari `max_location_accuracy_meters` ditolak.
 */
class LocationCheck
{
    /**
     * @return array{ok: bool, code: ?string, message: ?string, distance_m: ?int, accuracy_m: int}
     */
    public static function evaluate(School $school, float $lat, float $lng, float $accuracy): array
    {
        $accuracy = (int) round(max(0, $accuracy));
        $max = (int) (app(PolicyParameters::class)->getOrNull('max_location_accuracy_meters') ?? 50);
        $distance = self::distance($school, $lat, $lng);
        $fail = fn (string $code, string $msg) => ['ok' => false, 'code' => $code, 'message' => $msg, 'distance_m' => $distance, 'accuracy_m' => $accuracy];

        if ($accuracy > $max) {
            return $fail('LOCATION_ACCURACY', "Ketelitian lokasi {$accuracy} m melebihi batas {$max} m. Pindah ke tempat terbuka lalu ambil foto lagi.");
        }
        if ($distance === null) {
            return $fail('SCHOOL_LOCATION_MISSING', 'Titik lokasi sekolah belum diatur. Hubungi Admin.');
        }
        $radius = (int) $school->geofence_radius_m;
        if ($distance > $radius) {
            return $fail('OUTSIDE_GEOFENCE', "Foto diambil {$distance} m dari sekolah; batas area {$radius} m. Foto tidak diterima sebagai bukti.");
        }

        return ['ok' => true, 'code' => null, 'message' => null, 'distance_m' => $distance, 'accuracy_m' => $accuracy];
    }

    /** Jarak garis lurus ke titik sekolah dalam meter; null bila sekolah belum punya titik. */
    public static function distance(School $school, float $lat, float $lng): ?int
    {
        if ($school->latitude === null || $school->longitude === null) {
            return null;
        }
        $p1 = deg2rad($lat);
        $p2 = deg2rad((float) $school->latitude);
        $a = sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin(deg2rad((float) $school->longitude - $lng) / 2) ** 2;

        return (int) round(2 * 6371000 * asin(min(1, sqrt($a))));
    }
}
