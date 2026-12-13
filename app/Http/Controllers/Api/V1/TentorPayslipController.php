<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\TutorPayslips;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Tentor — Slip honorarium
 */
class TentorPayslipController extends Controller
{
    /**
     * Slip honorarium terbaru per periode beserta status pembayaran
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => TutorPayslips::list(self::tutor($request))]);
    }

    /**
     * Rincian satu slip beserta versi sebelumnya (menandai slip sudah dibuka)
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $slip = TutorPayslips::own(self::tutor($request), $id);
        TutorPayslips::open($slip);

        return response()->json(['data' => TutorPayslips::detail($slip->refresh()->load('period'))]);
    }

    /**
     * Unduh slip (CSV)
     */
    public function download(Request $request, string $id): StreamedResponse
    {
        $slip = TutorPayslips::own(self::tutor($request), $id);
        TutorPayslips::open($slip);

        return PayrollController::slipDownloadFor($slip);
    }

    /**
     * Konfirmasi penerimaan (opsional; tidak mengubah status pembayaran)
     */
    public function confirmReceipt(Request $request, string $id): JsonResponse
    {
        $slip = TutorPayslips::confirmReceipt(TutorPayslips::own(self::tutor($request), $id));

        return response()->json(['data' => TutorPayslips::resource($slip->load('period'))]);
    }

    private static function tutor(Request $request): Tutor
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return CurrentTutor::for($request->user());
    }
}
