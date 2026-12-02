<?php

namespace App\Domain\Tutor;

use App\Domain\Audit\Audit;
use App\Enums\DistanceSource;
use App\Exceptions\ApiException;
use App\Models\School;
use App\Models\Tutor;
use App\Models\TutorSchoolDistance;
use Illuminate\Support\Facades\DB;

/**
 * Jarak domisili tentor ke sekolah (KU-01).
 *
 * Jarak tempuh jalan butuh layanan peta luar, jadi jarak diisi Admin (KU-01.3 membolehkannya).
 * Perkiraan garis lurus disediakan sebagai bantuan pengisian dan **ditandai sebagai perkiraan**,
 * bukan sebagai jarak tempuh jalan.
 */
class TutorDistances
{
    /** Radius bumi rata-rata dalam km. */
    private const EARTH_RADIUS_KM = 6371.0088;

    /**
     * Simpan atau perbarui jarak satu pasangan tentor-sekolah.
     */
    public static function set(Tutor $tutor, School $school, float $km, DistanceSource $source, ?string $note = null): TutorSchoolDistance
    {
        return DB::transaction(function () use ($tutor, $school, $km, $source, $note) {
            if ($km <= 0 || $km > 9999.9) {
                throw ApiException::validation('Jarak harus lebih dari 0 dan tidak lebih dari 9999,9 km.', [
                    'km' => ['Jarak harus lebih dari 0 km.'],
                ]);
            }

            $rounded = round($km, 1);
            $existing = TutorSchoolDistance::query()
                ->where('tutor_id', $tutor->id)
                ->where('school_id', $school->id)
                ->lockForUpdate()
                ->first();

            $before = $existing === null ? null : ['km' => (string) $existing->km, 'source' => $existing->source->value];

            $distance = TutorSchoolDistance::query()->updateOrCreate(
                ['tutor_id' => $tutor->id, 'school_id' => $school->id],
                [
                    'km' => $rounded,
                    'source' => $source,
                    'note' => $note,
                    'determined_on' => today()->toDateString(),
                    'created_by' => auth()->id(),
                ],
            );

            Audit::record(
                'tutor.distance_set',
                $tutor,
                $before,
                ['school' => $school->name, 'km' => (string) $distance->km, 'source' => $source->value],
                $note,
            );

            return $distance;
        });
    }

    /**
     * Perkiraan jarak garis lurus (haversine) dalam km, 1 desimal. Null bila salah satu
     * koordinat belum ada — pemanggil menampilkan "Jarak Belum Tersedia" (KU-01.3).
     */
    public static function straightLineKm(Tutor $tutor, School $school): ?float
    {
        if ($tutor->latitude === null || $tutor->longitude === null || $school->latitude === null || $school->longitude === null) {
            return null;
        }

        $lat1 = deg2rad((float) $tutor->latitude);
        $lon1 = deg2rad((float) $tutor->longitude);
        $lat2 = deg2rad((float) $school->latitude);
        $lon2 = deg2rad((float) $school->longitude);

        $dLat = $lat2 - $lat1;
        $dLon = $lon2 - $lon1;

        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;

        return round(self::EARTH_RADIUS_KM * 2 * asin(min(1.0, sqrt($a))), 1);
    }

    /**
     * Jarak ke seluruh sekolah aktif, digabung dengan perkiraan garis lurus untuk yang belum diisi.
     *
     * @return list<array{school: School, distance: TutorSchoolDistance|null, estimate_km: float|null}>
     */
    public static function overviewFor(Tutor $tutor): array
    {
        $tutor->loadMissing('distances');

        $schools = School::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'regency', 'latitude', 'longitude']);

        return $schools->map(fn (School $school) => [
            'school' => $school,
            'distance' => $tutor->distanceTo($school),
            'estimate_km' => self::straightLineKm($tutor, $school),
        ])->all();
    }
}
