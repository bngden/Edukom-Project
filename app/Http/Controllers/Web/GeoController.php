<?php

namespace App\Http\Controllers\Web;

use App\Domain\Geo\GeoUnavailable;
use App\Domain\Geo\Geoapify;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Proxy peta untuk browser (pencarian alamat, alamat dari titik, rute). Key Geoapify tetap di server. */
class GeoController extends Controller
{
    public function __construct(private Geoapify $geo) {}

    public function cari(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:120']]);

        return $this->respond(fn () => ['results' => $this->geo->autocomplete($data['q'])]);
    }

    public function alamat(Request $request): JsonResponse
    {
        $data = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);

        return $this->respond(fn () => ['result' => $this->geo->reverse((float) $data['lat'], (float) $data['lng'])]);
    }

    public function rute(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_lat' => ['required', 'numeric', 'between:-90,90'], 'from_lng' => ['required', 'numeric', 'between:-180,180'],
            'to_lat' => ['required', 'numeric', 'between:-90,90'], 'to_lng' => ['required', 'numeric', 'between:-180,180'],
            'mode' => ['nullable', 'in:drive,motorcycle,walk'],
        ]);

        return $this->respond(fn () => ['route' => $this->geo->route(
            (float) $data['from_lat'], (float) $data['from_lng'], (float) $data['to_lat'], (float) $data['to_lng'], $data['mode'] ?? 'drive',
        )]);
    }

    private function respond(callable $work): JsonResponse
    {
        try {
            return response()->json($work());
        } catch (GeoUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }
}
