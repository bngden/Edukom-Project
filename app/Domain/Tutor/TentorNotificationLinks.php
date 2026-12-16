<?php

namespace App\Domain\Tutor;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Tautan tindakan notifikasi Tentor (AC-TN-19.3): kejadian dipetakan ke halaman `/tentor/...`.
 * Tautan hanya dibuat bila rutenya sudah ada, sehingga halaman yang dibangun di task berikutnya
 * otomatis tersambung tanpa mengubah notifikasi lama.
 */
class TentorNotificationLinks
{
    /** Awalan kejadian → nama rute halaman Tentor. */
    private const MAP = [
        'meeting.' => 'tentor.jadwal',
        'schedule.' => 'tentor.jadwal',
        'substitute_request.withdrawn_by' => 'tentor.izin',
        'substitute_request.' => 'tentor.permintaan-pengganti',
        'replacement.' => 'tentor.izin',
        'leave.' => 'tentor.izin',
        'document.' => 'tentor.dokumen',
        'meeting_report.' => 'tentor.laporan',
        'material.' => 'tentor.jadwal',
        'attendance_correction.' => 'tentor.koreksi',
        'attendance.clarif' => 'tentor.koreksi',
        'attendance.' => 'tentor.presensi',
        'payroll.' => 'tentor.honorarium',
        'device_issue.' => 'tentor.kendala',
    ];

    /**
     * @param  array<string, mixed>  $data  isi notifikasi basis data
     */
    public static function resolve(User $user, string $event, array $data): ?string
    {
        $stored = $data['action_url'] ?? null;

        if (is_string($stored) && $stored !== '') {
            return $stored;
        }

        if ($user->role === Role::Kurir) {
            return self::forCourier($event, $data);
        }

        if ($user->role === Role::Teknisi) {
            return self::forTechnician($event, $data);
        }

        if ($user->role !== Role::Tentor) {
            return null;
        }

        foreach (self::MAP as $prefix => $route) {
            if (! str_starts_with($event, $prefix)) {
                continue;
            }

            $detail = $route.'.show';
            if (($data['subject_type'] ?? null) === 'meeting' && ($data['subject_id'] ?? null) && Route::has($detail)) {
                return route($detail, $data['subject_id'], false);
            }

            return Route::has($route) ? route($route, [], false) : null;
        }

        return null;
    }

    /** Kejadian Kurir (KR-06.3) → halaman tugas atau notifikasi; tautan hanya dibuat bila rutenya sudah ada. */
    private static function forCourier(string $event, array $data = []): ?string
    {
        // Kejadian penugasan (`distribution.*`) membuka rincian tugasnya bila ada; selain itu daftar tugas.
        if (str_starts_with($event, 'distribution.') && ($data['subject_type'] ?? null) === 'distribution_assignment' && ($data['subject_id'] ?? null) && Route::has('kurir.tugas.show')) {
            return route('kurir.tugas.show', $data['subject_id'], false);
        }

        $route = match (true) {
            str_starts_with($event, 'assignment.'), str_starts_with($event, 'distribution.') => 'kurir.tugas',
            str_starts_with($event, 'device_issue.') => 'kurir.laporan',
            default => null,
        };

        return $route !== null && Route::has($route) ? route($route, [], false) : null;
    }

    /** Kejadian Teknisi (TK-04.3) → rincian tiket bila halamannya ada; selain itu daftar tiket; selain itu tidak ada tautan. */
    private static function forTechnician(string $event, array $data): ?string
    {
        if (! str_starts_with($event, 'repair_ticket.')) {
            return null;
        }
        if (($data['subject_type'] ?? null) === 'repair_ticket' && ($data['subject_id'] ?? null) && Route::has('teknisi.tiket.show')) {
            return route('teknisi.tiket.show', $data['subject_id'], false);
        }

        return Route::has('teknisi.tiket') ? route('teknisi.tiket', [], false) : null;
    }
}
