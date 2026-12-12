<?php

namespace App\Domain\Inventory;

use App\Domain\Audit\Audit;
use App\Domain\Matching\NameNormalizer;
use App\Enums\DeviceCondition;
use App\Enums\DeviceReferenceKind;
use App\Exceptions\ApiException;
use App\Models\DeviceReferenceItem;
use App\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use SplFileObject;
use Throwable;

/**
 * Pendaftaran perangkat lewat berkas CSV sesuai templat (AC-AD-30.1). Tiap baris memakai aturan yang sama dengan
 * pendaftaran satu per satu (`Devices::create`); baris yang benar tersimpan, baris bermasalah dilaporkan dengan
 * nomor baris dan alasannya. Nomor seri yang dobel di dalam berkas ditolak pada kemunculan berikutnya.
 */
class DeviceImport
{
    public const COLUMNS = ['jenis_perangkat', 'merek', 'tipe', 'nomor_seri', 'tanggal_perolehan', 'kondisi', 'lokasi', 'catatan'];

    private const REQUIRED = ['jenis_perangkat', 'merek', 'tipe', 'nomor_seri', 'lokasi'];

    public const MAX_ROWS = 500;

    public const OFFICE = 'Kantor Edukom';

    private const DATE_FORMATS = ['Y-m-d', 'd/m/Y', 'j/n/Y', 'd-m-Y', 'j-n-Y'];

    public static function template(): string
    {
        return "\u{FEFF}".implode(';', self::COLUMNS)."\r\n";
    }

    /**
     * @return array{saved: int, rejected: list<array{row: int, serial: string|null, reasons: list<string>}>}
     */
    public static function run(UploadedFile $file): array
    {
        $rows = self::read($file);
        $types = DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::DeviceType)->where('is_active', true)->get()
            ->keyBy(fn ($t) => self::key($t->name));
        $schools = School::query()->where('is_active', true)->get(['id', 'name'])->keyBy(fn ($s) => self::key($s->name));
        $result = ['saved' => 0, 'rejected' => []];

        foreach ($rows as $line => $row) {
            $reasons = [];
            $type = $types[self::key($row['jenis_perangkat'])] ?? null;
            $condition = blank($row['kondisi'] ?? null) ? DeviceCondition::Good : collect(DeviceCondition::cases())->first(fn ($c) => self::key($c->label()) === self::key($row['kondisi']) || $c->value === self::key($row['kondisi']));
            $location = self::key($row['lokasi']);
            $school = $location === self::key(self::OFFICE) ? null : ($schools[$location] ?? false);
            $date = self::parseDate($row['tanggal_perolehan'] ?? null);

            foreach (self::REQUIRED as $c) {
                if (blank($row[$c] ?? null)) {
                    $reasons[] = 'Kolom '.$c.' wajib diisi.';
                }
            }

            if (filled($row['jenis_perangkat']) && ! $type) {
                $reasons[] = 'Jenis perangkat "'.$row['jenis_perangkat'].'" tidak ada atau nonaktif.';
            }
            if (filled($row['kondisi'] ?? null) && ! $condition) {
                $reasons[] = 'Kondisi harus Baik, Cukup, atau Kurang.';
            }
            if (filled($row['lokasi']) && $school === false) {
                $reasons[] = 'Lokasi harus "'.self::OFFICE.'" atau nama sekolah mitra aktif.';
            }
            if (filled($row['tanggal_perolehan'] ?? null) && $date === null) {
                $reasons[] = 'Tanggal perolehan tidak dikenali (pakai 2026-01-31 atau 31/01/2026).';
            }
            foreach (['merek' => 100, 'tipe' => 100, 'nomor_seri' => 100] as $c => $max) {
                if (mb_strlen((string) ($row[$c] ?? '')) > $max) {
                    $reasons[] = 'Kolom '.$c.' maksimal '.$max.' karakter.';
                }
            }

            if ($reasons === []) {
                try {
                    Devices::create([
                        'device_type_id' => $type->id, 'brand' => $row['merek'], 'model_name' => $row['tipe'], 'serial_number' => $row['nomor_seri'],
                        'acquired_on' => $date?->toDateString(), 'condition' => $condition->value, 'school_id' => $school ? $school->id : null,
                        'notes' => $row['catatan'] ?? null,
                    ]);
                    $result['saved']++;
                } catch (ApiException $e) {
                    $reasons = collect($e->errors)->flatten()->all() ?: [$e->getMessage()];
                } catch (Throwable $e) {
                    report($e);
                    $reasons[] = 'Baris tidak dapat disimpan.';
                }
            }

            if ($reasons !== []) {
                $result['rejected'][] = ['row' => $line, 'serial' => blank($row['nomor_seri'] ?? null) ? null : $row['nomor_seri'], 'reasons' => array_values(array_unique($reasons))];
            }
        }

        Audit::record('device_import.completed', ['type' => 'device', 'label' => 'Impor perangkat'], null, [
            'file' => $file->getClientOriginalName(), 'saved' => $result['saved'], 'rejected' => count($result['rejected']),
        ]);

        return $result;
    }

    private static function key(?string $v): string
    {
        return mb_strtolower(NameNormalizer::squish((string) $v));
    }

    private static function parseDate(?string $value): ?CarbonImmutable
    {
        if (blank($value)) {
            return null;
        }

        foreach (self::DATE_FORMATS as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, trim($value));
            } catch (Throwable) {
                continue;
            }

            if ($date !== false && $date->format($format) === trim($value)) {
                return $date;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private static function read(UploadedFile $file): array
    {
        $csv = new SplFileObject($file->getRealPath());
        $header = preg_replace('/^\x{FEFF}/u', '', (string) $csv->fgets());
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

        foreach ($csv as $index => $values) {
            if ($index === 0 || ! is_array($values) || array_filter($values, fn ($v) => trim((string) $v) !== '') === []) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                throw ApiException::validation('Berkas terlalu besar.', ['file' => ['Maksimal '.self::MAX_ROWS.' baris perangkat per berkas. Pecah berkas lalu unggah bertahap.']]);
            }

            $row = array_fill_keys(self::COLUMNS, null);
            foreach ($columns as $i => $column) {
                $row[$column] = isset($values[$i]) ? trim((string) $values[$i]) : null;
            }

            $rows[$index + 1] = $row;
        }

        if ($rows === []) {
            throw ApiException::validation('Berkas belum berisi data perangkat.', ['file' => ['Isi minimal satu baris perangkat di bawah baris judul.']]);
        }

        return $rows;
    }
}
