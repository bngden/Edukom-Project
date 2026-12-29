<?php

namespace App\Domain\Geo;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Klien Geoapify di sisi server: key tidak pernah dikirim ke browser untuk geocoding/routing.
 * Semua keluaran memakai lat/lng (bukan [lon, lat] milik GeoJSON) supaya konsisten dengan kolom DB dan Leaflet.
 * Hasil di-cache untuk menghemat kredit (Free: 3.000 kredit/hari; 1 permintaan = 1 kredit).
 */
class Geoapify
{
    private const BASE = 'https://api.geoapify.com/v1';

    public function configured(): bool
    {
        return filled(config('services.geoapify.key'));
    }

    /** @return list<array{label:string,lat:float,lng:float,type:?string}> */
    public function autocomplete(string $text, int $limit = 5): array
    {
        $text = trim($text);
        $key = 'geo:ac:'.sha1(mb_strtolower($text).'|'.$limit);

        return Cache::remember($key, now()->addDay(), function () use ($text, $limit) {
            $data = $this->get('/geocode/autocomplete', [
                'text' => $text, 'filter' => 'countrycode:id', 'lang' => 'id', 'limit' => $limit, 'format' => 'geojson',
            ]);

            return collect($data['features'] ?? [])->map(fn (array $f) => [
                'label' => (string) ($f['properties']['formatted'] ?? ''),
                'lat' => (float) $f['geometry']['coordinates'][1],
                'lng' => (float) $f['geometry']['coordinates'][0],
                'type' => $f['properties']['result_type'] ?? null,
            ])->values()->all();
        });
    }

    /** @return array{label:string,lat:float,lng:float}|null */
    public function reverse(float $lat, float $lng): ?array
    {
        // Pembulatan 5 desimal (~1 m) agar titik yang nyaris sama memakai cache yang sama.
        $key = 'geo:rev:'.round($lat, 5).','.round($lng, 5);

        return Cache::remember($key, now()->addDays(30), function () use ($lat, $lng) {
            $data = $this->get('/geocode/reverse', ['lat' => $lat, 'lon' => $lng, 'lang' => 'id', 'format' => 'geojson']);
            $f = $data['features'][0] ?? null;

            return $f === null ? null : [
                'label' => (string) ($f['properties']['formatted'] ?? ''),
                'lat' => (float) $f['geometry']['coordinates'][1],
                'lng' => (float) $f['geometry']['coordinates'][0],
            ];
        });
    }

    /**
     * Rute jalan antara dua titik.
     *
     * @return array{distance_m:int,duration_s:int,line:list<list<array{0:float,1:float}>>}|null  line: segmen berisi [lat, lng]
     */
    public function route(float $fromLat, float $fromLng, float $toLat, float $toLng, string $mode = 'drive'): ?array
    {
        $key = sprintf('geo:route:%s:%.5f,%.5f:%.5f,%.5f', $mode, $fromLat, $fromLng, $toLat, $toLng);

        return Cache::remember($key, now()->addDays(7), function () use ($fromLat, $fromLng, $toLat, $toLng, $mode) {
            $data = $this->get('/routing', ['waypoints' => "{$fromLat},{$fromLng}|{$toLat},{$toLng}", 'mode' => $mode]);
            $f = $data['features'][0] ?? null;

            if ($f === null) {
                return null;
            }

            $segments = $f['geometry']['type'] === 'LineString' ? [$f['geometry']['coordinates']] : $f['geometry']['coordinates'];

            return [
                'distance_m' => (int) round($f['properties']['distance']),
                'duration_s' => (int) round($f['properties']['time']),
                'line' => array_map(fn (array $seg) => array_map(fn (array $p) => [(float) $p[1], (float) $p[0]], $seg), $segments),
            ];
        });
    }

    /** @return array<string,mixed> */
    private function get(string $path, array $query): array
    {
        if (! $this->configured()) {
            throw new GeoUnavailable('Layanan peta belum dikonfigurasi.');
        }

        try {
            $response = Http::timeout(8)->retry(1, 200, throw: false)->acceptJson()
                ->get(self::BASE.$path, $query + ['apiKey' => config('services.geoapify.key')]);
        } catch (ConnectionException) {
            throw new GeoUnavailable('Layanan peta tidak dapat dihubungi.');
        }

        if ($response->failed()) {
            throw new GeoUnavailable($response->status() === 429 ? 'Kuota layanan peta habis untuk hari ini.' : 'Layanan peta sedang bermasalah.');
        }

        return $response->json() ?? [];
    }
}
