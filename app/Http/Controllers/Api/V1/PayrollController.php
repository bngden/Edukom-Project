<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\PayrollCalculation;
use App\Domain\Payroll\PayrollSlips;
use App\Domain\Payroll\PayrollSubmission;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PayrollActionRequest;
use App\Http\Requests\Api\V1\PeriodRecapRequest;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Admin — Perhitungan Honorarium
 */
class PayrollController extends Controller
{
    /**
     * Ringkasan honorarium periode
     *
     * Per tentor: komponen, penyesuaian, total, dan peringatan (nol, selisih besar dari periode sebelumnya, jarak belum tersedia).
     */
    public function index(PeriodRecapRequest $request): JsonResponse
    {
        $p = PayrollPeriodController::period($request->validated()['month'] ?? now()->format('Y-m'));
        $s = PayrollCalculation::summary($p);

        return response()->json(['data' => $s['rows'], 'meta' => ['period' => PayrollPeriodController::resource($p), 'calculated_at' => $s['run']?->calculated_at?->toIso8601String(),
            'calculation_count' => $s['run']?->calculation_count, 'missing_distance' => $s['missing_distance'], 'can_finalize' => $s['can_finalize']]]);
    }

    /**
     * Rincian honorarium satu tentor
     */
    public function show(PayrollActionRequest $request, Tutor $tutor): JsonResponse
    {
        $p = PayrollPeriodController::period($request->validated()['month']);

        return response()->json(['data' => PayrollCalculation::detail($p, $tutor)]);
    }

    /**
     * Hitung atau hitung ulang honorarium
     *
     * Hanya periode Ditutup (409 `PERIOD_NOT_CLOSED`); ditolak setelah diajukan ke Owner. Penyesuaian dipertahankan.
     */
    public function calculate(PayrollActionRequest $request): JsonResponse
    {
        $p = PayrollPeriodController::period($request->validated()['month']);
        $run = PayrollCalculation::calculate($p);

        return response()->json(['data' => ['calculation_count' => $run->calculation_count, 'calculated_at' => $run->calculated_at->toIso8601String()]]);
    }

    /**
     * Isi jarak yang belum tersedia
     *
     * `tutor_id`, `school_id`, `km`, `reason` wajib; perhitungan diulang.
     */
    public function fillDistance(PayrollActionRequest $request): JsonResponse
    {
        $d = $request->validated();
        $p = PayrollPeriodController::period($d['month']);
        $this->requireFields($d, ['tutor_id', 'school_id', 'km']);
        PayrollCalculation::fillDistance($p, Tutor::query()->findOrFail($d['tutor_id']), School::query()->findOrFail($d['school_id']), (float) $d['km'], (string) ($d['reason'] ?? ''));

        return response()->json(['data' => ['ok' => true]]);
    }

    /**
     * Tambah penyesuaian
     *
     * `tutor_id`, `amount` (rupiah bertanda, bukan nol), `reason` wajib; total tentor tidak boleh negatif.
     */
    public function adjust(PayrollActionRequest $request): JsonResponse
    {
        $d = $request->validated();
        $this->requireFields($d, ['tutor_id', 'amount']);
        $a = PayrollCalculation::adjust(PayrollPeriodController::period($d['month']), Tutor::query()->findOrFail($d['tutor_id']), (int) $d['amount'], (string) ($d['reason'] ?? ''));

        return response()->json(['data' => ['id' => $a->id, 'amount' => (int) $a->amount, 'reason' => $a->reason]], 201);
    }

    /**
     * Ajukan honorarium kepada Owner
     *
     * Periode Ditutup/Ditolak dan sudah dihitung; ditolak bila jarak belum lengkap (`PAYROLL_MISSING_DISTANCE`). Owner diberi notifikasi.
     */
    public function submit(PayrollActionRequest $request): JsonResponse
    {
        $p = PayrollPeriodController::period($request->validated()['month']);
        PayrollSubmission::submit($p);

        return response()->json(['data' => PayrollPeriodController::resource($p->refresh()) + ['rejection_reason' => null]]);
    }

    /**
     * Tarik pengajuan
     *
     * Hanya selama Owner belum memutuskan (409 `PAYROLL_NOT_PENDING`).
     */
    public function withdraw(PayrollActionRequest $request): JsonResponse
    {
        $p = PayrollPeriodController::period($request->validated()['month']);
        PayrollSubmission::withdraw($p);

        return response()->json(['data' => PayrollPeriodController::resource($p->refresh())]);
    }

    /**
     * Daftar slip terbaru per tentor
     *
     * Memuat versi, penanda revisi, dan keterangan Sudah/Belum Dibuka.
     */
    public function slips(PeriodRecapRequest $request): JsonResponse
    {
        $p = PayrollPeriodController::period($request->validated()['month'] ?? now()->format('Y-m'));
        $run = PayrollRun::query()->where('payroll_period_id', $p->id)->first();

        return response()->json(['data' => PayrollSlips::current($p)->map(fn (PayrollSlip $s) => self::slip($s))->values(),
            'meta' => ['period' => PayrollPeriodController::resource($p), 'rejection_reason' => $run?->rejection_reason]]);
    }

    /**
     * Riwayat versi slip satu tentor
     */
    public function slipHistory(PayrollActionRequest $request, Tutor $tutor): JsonResponse
    {
        $p = PayrollPeriodController::period($request->validated()['month']);

        return response()->json(['data' => PayrollSlip::query()->where('payroll_period_id', $p->id)->where('tutor_id', $tutor->id)->orderByDesc('version')->get()->map(fn (PayrollSlip $s) => self::slip($s))->values()]);
    }

    /**
     * Unduh slip (CSV)
     */
    public function slipDownload(PayrollSlip $slip): StreamedResponse
    {
        return self::slipDownloadFor($slip);
    }

    public static function slipDownloadFor(PayrollSlip $slip): StreamedResponse
    {
        return LeaveRecapController::csv(PayrollSlips::export($slip->load('tutor')), 'slip-'.$slip->tutor_id.'-v'.$slip->version);
    }

    /**
     * @return array<string, mixed>
     */
    public static function slip(PayrollSlip $s): array
    {
        return ['id' => $s->id, 'tutor_id' => $s->tutor_id, 'tutor' => $s->tutor?->name, 'version' => $s->version, 'is_current' => $s->is_current, 'is_revision' => $s->is_revision, 'revision_reason' => $s->revision_reason,
            'total' => (int) $s->total, 'issued_at' => $s->issued_at->toIso8601String(), 'opened' => $s->opened_at !== null, 'opened_label' => $s->opened_at ? 'Sudah Dibuka' : 'Belum Dibuka', 'opened_at' => $s->opened_at?->toIso8601String(), 'content' => $s->content];
    }

    /**
     * @param  array<string, mixed>  $d
     * @param  list<string>  $keys
     */
    private function requireFields(array $d, array $keys): void
    {
        $missing = collect($keys)->filter(fn ($k) => ! isset($d[$k]))->mapWithKeys(fn ($k) => [$k => ['Wajib diisi.']])->all();
        if ($missing !== []) {
            throw ApiException::validation('Data tidak lengkap.', $missing);
        }
    }
}
