<?php

namespace App\Domain\Distribution;

use App\Enums\DistributionStatus;
use App\Enums\DistributionUnitStatus;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Models\DistributionAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Sisi baca tugas distribusi untuk Kurir (KR-01, KR-06.2). Semua kueri dibatasi pada `courier_id` pemanggil;
 * perubahan status dan serah terima tetap lewat `DistributionAssignments`.
 */
class CourierTasks
{
    /** Tab daftar tugas → status penugasan (AC-KR-01.2). */
    public const TABS = [
        'akan-datang' => ['label' => 'Akan Datang', 'status' => DistributionStatus::Assigned],
        'berjalan' => ['label' => 'Berjalan', 'status' => DistributionStatus::InProgress],
        'selesai' => ['label' => 'Selesai', 'status' => DistributionStatus::Completed],
        'dibatalkan' => ['label' => 'Dibatalkan', 'status' => DistributionStatus::Cancelled],
    ];

    /**
     * @return Builder<DistributionAssignment>
     */
    public static function query(User $courier, ?DistributionStatus $status = null): Builder
    {
        return DistributionAssignment::query()
            ->with(['school:id,name,address'])
            ->withCount([
                'units as units_total' => fn ($q) => $q->where('status', '!=', DistributionUnitStatus::Removed),
                'units as units_scanned' => fn ($q) => $q->where('status', DistributionUnitStatus::Scanned),
            ])
            ->where('courier_id', $courier->id)
            ->when($status, fn (Builder $q) => $q->where('status', $status));
    }

    /**
     * Jumlah tugas per tab, untuk lencana tab.
     *
     * @return array<string, int>
     */
    public static function counts(User $courier): array
    {
        $byStatus = DistributionAssignment::query()->where('courier_id', $courier->id)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(self::TABS)->map(fn ($tab) => (int) ($byStatus[$tab['status']->value] ?? 0))->all();
    }

    /**
     * Daftar per tab. Tugas aktif diurut dari yang terdekat; Selesai dan Dibatalkan dari yang terbaru.
     *
     * @return Builder<DistributionAssignment>
     */
    public static function forTab(User $courier, string $tab): Builder
    {
        $status = (self::TABS[$tab] ?? self::TABS['akan-datang'])['status'];
        $q = self::query($courier, $status);

        return $status->isActive()
            ? $q->orderBy('scheduled_at')->orderBy('id')
            : $q->orderByDesc('scheduled_at')->orderByDesc('id');
    }

    /**
     * Riwayat tugas selesai beserta unit, sekolah, dan waktu serah terimanya (AC-KR-06.2).
     *
     * @return Builder<DistributionAssignment>
     */
    public static function history(User $courier): Builder
    {
        return self::query($courier, DistributionStatus::Completed)
            ->withMax(['units as last_scanned_at' => fn ($q) => $q->where('status', DistributionUnitStatus::Scanned)], 'scanned_at')
            ->orderByDesc('completed_at')->orderByDesc('id');
    }

    /**
     * Rincian tugas. Pertemuan Draf/Siap Terbit tidak ditampilkan (AD-07.8); yang Dibatalkan tetap tampil agar Kurir
     * tahu jadwalnya berubah.
     */
    public static function detail(DistributionAssignment $assignment): DistributionAssignment
    {
        return $assignment->load([
            'school:id,name,address,regency,contact_phone,latitude,longitude',
            'meetings' => fn ($q) => $q->whereIn('meetings.status', [MeetingStatus::Published, MeetingStatus::Cancelled]),
            'meetings.group:id,name',
            'units' => fn ($q) => $q->where('status', '!=', DistributionUnitStatus::Removed),
            'units.device.type:id,name',
        ]);
    }

    /**
     * Kontak Admin untuk Kurir yang berhalangan; tugas tidak dapat ditolak lewat sistem (AC-KR-01.4).
     *
     * @return Collection<int, User>
     */
    public static function adminContacts(): Collection
    {
        return User::query()->select(['id', 'name', 'phone', 'role'])->where('role', Role::Admin)->active()
            ->whereNotNull('phone')->orderBy('name')->limit(3)->get();
    }

    public static function mapUrl(DistributionAssignment $a): ?string
    {
        $s = $a->school;
        if ($s?->latitude === null || $s?->longitude === null) {
            return null;
        }

        return 'https://www.openstreetmap.org/?mlat='.$s->latitude.'&mlon='.$s->longitude.'#map=17/'.$s->latitude.'/'.$s->longitude;
    }
}
