<?php

namespace App\Domain\FollowUp;

use App\Models\FollowUp;

/**
 * Tautan butir tindak lanjut ke data asal (AC-AD-15.1, 15.7): jadwal Pertemuannya dan data yang berubah.
 */
class FollowUpLinks
{
    /**
     * @return array{schedule: string|null, source: string|null}
     */
    public static function for(FollowUp $item): array
    {
        $term = $item->schedule === null ? [] : [
            'sekolah' => $item->school_id,
            'tahun' => $item->schedule->academic_year,
            'semester' => $item->schedule->semester->value,
        ];

        $schedule = $term === [] ? null : route('admin.jadwal', $term);

        $source = match ($item->source_type) {
            'school_cooperation' => $item->school_id ? route('admin.sekolah-mitra.show', $item->school_id) : null,
            'tutor' => $item->source_id ? route('admin.tentor.show', $item->source_id) : null,
            'group_division' => route('admin.kelompok', $term),
            'student_enrollment' => route('admin.peserta-kelas', array_filter(['sekolah' => $item->school_id, 'tahun' => $term['tahun'] ?? null])),
            'school_hours' => route('admin.kesepakatan-kalender', [...$term, 'tab' => 'jam']),
            'national_holiday' => route('admin.kesepakatan-kalender', ['tab' => 'libur', 'tahun_libur' => $item->meeting_date?->year]),
            'non_effective_date' => route('admin.kesepakatan-kalender', [...$term, 'tab' => 'tidak-efektif', 'bulan' => $item->meeting_date?->format('Y-m')]),
            'assessment_activity' => route('admin.kegiatan-penilaian', array_filter(['sekolah' => $item->school_id])),
            'replacement_case' => route('admin.pengesahan-pengganti'),
            'readiness' => route('admin.kesiapan-operasional', array_filter(['sekolah' => $item->school_id])),
            default => null,
        };

        return ['schedule' => $schedule, 'source' => $source];
    }
}
