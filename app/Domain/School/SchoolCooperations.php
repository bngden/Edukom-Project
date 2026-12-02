<?php

namespace App\Domain\School;

use App\Domain\Audit\Audit;
use App\Exceptions\ApiException;
use App\Models\School;
use App\Models\SchoolCooperation;
use App\Models\SchoolCooperationMou;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Aksi Admin atas catatan kerja sama sekolah dan berkas MoU (AD-01).
 */
class SchoolCooperations
{
    private const AUDITED = ['academic_year', 'semester_scope', 'start_date', 'end_date', 'pic_name', 'pic_phone'];

    /** Folder penyimpanan berkas MoU di disk bawaan. */
    private const MOU_DIR = 'mou';

    /**
     * Tambah catatan kerja sama baru tanpa mengubah catatan lama (AC-AD-01.5).
     *
     * @param  array<string, mixed>  $data
     */
    public static function create(School $school, array $data, ?UploadedFile $mou = null, ?string $mouNote = null): SchoolCooperation
    {
        return DB::transaction(function () use ($school, $data, $mou, $mouNote) {
            self::assertWithinAcademicYear($data['academic_year'], $data['start_date'], $data['end_date']);
            self::assertNoOverlap($school, $data['start_date'], $data['end_date']);

            $cooperation = SchoolCooperation::query()->forceCreate([...$data, 'school_id' => $school->id]);

            Audit::record('school_cooperation.created', self::subject($cooperation), null, $cooperation->only(self::AUDITED));

            if ($mou !== null) {
                self::storeMou($cooperation, $mou, $mouNote);
            }

            return $cooperation;
        });
    }

    /**
     * Ubah catatan kerja sama. Memperpendek masa kerja sama memberi penanda Perlu Ditinjau pada
     * Pertemuan di luar masa baru (AC-AD-01.8) — dicatat sebagai tindak lanjut saat modul Penjadwalan ada.
     *
     * @param  array<string, mixed>  $data
     */
    public static function update(SchoolCooperation $cooperation, array $data): SchoolCooperation
    {
        return DB::transaction(function () use ($cooperation, $data) {
            $cooperation = self::locked($cooperation);
            self::assertNotCancelled($cooperation);

            $start = $data['start_date'] ?? $cooperation->start_date->toDateString();
            $end = $data['end_date'] ?? $cooperation->end_date->toDateString();
            self::assertWithinAcademicYear($data['academic_year'] ?? $cooperation->academic_year, $start, $end);
            self::assertNoOverlap($cooperation->school, $start, $end, $cooperation->id);

            $before = $cooperation->only(array_keys($data));
            $cooperation->update($data);
            $cooperation->refresh();

            Audit::record('school_cooperation.updated', self::subject($cooperation), $before, $cooperation->only(array_keys($data)));

            return $cooperation;
        });
    }

    /**
     * Batalkan kerja sama dengan alasan (AC-AD-01.6). Catatan tidak dihapus.
     */
    public static function cancel(SchoolCooperation $cooperation, string $reason): void
    {
        DB::transaction(function () use ($cooperation, $reason) {
            $cooperation = self::locked($cooperation);
            self::assertNotCancelled($cooperation);

            $cooperation->forceFill([
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancel_reason' => $reason,
            ])->save();

            Audit::record(
                'school_cooperation.cancelled',
                self::subject($cooperation),
                ['cancelled_at' => null],
                ['cancelled_at' => $cooperation->cancelled_at?->toDateTimeString()],
                $reason,
            );
        });
    }

    /**
     * Unggah pembaruan MoU sebagai versi baru; versi lama tetap dapat dibuka (AC-AD-01.7).
     */
    public static function addMou(SchoolCooperation $cooperation, UploadedFile $file, ?string $note = null): SchoolCooperationMou
    {
        return DB::transaction(function () use ($cooperation, $file, $note) {
            $cooperation = self::locked($cooperation);

            return self::storeMou($cooperation, $file, $note);
        });
    }

