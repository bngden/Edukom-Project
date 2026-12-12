<?php

namespace App\Domain\Readiness;

use App\Domain\FollowUp\FollowUps;
use App\Domain\Policy\PolicyParameters;
use App\Enums\MeetingStatus;
use App\Enums\ReadinessStatus;
use App\Models\Meeting;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pemantauan kesiapan Pertemuan Terbit (AD-10): daftar bersama status, dan penyelarasan Daftar Tindak Lanjut untuk
 * Pertemuan yang belum Siap dalam jendela peringatan yang ditetapkan Owner (AC-AD-10.2). Jendela belum diisi → tidak
 * ada butir yang dibuat (Belum Dikonfigurasi, K6).
 */
class ReadinessMonitor
{
    /** Batas baris per tampilan atau penyelarasan, agar satu permintaan tidak membaca tanpa batas. */
    private const LIMIT = 500;

    public static function windowDays(): ?int
    {
        $value = app(PolicyParameters::class)->getOrNull('readiness_warning_window_days');

        return $value === null ? null : (int) $value;
    }

    /**
     * Pertemuan Terbit yang belum lewat, dengan saringan sekolah dan rentang tanggal.
     *
     * @param  array{school_id?: int|string|null, date_from?: string|null, date_to?: string|null}  $filters
     * @return Builder<Meeting>
     */
    public static function upcoming(array $filters = []): Builder
    {
        return Meeting::query()
            ->where('status', MeetingStatus::Published)
            ->whereDate('date', '>=', filled($filters['date_from'] ?? null) ? max($filters['date_from'], today()->toDateString()) : today()->toDateString())
            ->when(filled($filters['date_to'] ?? null), fn (Builder $q) => $q->whereDate('date', '<=', $filters['date_to']))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $filters['school_id']))
            ->with(['school:id,name', 'group:id,name', 'program:id,name', 'schedule:id,academic_year,semester'])
            ->orderBy('date')->orderBy('starts_at')->orderBy('id');
    }

    /**
     * Daftar Pertemuan dengan status kesiapannya; `status` menyaring status efektif.
     *
     * @param  array{school_id?: int|string|null, date_from?: string|null, date_to?: string|null, status?: string|null}  $filters
     * @return list<array<string, mixed>>
     */
    public static function rows(array $filters = []): array
    {
        $rows = Readiness::forMeetings(self::upcoming($filters)->limit(self::LIMIT)->get());
        $status = ReadinessStatus::tryFrom((string) ($filters['status'] ?? ''));

        return array_values(array_filter($rows, fn (array $r) => $status === null || $r['effective'] === $status));
    }

    /**
     * Selaraskan butir Tindak Lanjut dengan status efektif: dibuka bagi yang Belum atau Sebagian Siap dalam jendela,
     * selesai otomatis bagi yang sudah Siap atau keluar dari jendela. Mengembalikan jumlah butir terbuka, atau null
     * bila jendela belum dikonfigurasi.
     */
    public static function sync(?Meeting $only = null): ?int
    {
        $days = self::windowDays();

        if ($days === null) {
            return null;
        }

        $query = self::upcoming()->whereDate('date', '<=', today()->addDays($days));
        $meetings = $only === null ? $query->limit(self::LIMIT)->get() : $query->whereKey($only->id)->get();
        $flagged = [];

        foreach (Readiness::forMeetings($meetings) as $id => $row) {
            if (! $row['effective']->needsAttention()) {
                continue;
            }

            $flagged[] = $id;
            FollowUps::flagReadiness($row['meeting'], self::reason($row));
        }

        FollowUps::resolveReadinessExcept($flagged, $only?->id, 'Pertemuan sudah Siap atau di luar jendela peringatan kesiapan.');

        return count($flagged);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function reason(array $row): string
    {
        $text = "Perangkat {$row['effective']->label()}";

        if ($row['correction'] !== null) {
            $text .= " (koreksi Admin; otomatis: {$row['automatic']->label()})";
        } elseif ($row['allocated'] !== null) {
            $text .= ": dibutuhkan {$row['need']} laptop, dialokasikan {$row['allocated']}, terdistribusi {$row['distributed']}";
        }

        return $text.'.';
    }
}
