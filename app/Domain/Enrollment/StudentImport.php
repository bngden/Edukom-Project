<?php

namespace App\Domain\Enrollment;

use App\Domain\Audit\Audit;
use App\Domain\Matching\NameNormalizer;
use App\Enums\StudentMatchResult;
use App\Exceptions\ApiException;
use App\Models\School;
use App\Models\SchoolClass;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use SplFileObject;
use Throwable;

/**
 * Pendaftaran siswa lewat unggahan berkas CSV sesuai templat (AC-AD-02.5).
 *
 * Setiap baris diproses dengan aturan yang sama dengan pendaftaran satu per satu
 * (StudentEnrollments::enroll, transaksi per baris): baris yang benar langsung tersimpan,
 * baris yang ditolak atau perlu keputusan Admin dilaporkan dengan nomor baris dan alasannya.
 * Baris Sudah Terdaftar bukan kesalahan, sehingga berkas yang sama aman diunggah ulang.
 */
class StudentImport
{
    /** Kolom templat, urut. Nomor baris di laporan dihitung dengan baris judul = baris 1. */
    public const COLUMNS = ['nama', 'kelas', 'tanggal_mulai', 'nis', 'nisn'];

    private const REQUIRED = ['nama', 'kelas', 'tanggal_mulai'];

    /** Batas baris data per berkas agar satu permintaan tidak terlalu lama. */
    public const MAX_ROWS = 500;

    /** Format tanggal yang diterima: ISO dan format yang lazim disimpan Excel berbahasa Indonesia. */
    private const DATE_FORMATS = ['Y-m-d', 'd/m/Y', 'j/n/Y', 'd-m-Y', 'j-n-Y'];

    /**
     * Isi berkas templat. Pemisah titik koma karena Excel berlokal Indonesia membaca CSV dengan pemisah itu.
     */
    public static function template(): string
    {
        return "\u{FEFF}".implode(';', self::COLUMNS)."\r\n";
    }

    /**
     * @return array{saved: int, already: int, rejected: list<array{row: int, name: string|null, reasons: list<string>}>}
     */
    public static function run(School $school, string $academicYear, UploadedFile $file): array
    {
        $rows = self::read($file);
        $classes = SchoolClass::query()
            ->where('school_id', $school->id)
            ->where('academic_year', $academicYear)
            ->get(['id', 'school_id', 'academic_year', 'name'])
            ->keyBy(fn (SchoolClass $c) => mb_strtolower(NameNormalizer::squish($c->name)));

        $result = ['saved' => 0, 'already' => 0, 'rejected' => []];

        foreach ($rows as $line => $row) {
            $reasons = self::validate($row, $classes->keys()->map(fn ($k) => (string) $k)->all());

            if ($reasons === []) {
                try {
                    $match = StudentEnrollments::enroll(
                        $school,
                        $academicYear,
                        $classes[mb_strtolower(NameNormalizer::squish($row['kelas']))],
                        [
                            'name' => $row['nama'],
                            'nis' => $row['nis'] ?? null,
                            'nisn' => $row['nisn'] ?? null,
                            'started_on' => self::parseDate($row['tanggal_mulai'])->toDateString(),
                        ],
                    );

                    match (true) {
                        $match->result === StudentMatchResult::AlreadyEnrolled => $result['already']++,
                        $match->needsAttention() => $reasons[] = $match->message().' Daftarkan lewat "Tambah siswa" untuk memutuskan.',
                        default => $result['saved']++,
                    };
                } catch (ApiException $e) {
                    $reasons[] = $e->getMessage();
                }
            }

            if ($reasons !== []) {
                $result['rejected'][] = ['row' => $line, 'name' => blank($row['nama'] ?? null) ? null : $row['nama'], 'reasons' => $reasons];
            }
        }

        Audit::record(
            'student_import.completed',
            ['type' => $school->getMorphClass(), 'id' => $school->id, 'label' => $school->name.' — impor siswa '.$academicYear],
            null,
            ['file' => $file->getClientOriginalName(), 'saved' => $result['saved'], 'already' => $result['already'], 'rejected' => count($result['rejected'])],
        );

        return $result;
    }

