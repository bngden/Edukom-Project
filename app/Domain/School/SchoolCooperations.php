<?php

namespace App\Domain\School;

use App\Domain\Audit\Audit;
use App\Domain\FollowUp\FollowUps;
use App\Enums\FollowUpCause;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\School;
use App\Models\SchoolCooperation;
use App\Models\SchoolCooperationMou;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Aksi Admin atas catatan kerja sama sekolah dan berkas MoU (AD-01).
 */
class SchoolCooperations
{
    private const AUDITED = ['academic_year', 'start_date', 'end_date', 'device_source', 'document_number', 'note'];

    /** Folder penyimpanan berkas MoU di disk bawaan. */
    private const MOU_DIR = 'mou';

    /**
     * Tambah catatan kerja sama baru tanpa mengubah catatan lama (AC-AD-01.6).
     *
     * @param  array<string, mixed>  $data
     */
    public static function create(School $school, array $data, ?UploadedFile $mou = null, ?string $mouNote = null): SchoolCooperation
    {
        return DB::transaction(function () use ($school, $data, $mou, $mouNote) {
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
     * Ubah catatan kerja sama. Penanda Perlu Ditinjau untuk Pertemuan Terbit di luar masa baru
     * (AC-AD-01.11) menyusul bersama Daftar Tindak Lanjut (TA-R7).
     *
     * @param  array<string, mixed>  $data
     */
    public static function update(SchoolCooperation $cooperation, array $data): SchoolCooperation
    {
        return DB::transaction(function () use ($cooperation, $data) {
            $cooperation = self::locked($cooperation);

            $start = $data['start_date'] ?? $cooperation->start_date->toDateString();
            $end = $data['end_date'] ?? $cooperation->end_date->toDateString();
            self::assertNoOverlap($cooperation->school, $start, $end, $cooperation->id);

            $before = $cooperation->only(array_keys($data));
            $cooperation->update($data);
            $cooperation->refresh();

            Audit::record('school_cooperation.updated', self::subject($cooperation), $before, $cooperation->only(array_keys($data)));

            // Pertemuan Terbit di luar masa kerja sama yang baru → Perlu Ditinjau (AC-AD-01.11).
            if (array_key_exists('start_date', $data) || array_key_exists('end_date', $data)) {
                FollowUps::reviewMeetings(
                    Meeting::query()->where('school_id', $cooperation->school_id),
                    FollowUpCause::Cooperation,
                    ['type' => 'school_cooperation', 'id' => $cooperation->id, 'label' => 'Kerja sama '.$cooperation->academic_year],
                );
            }

            return $cooperation;
        });
    }

    /**
     * Unggah ulang MoU sebagai versi baru; versi lama tetap dapat dibuka (AC-AD-01.9).
     */
    public static function addMou(SchoolCooperation $cooperation, UploadedFile $file, ?string $note = null): SchoolCooperationMou
    {
        return DB::transaction(function () use ($cooperation, $file, $note) {
            $cooperation = self::locked($cooperation);

            return self::storeMou($cooperation, $file, $note);
        });
    }

    /**
     * Tanggal awal dan akhir tahun ajaran, untuk mengisi otomatis tanggal kerja sama (AC-AD-01.5).
     * Tahun ajaran "2026/2027" dianggap 1 Juli 2026 sampai 30 Juni 2027 (asumsi, sama dengan SRS lama).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function academicYearBounds(string $academicYear): array
    {
        [$first, $second] = array_map('intval', explode('/', $academicYear));

        return [CarbonImmutable::create($first, 7, 1)->startOfDay(), CarbonImmutable::create($second, 6, 30)->startOfDay()];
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
     * Tanggal kerja sama tidak boleh beririsan sebagian atau seluruhnya dengan catatan lain
     * pada sekolah yang sama (AC-AD-01.6).
     */
    private static function assertNoOverlap(School $school, mixed $start, mixed $end, ?int $exceptId = null): void
    {
        $overlap = $school->cooperations()
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->first();

        if ($overlap !== null) {
            throw ApiException::conflict(
                "Tanggal kerja sama beririsan dengan catatan {$overlap->periodLabel()}.",
                ['start_date' => ['Tanggal kerja sama tidak boleh beririsan dengan catatan lain.']],
                'COOPERATION_OVERLAP',
            );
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
