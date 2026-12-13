<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorProfiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateTutorContactRequest;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TentorProfileController extends Controller
{
    /**
     * Profil Tentor
     *
     * Identitas, kontak, domisili, dan rekening milik tentor yang sedang masuk (domisili dan rekening hanya dibaca).
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => self::payload(CurrentTutor::for($request->user()))]);
    }

    /**
     * Ubah kontak
     *
     * Hanya telepon dan surel; mengganti surel memerlukan kata sandi saat ini. Data lain 422.
     */
    public function update(UpdateTutorContactRequest $request): JsonResponse
    {
        $tutor = TutorProfiles::updateContact(CurrentTutor::for($request->user()), $request->user(), $request->safe()->only(['phone', 'email']));

        return response()->json(['data' => self::payload($tutor)]);
    }

    /** @return array<string, mixed> */
    public static function payload(Tutor $t): array
    {
        return [
            'id' => $t->id, 'code' => $t->code, 'name' => $t->name, 'phone' => $t->phone, 'email' => $t->email,
            'address' => $t->address, 'bank_name' => $t->bank_name, 'bank_account_number' => $t->bank_account_number, 'bank_account_holder' => $t->bank_account_holder,
        ];
    }
}
