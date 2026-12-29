<?php

namespace App\Http\Middleware;

use App\Enums\Semester;
use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengingat sekolah, tahun ajaran, dan semester terakhir yang dipilih Admin (per pengguna) di halaman yang memakainya.
 * Pilihan di URL selalu diutamakan dan disimpan; bila URL kosong, pilihan tersimpan dipakai.
 * Sekolah yang sudah nonaktif dilewati sehingga halaman kembali ke pilihan bawaannya.
 * Disimpan di cache (tanpa kolom baru di database).
 */
class RememberAdminTerm
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $request->isMethod('GET')) {
            return $next($request);
        }

        $key = 'admin-term:'.$user->getKey();
        $saved = (array) Cache::get($key, []);
        $new = $saved;

        $school = $request->query('sekolah');
        if (is_numeric($school) && School::query()->whereKey((int) $school)->where('is_active', true)->exists()) {
            $new['sekolah'] = (int) $school;
        }

        $year = (string) $request->query('tahun');
        if (preg_match('/^\d{4}\/\d{4}$/', $year) === 1) {
            $new['tahun'] = $year;
        }

        $semester = Semester::tryFrom((string) $request->query('semester'));
        if ($semester !== null) {
            $new['semester'] = $semester->value;
        }

        if ($new !== $saved) {
            Cache::forever($key, $new);
        }

        // Isi hanya yang belum ada di URL.
        if (! $request->query->has('sekolah') && isset($saved['sekolah'])
            && School::query()->whereKey($saved['sekolah'])->where('is_active', true)->exists()) {
            $request->query->set('sekolah', (string) $saved['sekolah']);
        }
        if (! $request->query->has('tahun') && isset($saved['tahun'])) {
            $request->query->set('tahun', $saved['tahun']);
        }
        if (! $request->query->has('semester') && isset($saved['semester'])) {
            $request->query->set('semester', $saved['semester']);
        }

        return $next($request);
    }
}
