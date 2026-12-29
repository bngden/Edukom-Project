<?php

namespace App\Domain\ApiIndonesia;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Klien API Indonesia di sisi server (header x-api-key). Key tidak pernah dikirim ke browser.
 * Hasil pencarian di-cache agar kata kunci yang sama tidak memakai kredit lagi.
 */
class ApiIndonesia
{
    public function configured(): bool
    {
        return filled(config('services.apiindonesia.key'));
    }

    /**
     * Pencarian sekolah menurut nama (minimal 3 karakter, maksimal 50 hasil).
     *
     * @return list<array{npsn:string,name:string,jenis:?string,status:?string,address:?string,accreditation:?string}>
     */
    public function searchSchools(string $keyword): array
    {
        $keyword = preg_replace('/\s+/', ' ', trim($keyword)) ?? '';
        $key = 'apiid:sekolah:q:'.sha1(mb_strtolower($keyword));

        return Cache::remember($key, now()->addHours(12), function () use ($keyword) {
            $rows = $this->get('/api/v1/sekolah/search', ['q' => $keyword])['data'] ?? [];

            return collect($rows)->filter(fn ($r) => (int) ($r['is_active'] ?? 1) === 1)->map(fn (array $r) => [
                'npsn' => (string) ($r['npsn'] ?? ''),
                'name' => (string) ($r['name'] ?? ''),
                'jenis' => $r['jenis'] ?? null,
                'status' => $r['status'] ?? null,
                'address' => $r['address'] ?? null,
                'accreditation' => ($r['accreditation'] ?? '') !== '' ? $r['accreditation'] : null,
            ])->values()->all();
        });
    }

    /**
     * Detail satu sekolah menurut NPSN, termasuk nama kabupaten/kota. Null bila tidak ditemukan.
     *
     * @return array<string,mixed>|null
     */
    public function school(string $npsn): ?array
    {
        $key = 'apiid:sekolah:npsn:'.$npsn;
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached ?: null;
        }

        $data = $this->get('/api/v1/sekolah/'.rawurlencode($npsn), [], allowNotFound: true)['data'] ?? null;
        Cache::put($key, $data ?? false, now()->addDay());

        return $data;
    }

    /**
     * Hari libur satu tahun (nasional, keagamaan, cuti bersama). Daftar kosong bila tahun belum tersedia di sumber.
     *
     * @return list<array{id:string,date:string,name:string,type:string,joint:bool}>
     */
    public function holidays(int $year): array
    {
        $rows = $this->get('/api/v1/libur', ['tahun' => $year])['data'] ?? [];

        return collect($rows)->filter(fn ($r) => (int) ($r['is_active'] ?? 1) === 1 && ! empty($r['date']))->map(fn (array $r) => [
            'id' => (string) $r['id'],
            'date' => substr((string) $r['date'], 0, 10),
            'name' => (string) $r['name'],
            'type' => in_array($r['type'] ?? '', ['nasional', 'keagamaan', 'cuti_bersama'], true) ? $r['type'] : 'nasional',
            'joint' => (int) ($r['is_joint_leave'] ?? 0) === 1 || ($r['type'] ?? '') === 'cuti_bersama',
        ])->values()->all();
    }

    /** @return array<string,mixed> */
    private function get(string $path, array $query, bool $allowNotFound = false): array
    {
        if (! $this->configured()) {
            throw new ApiIndonesiaUnavailable('Layanan data sekolah belum dikonfigurasi.');
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.apiindonesia.base'), '/'))
                ->withHeaders(['x-api-key' => (string) config('services.apiindonesia.key')])
                ->timeout(8)->retry(1, 200, throw: false)->acceptJson()->get($path, $query);
        } catch (ConnectionException) {
            throw new ApiIndonesiaUnavailable('Layanan data sekolah tidak dapat dihubungi.');
        }

        if ($allowNotFound && $response->status() === 404) {
            return [];
        }

        if ($response->failed()) {
            throw new ApiIndonesiaUnavailable(match ($response->status()) {
                400 => 'Kata kunci tidak valid.',
                402, 429 => 'Kuota layanan data sekolah sedang habis. Isi manual dahulu.',
                401 => 'Layanan data sekolah belum dikonfigurasi dengan benar.',
                default => 'Layanan data sekolah sedang bermasalah.',
            });
        }

        return $response->json() ?? [];
    }
}
