<?php

namespace App\Domain\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\PayrollPeriodStatus;
use App\Enums\TutorStatus;
use App\Models\PayrollPeriod;
use App\Models\ScheduleAgreement;
use App\Models\School;
use App\Models\SchoolCooperation;
use App\Models\StudentEnrollment;
use App\Models\Tutor;
use App\Models\TutorStatusChange;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data Beranda Admin tahap 1 (TA0.1): hanya blok yang datanya sudah ada, yaitu Data Induk (AD-01, AD-02,
 * AD-03, AD-05) dan periode penggajian (T0.5). Blok modul yang belum aktif (jadwal, presensi, aset) tidak
 * dikirim; tampilan menulis "Tersedia setelah modul terkait aktif". Pola sama dengan OwnerOverview.
 */
class AdminOverview
{
    /** Jumlah kerja sama aktif terdekat berakhir yang ditampilkan; daftar, bukan ambang waktu (tidak ada di SRS). */
    public const ENDING_COOPERATIONS_LIMIT = 5;

    /**
     * @return array<string, mixed>
     */
    public static function for(User $admin, CarbonInterface $today): array
    {
        $date = $today->toDateString();

        $schools = School::query()->toBase()
            ->selectRaw('count(*) as total, coalesce(sum(is_active), 0) as active')
            ->first();

        $activeCooperations = SchoolCooperation::query()
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date);

        return [
            'schools' => [
                'active' => (int) $schools->active,
                'inactive' => (int) $schools->total - (int) $schools->active,
                // Sekolah aktif tanpa kerja sama yang sedang berjalan hari ini (AC-AD-01.7).
                'without_active_cooperation' => School::query()
                    ->where('is_active', true)
                    ->whereDoesntHave('cooperations', fn (Builder $q) => $q
                        ->where('start_date', '<=', $date)
                        ->where('end_date', '>=', $date))
                    ->count(),
            ],
            'cooperations' => [
                'active' => (clone $activeCooperations)->count(),
                'ending_soon' => (clone $activeCooperations)
                    ->with('school:id,name')
                    ->orderBy('end_date')
                    ->limit(self::ENDING_COOPERATIONS_LIMIT)
                    ->get(['id', 'school_id', 'academic_year', 'start_date', 'end_date'])
                    ->map(fn (SchoolCooperation $c) => [
                        'school_id' => $c->school_id,
                        'school_name' => $c->school?->name,
                        'period_label' => $c->periodLabel(),
                        'end_date' => $c->end_date->toDateString(),
                        'days_left' => (int) $today->toImmutable()->startOfDay()->diffInDays($c->end_date),
                    ])
                    ->all(),
            ],
            // Siswa yang aktif mengikuti pembelajaran hari ini (AC-AD-02.7): dari tanggal mulai ikut sampai keluar.
            'students' => [
                'active' => StudentEnrollment::query()->activeOn($today)->distinct()->count('student_id'),
                'pending_validation' => StudentEnrollment::query()
                    ->activeOn($today)
                    ->where('status', EnrollmentStatus::PendingValidation)
                    ->count(),
            ],
            'tutors' => self::tutorCounts($today),
            'schedule_agreements' => self::agreementCounts($today),
            'payroll_period' => self::currentPeriod($today),
            'unread_notifications' => $admin->unreadNotifications()->count(),
        ];
    }

    /**
     * Status tentor pada suatu tanggal = perubahan terakhir yang sudah berlaku (AC-ADM-05.5), dengan cuti
     * berakhir otomatis pada tanggal kembali (AC-ADM-05.4). Dihitung di DB lewat subquery perubahan terakhir.
     *
     * @return array{active: int, inactive: int}
     */
    private static function tutorCounts(CarbonInterface $today): array
    {
        $date = $today->toDateString();

        // Perubahan yang berlaku hari ini per tentor: tanggal berlaku terakhir <= hari ini, lalu id terbesar
        // (urutan sama dengan relasi Tutor::statusChanges dan Tutor::statusOn).
        $current = TutorStatusChange::query()
            ->from('tutor_status_changes as c')
            ->selectRaw('max(c.id)')
            ->whereColumn('c.tutor_id', 'tutor_status_changes.tutor_id')
            ->where('c.effective_from', '=', fn ($q) => $q
                ->from('tutor_status_changes as d')
                ->selectRaw('max(d.effective_from)')
                ->whereColumn('d.tutor_id', 'tutor_status_changes.tutor_id')
                ->where('d.effective_from', '<=', $date));

        // Kolom bertipe DATE, jadi dibandingkan langsung dengan string tanggal (memakai indeks).
        $inactive = TutorStatusChange::query()
            ->where('id', '=', $current)
            ->where('status', TutorStatus::Inactive)
            ->where(fn ($q) => $q->whereNull('return_on')->orWhere('return_on', '>', $date))
            ->distinct()
            ->count('tutor_id');

        return ['active' => Tutor::query()->count() - $inactive, 'inactive' => $inactive];
    }

    /**
     * Kesepakatan jadwal versi terbaru di sekolah aktif pada tahun ajaran sekitar hari ini, dipisah Lengkap dan
     * Belum Lengkap (AC-AD-06.8). Aturan sama dengan ScheduleAgreement::missingFields(), dihitung di DB.
     *
     * @return array{complete: int, incomplete: int}
     */
    private static function agreementCounts(CarbonInterface $today): array
    {
        $agreements = ScheduleAgreement::query()
            ->whereHas('school', fn (Builder $q) => $q->where('is_active', true))
            ->whereIn('academic_year', self::academicYearsAround($today))
            ->whereDoesntHave('supersededBy');

        $total = (clone $agreements)->count();
        $complete = (clone $agreements)
            ->where(function (Builder $q) {
                foreach (array_keys(ScheduleAgreement::REQUIRED_FIELDS) as $field) {
                    $q->whereNotNull($field);
                }
            })
            ->whereHas('rows')
            ->count();

        return ['complete' => $complete, 'incomplete' => $total - $complete];
    }

    /**
     * Periode penggajian bulan berjalan. Bulan tanpa periode dianggap Terbuka (PeriodGuard, T0.5).
     *
     * @return array{year: int, month: int, status: string, status_label: string, exists: bool}
     */
    private static function currentPeriod(CarbonInterface $today): array
    {
        $period = PayrollPeriod::query()
            ->where('year', $today->year)
            ->where('month', $today->month)
            ->first(['year', 'month', 'status']);

        $status = $period?->status ?? PayrollPeriodStatus::Open;

        return [
            'year' => $today->year,
            'month' => $today->month,
            'status' => $status->value,
            'status_label' => $status->label(),
            'exists' => $period !== null,
        ];
    }

    /**
     * Tahun ajaran yang mungkin mencakup hari ini, ditulis "YYYY/YYYY". Batas tahun ajaran tidak diatur SRS
     * (lihat asumsi SchoolCooperations), jadi dua kandidat diambil agar tidak ada penetapan yang terlewat.
     *
     * @return list<string>
     */
    private static function academicYearsAround(CarbonInterface $today): array
    {
        $y = $today->year;

        return [($y - 1).'/'.$y, $y.'/'.($y + 1)];
    }
}
