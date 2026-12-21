<?php

namespace App\Domain\School;

use App\Domain\Audit\Audit;
use App\Domain\Policy\PolicyParameters;
use App\Enums\MeetingStatus;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\School;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aksi Admin atas profil sekolah mitra (AD-01). Semua dalam transaksi dan tercatat di riwayat perubahan.
 */
class Schools
{
    private const AUDITED = [
        'name', 'npsn', 'address', 'regency', 'contact_phone', 'pic_name',
        'latitude', 'longitude', 'geofence_radius_m', 'requires_physical_sheet', 'is_active',
    ];

    /** Batas Pertemuan mendatang yang ditampilkan sebelum menonaktifkan sekolah. */
    private const UPCOMING_MEETINGS_LIMIT = 100;

    /** Kolom yang perubahannya langsung menjadi acuan presensi dan serah terima (AC-AD-01.4). */
    private const LOCATION = ['latitude', 'longitude', 'geofence_radius_m'];

    /**
     * @param  array<string, mixed>  $data  sudah tervalidasi FormRequest
     */
    public static function create(array $data, ?string $duplicateOverrideReason = null): School
    {
        if (isset($data['regency'])) {
            $data['regency'] = Regencies::normalize($data['regency']);
        }

        return DB::transaction(function () use ($data, $duplicateOverrideReason) {
            SchoolDuplicates::assertResolved($data['name'], $data['regency'] ?? null, $duplicateOverrideReason);

            // Batas area sekolah baru memakai nilai awal dari parameter kebijakan bila Admin
            // tidak mengisinya (AC-ADM-01.12). Sekolah yang sudah ada tidak terpengaruh.
            if (blank($data['geofence_radius_m'] ?? null)) {
                $data['geofence_radius_m'] = app(PolicyParameters::class)->getOrNull('default_school_radius_meters');
            }

            $school = School::query()->forceCreate([
                ...$data,
                'is_active' => true,
                'duplicate_override_reason' => $duplicateOverrideReason,
            ]);

            Audit::record('school.created', $school, null, $school->only(self::AUDITED), $duplicateOverrideReason);

            return $school;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(School $school, array $data): School
    {
        if (isset($data['regency'])) {
            $data['regency'] = Regencies::normalize($data['regency']);
        }

        return DB::transaction(function () use ($school, $data) {
            $before = $school->only(array_keys($data));
            $school->update($data);
            $school->refresh();

            Audit::record('school.updated', $school, $before, $school->only(array_keys($data)));

            // Perubahan titik lokasi atau radius area dicatat terpisah karena langsung dipakai
            // pemeriksaan presensi tentor dan serah terima perangkat (AC-AD-01.4).
            $locationBefore = array_intersect_key($before, array_flip(self::LOCATION));

            if ($locationBefore !== [] && $locationBefore != array_intersect_key($school->only(self::LOCATION), $locationBefore)) {
                Audit::record('school.location_changed', $school, $locationBefore, $school->only(array_keys($locationBefore)));
            }

            return $school;
        });
    }

    /**
     * Sekolah nonaktif tidak dapat dipilih pada formulir, kelas, dan penetapan program baru (AC-ADM-01.11).
     */
    public static function assertActive(School $school): void
    {
        if (! $school->is_active) {
            throw ApiException::conflict("Sekolah \"{$school->name}\" sudah nonaktif dan tidak dapat dipilih.", [], 'SCHOOL_INACTIVE');
        }
    }

    /**
     * Pertemuan sekolah yang tanggalnya belum lewat (hari ini termasuk) dan belum dibatalkan, ditampilkan
     * kepada Admin sebelum menonaktifkan sekolah (AC-AD-01.12). Penonaktifan tidak mengubah Pertemuan ini.
     *
     * @return Collection<int, Meeting>
     */
    public static function upcomingMeetings(School $school): Collection
    {
        return Meeting::query()
            ->where('school_id', $school->id)
            ->where('date', '>=', today()->toDateString())
            ->where('status', '!=', MeetingStatus::Cancelled)
            ->with('group:id,name')
            ->orderBy('date')->orderBy('starts_at')
            ->limit(self::UPCOMING_MEETINGS_LIMIT)
            ->get(['id', 'school_id', 'learning_group_id', 'date', 'starts_at', 'ends_at', 'status']);
    }

    /**
     * Nonaktifkan sekolah. Sekolah yang sudah dipakai tetap boleh dinonaktifkan; yang dilarang adalah
     * menghapusnya (AC-AD-01.12). Pertemuan mendatang tidak diubah otomatis.
     */
    public static function deactivate(School $school, string $reason): void
    {
        self::setActive($school, false, $reason);
    }

    public static function activate(School $school): void
    {
        self::setActive($school, true, null);
    }

    /**
     * Hapus hanya bila belum dipakai sama sekali (AC-AD-01.12).
     */
    public static function delete(School $school): void
    {
        DB::transaction(function () use ($school) {
            $school = $school->newQuery()->lockForUpdate()->findOrFail($school->id);

            if (! self::canDelete($school)) {
                throw ApiException::conflict(
                    'Sekolah sudah memiliki kerja sama atau data terkait, hanya dapat dinonaktifkan.',
                    [],
                    'REFERENCE_IN_USE',
                );
            }

            Audit::record('school.deleted', $school, $school->only(self::AUDITED), null);
            $school->delete();
        });
    }

    /**
     * Hanya sekolah yang belum dipakai yang boleh dihapus (AC-AD-01.12). Kerja sama sudah terdaftar di
     * registry `edukom.reference_usage`, jadi cukup isUsed(). Dipakai juga halaman detail untuk tombol hapus.
     */
    public static function canDelete(School $school): bool
    {
        return ! $school->isUsed();
    }

    private static function setActive(School $school, bool $active, ?string $reason): void
    {
        DB::transaction(function () use ($school, $active, $reason) {
            $school = $school->newQuery()->lockForUpdate()->findOrFail($school->id);

            if ($school->is_active === $active) {
                throw ApiException::conflict($active ? 'Sekolah sudah aktif.' : 'Sekolah sudah nonaktif.');
            }

            $school->forceFill(['is_active' => $active, 'deactivated_at' => $active ? null : now()])->save();

            Audit::record(
                'school.'.($active ? 'activated' : 'deactivated'),
                $school,
                ['is_active' => ! $active],
                ['is_active' => $active],
                $reason,
            );
        });
    }
}