    /**
     * Baca CSV menjadi baris data berindeks nomor baris berkas. Pemisah koma atau titik koma dikenali
     * dari baris judul; BOM UTF-8 dibuang; baris kosong dilewati.
     *
     * @return array<int, array<string, string|null>>
     */
    private static function read(UploadedFile $file): array
    {
        $csv = new SplFileObject($file->getRealPath());
        $header = (string) $csv->fgets();
        $header = preg_replace('/^\x{FEFF}/u', '', $header);
        $delimiter = substr_count($header, ';') >= substr_count($header, ',') ? ';' : ',';
        $columns = array_map(fn ($c) => mb_strtolower(trim((string) $c)), str_getcsv(trim($header), $delimiter));

        $missing = array_diff(self::REQUIRED, $columns);

        if ($missing !== []) {
            throw ApiException::validation('Berkas tidak sesuai templat.', [
                'file' => ['Kolom wajib tidak ditemukan: '.implode(', ', $missing).'. Unduh templat dan pakai baris judulnya.'],
            ]);
        }

        $csv->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD);
        $csv->setCsvControl($delimiter);
        $rows = [];

        // foreach memutar ulang berkas ke awal, jadi baris judul (indeks 0) dilewati di sini.
        foreach ($csv as $index => $values) {
            if ($index === 0 || ! is_array($values) || array_filter($values, fn ($v) => trim((string) $v) !== '') === []) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                throw ApiException::validation('Berkas terlalu besar.', [
                    'file' => ['Maksimal '.self::MAX_ROWS.' baris siswa per berkas. Pecah berkas lalu unggah bertahap.'],
                ]);
            }

            $row = [];
            foreach ($columns as $i => $column) {
                $row[$column] = isset($values[$i]) ? trim((string) $values[$i]) : null;
            }

            // $index = nomor baris berkas mulai 0; nomor baris di laporan mulai 1 (judul = baris 1).
            $rows[$index + 1] = $row;
        }

        if ($rows === []) {
            throw ApiException::validation('Berkas belum berisi data siswa.', ['file' => ['Isi minimal satu baris siswa di bawah baris judul.']]);
        }

        return $rows;
    }

    /**
     * @param  array<string, string|null>  $row
     * @param  list<string>  $classKeys
     * @return list<string>
     */
    private static function validate(array $row, array $classKeys): array
    {
        $reasons = [];
        $name = $row['nama'] ?? '';

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $reasons[] = 'Nama siswa wajib diisi (2–150 huruf).';
        }

        if (blank($row['kelas'] ?? null)) {
            $reasons[] = 'Kelas wajib diisi.';
        } elseif (! in_array(mb_strtolower(NameNormalizer::squish($row['kelas'])), $classKeys, true)) {
            $reasons[] = "Kelas \"{$row['kelas']}\" belum ada pada tahun ajaran ini. Tambahkan dulu di tab Kelas.";
        }

        if (blank($row['tanggal_mulai'] ?? null)) {
            $reasons[] = 'Tanggal mulai ikut wajib diisi.';
        } elseif (self::parseDate($row['tanggal_mulai']) === null) {
            $reasons[] = "Tanggal mulai \"{$row['tanggal_mulai']}\" tidak dikenali. Pakai format 2026-07-13 atau 13/07/2026.";
        }

        foreach (['nis' => 'NIS', 'nisn' => 'NISN'] as $key => $label) {
            if (mb_strlen((string) ($row[$key] ?? '')) > 30) {
                $reasons[] = "{$label} maksimal 30 karakter.";
            }
        }

        return $reasons;
    }

    private static function parseDate(string $value): ?CarbonImmutable
    {
        foreach (self::DATE_FORMATS as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                continue;
            }

            if ($date !== false && $date->format($format) === $value) {
                return $date;
            }
        }

        return null;
    }
}