    private static function storeMou(SchoolCooperation $cooperation, UploadedFile $file, ?string $note): SchoolCooperationMou
    {
        $version = (int) $cooperation->mous()->lockForUpdate()->max('version') + 1;
        $path = $file->store(self::MOU_DIR);

        if ($path === false) {
            throw ApiException::conflict('Berkas MoU gagal disimpan.');
        }

        $mou = SchoolCooperationMou::query()->forceCreate([
            'school_cooperation_id' => $cooperation->id,
            'version' => $version,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'note' => $note,
            'uploaded_by' => auth()->id(),
        ]);

        // Berkas sudah tersimpan di disk sebelum transaksi selesai: hapus kembali bila transaksi batal.
        DB::afterRollBack(fn () => Storage::delete($path));

        Audit::record(
            'school_cooperation.mou_uploaded',
            self::subject($cooperation),
            null,
            ['version' => $version, 'original_name' => $mou->original_name],
            $note,
        );

        return $mou;
    }

    /**
     * Tanggal kerja sama wajib berada di dalam tahun ajarannya (AC-ADM-01.8).
     *
     * Tahun ajaran "2026/2027" dianggap mulai 1 Juli 2026 dan berakhir 30 Juni 2027. Batas
     * semester yang sesungguhnya berasal dari kalender akademik (AD-06) yang belum dibangun,
     * jadi untuk sekarang yang ditegakkan baru batas tahun ajarannya.
     */
    private static function assertWithinAcademicYear(string $academicYear, mixed $start, mixed $end): void
    {
        [$firstYear, $secondYear] = array_map('intval', explode('/', $academicYear));

        $from = CarbonImmutable::create($firstYear, 7, 1)->startOfDay();
        $until = CarbonImmutable::create($secondYear, 6, 30)->startOfDay();

        $startDate = CarbonImmutable::parse($start)->startOfDay();
        $endDate = CarbonImmutable::parse($end)->startOfDay();

        if ($startDate->lt($from) || $endDate->gt($until)) {
            throw ApiException::validation(
                sprintf(
                    'Tanggal kerja sama harus berada dalam tahun ajaran %s (%s sampai %s).',
                    $academicYear,
                    Format::date($from, short: true),
                    Format::date($until, short: true),
                ),
                ['start_date' => ['Tanggal kerja sama di luar tahun ajaran yang dipilih.']],
            );
        }
    }

    /**
     * Tanggal kerja sama tidak boleh beririsan untuk sekolah yang sama (AC-AD-01.5).
     * Catatan yang dibatalkan tidak dihitung.
     */
    private static function assertNoOverlap(School $school, mixed $start, mixed $end, ?int $exceptId = null): void
    {
        $overlap = $school->cooperations()
            ->whereNull('cancelled_at')
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->first();

        if ($overlap !== null) {
            throw ApiException::conflict(
                "Tanggal kerja sama beririsan dengan periode {$overlap->periodLabel()}.",
                ['start_date' => ['Tanggal kerja sama tidak boleh beririsan dengan periode lain.']],
                'COOPERATION_OVERLAP',
            );
        }
    }

    private static function assertNotCancelled(SchoolCooperation $cooperation): void
    {
        if ($cooperation->cancelled_at !== null) {
            throw ApiException::conflict('Kerja sama sudah dibatalkan.');
        }
    }

    private static function locked(SchoolCooperation $cooperation): SchoolCooperation
    {
        return $cooperation->newQuery()->lockForUpdate()->with('school')->findOrFail($cooperation->id);
    }

    /**
     * Riwayat kerja sama dicatat dengan subjek sekolahnya, agar seluruh riwayat satu sekolah
     * dapat dibuka lewat GET /audit-logs?subject_type=school&subject_id=.
     *
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(SchoolCooperation $cooperation): array
    {
        return [
            'type' => (new School)->getMorphClass(),
            'id' => $cooperation->school_id,
            'label' => $cooperation->school->name.' — '.$cooperation->periodLabel(),
        ];
    }
}
