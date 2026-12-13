<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorAvailabilities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorAvailabilityRequest;
use App\Models\TutorAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Tentor — Ketersediaan
 *
 * Ketersediaan waktu mengajar milik tentor yang sedang masuk.
 */
class TentorKetersediaanController extends Controller
{
    /**
     * Ketersediaan saya
     *
     * Baris yang berlaku; `?history=1` menyertakan riwayat yang sudah tergantikan.
     */
    public function index(Request $request): JsonResponse
    {
        $tutor = CurrentTutor::for($request->user());
        $rows = $request->boolean('history') ? TutorAvailabilities::history($tutor) : TutorAvailabilities::active($tutor);

        return response()->json(['data' => $rows->map(fn (TutorAvailability $r) => self::item($r))->values()]);
    }

    /**
     * Simpan dan konfirmasi ketersediaan
     *
     * Menggantikan baris lama pada hari dan tanggal yang beririsan; jadwal terbit tidak berubah.
     */
    public function store(TentorAvailabilityRequest $request): JsonResponse
    {
        $tutor = CurrentTutor::for($request->user());
        $rows = TutorAvailabilities::confirm($tutor, $request->user(), $request->validated('items'));

        return response()->json(['data' => $rows->map(fn (TutorAvailability $r) => self::item($r))->values()], 201);
    }

    /** @return array<string, mixed> */
    public static function item(TutorAvailability $r): array
    {
        return ['id' => $r->id, 'weekday' => $r->weekday, 'day' => TutorAvailabilities::dayName($r->weekday), 'starts_at' => substr((string) $r->starts_at, 0, 5), 'ends_at' => substr((string) $r->ends_at, 0, 5),
            'valid_from' => $r->valid_from->toDateString(), 'valid_until' => $r->valid_until->toDateString(), 'note' => $r->note,
            'confirmed_at' => $r->confirmed_at->toIso8601String(), 'superseded_at' => $r->superseded_at?->toIso8601String()];
    }
}
