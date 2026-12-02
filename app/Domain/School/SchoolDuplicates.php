<?php

namespace App\Domain\School;

use App\Domain\Matching\NameNormalizer;
use App\Exceptions\ApiException;
use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Deteksi sekolah yang berpotensi sama sebelum profil baru dibuat (AC-AD-01.1, AC-ADM-01.3).
 *
 * Kecocokan NPSN bersifat pasti dan ditolak validasi unik (AC-AD-01.2). Di sini kandidat dicari dari nama
 * yang sudah disamakan penulisannya: identik, atau berbeda paling banyak 2 huruf pada kabupaten/kota yang sama.
 */
class SchoolDuplicates
{
    /** Batas beda huruf (jarak Levenshtein) untuk nama pada kabupaten/kota yang sama (AC-ADM-01.3). */
    private const MAX_LETTER_DIFFERENCE = 2;

    /** Batas sekolah satu kabupaten/kota yang dibandingkan; jauh di atas jumlah mitra per wilayah. */
    private const REGENCY_SCAN_LIMIT = 500;

    private const COLUMNS = ['id', 'name', 'npsn', 'regency', 'is_active'];

    /** Singkatan yang lazim pada nama sekolah; dinormalkan agar tidak dianggap berbeda. */
    private const ABBREVIATIONS = [
        'sdn' => 'sd negeri',
        'sd n' => 'sd negeri',
        'sd negri' => 'sd negeri',
        'muh' => 'muhammadiyah',
        'muh.' => 'muhammadiyah',
    ];

    /**
     * Kandidat sekolah ganda, terurut dari paling mirip (nama identik dulu).
     *
     * @return Collection<int, School> dengan atribut similarity (int 0-100) dan match_reason
     */
    public static function candidatesFor(string $name, ?string $regency = null): Collection
    {
        $needle = self::normalize($name);

        if ($needle === '') {
            return new Collection;
        }

        // Beda huruf hanya dicari pada kabupaten/kota yang sama, jadi sekolah wilayah itu diambil utuh (dibatasi);
        // salah ketik bisa jatuh di kata mana pun sehingga saringan LIKE per kata tidak dapat dipakai di sini.
        $sameRegency = filled($regency)
            ? self::baseQuery()->where('regency', $regency)->limit(self::REGENCY_SCAN_LIMIT)->get(self::COLUMNS)
            : new Collection;

        // Nama identik berlaku lintas wilayah: saring dengan kata terpanjang agar tidak memuat seluruh tabel.
        // Kata hasil pembakuan ("negeri" dari "SD N") dilewati karena tidak tentu ada di nama asli yang tersimpan.
        $expanded = explode(' ', implode(' ', self::ABBREVIATIONS));
        $keyword = collect(explode(' ', $needle))
            ->filter(fn (string $w) => mb_strlen($w) >= 4 && ! in_array($w, $expanded, true))
            ->sortByDesc(fn (string $w) => mb_strlen($w))
            ->first();

        $sameName = filled($keyword)
            ? self::baseQuery()->where('name', 'like', '%'.addcslashes($keyword, '%_\\').'%')->limit(50)->get(self::COLUMNS)
            : new Collection;

        $candidates = $sameRegency->merge($sameName);

        return $candidates
            ->each(function (School $s) use ($needle, $regency) {
                $normalized = self::normalize($s->name);
                $s->similarity = NameNormalizer::similarity($needle, $normalized);
                $s->match_reason = self::matchReason($needle, $normalized, $regency, $s->regency);
            })
            ->filter(fn (School $s) => $s->match_reason !== null)
            ->sortBy([
                fn (School $a, School $b) => ($a->match_reason === 'same_name' ? 0 : 1) <=> ($b->match_reason === 'same_name' ? 0 : 1),
                fn (School $a, School $b) => $b->similarity <=> $a->similarity,
            ])
            ->values();
    }

    /**
     * Tolak profil baru tanpa alasan bila ada kandidat ganda (AC-AD-01.2, AC-ADM-01.4). Diperiksa di server
     * agar pemanggil API tidak dapat melewati langkah pencarian.
     */
    public static function assertResolved(string $name, ?string $regency, ?string $overrideReason): void
    {
        if (filled($overrideReason)) {
            return;
        }

        $candidates = self::candidatesFor($name, $regency);

        if ($candidates->isEmpty()) {
            return;
        }

        throw ApiException::validation('Ada sekolah yang mirip. Pakai profil lama atau isi alasan tetap membuat profil baru.', [
            'duplicate_override_reason' => [
                'Sekolah mirip: '.$candidates->take(3)->map(fn (School $s) => "{$s->name} ({$s->regency})")->join('; ').'. Isi alasan tetap membuat profil baru.',
            ],
        ]);
    }

    /**
     * Huruf kecil, singkatan sekolah dibakukan, tanda baca dan spasi ganda dibuang.
     */
    private static function normalize(string $name): string
    {
        return NameNormalizer::normalize($name, self::ABBREVIATIONS);
    }

    /**
     * same_name: nama identik setelah disamakan (wilayah mana pun). similar_name: beda ≤ 2 huruf pada
     * kabupaten/kota yang sama. Null bila bukan kandidat.
     */
    private static function matchReason(string $needle, string $candidate, ?string $regency, ?string $candidateRegency): ?string
    {
        if ($needle === $candidate) {
            return 'same_name';
        }

        if (blank($regency) || self::normalize($regency) !== self::normalize((string) $candidateRegency)) {
            return null;
        }

        return levenshtein($needle, $candidate) <= self::MAX_LETTER_DIFFERENCE ? 'similar_name' : null;
    }

    private static function baseQuery(): Builder
    {
        return School::query()->orderBy('name');
    }
}
