<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\ApiIndonesia\ApiIndonesia;
use App\Domain\ApiIndonesia\ApiIndonesiaUnavailable;
use App\Domain\School\Regencies;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Proxy pencarian sekolah (API Indonesia) untuk form Admin. Key tetap di server; hasil hanya saran, Admin tetap bisa mengetik manual. */
class SchoolLookupController extends Controller
{
    public function __construct(private ApiIndonesia $api) {}

    public function cari(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:120']]);

        return $this->respond(fn () => ['results' => $this->api->searchSchools($data['q'])]);
    }

    public function detail(string $npsn): JsonResponse
    {
        abort_unless(preg_match('/^\d{8}$/', $npsn) === 1, 404);

        return $this->respond(function () use ($npsn) {
            $school = $this->api->school($npsn);
            abort_if($school === null, 404, 'Sekolah tidak ditemukan.');

            return ['result' => [
                'npsn' => (string) $school['npsn'],
                'name' => (string) ($school['name'] ?? ''),
                'address' => $school['address'] ?? null,
                'regency' => Regencies::normalize($school['regency_name'] ?? null) ?? ($school['regency_name'] ?? null),
                'jenis' => $school['jenis'] ?? null,
                'status' => $school['status'] ?? null,
            ]];
        });
    }

    private function respond(callable $work): JsonResponse
    {
        try {
            return response()->json($work());
        } catch (ApiIndonesiaUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }
}
