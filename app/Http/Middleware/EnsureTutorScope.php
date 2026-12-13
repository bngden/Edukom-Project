<?php

namespace App\Http\Middleware;

use App\Domain\Tutor\TutorAccounts;
use App\Enums\Role;
use App\Models\Tutor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tentor Nonaktif yang masih dalam masa akses hanya boleh menyelesaikan laporan Pertemuan lama,
 * mengunduh slip lama, serta mengelola akun dan notifikasinya (AC-TN-19.4). Rute lain 403.
 * Pasang setelah auth dan role:tentor.
 */
class EnsureTutorScope
{
    /** Pola nama rute yang tetap boleh dipakai Tentor Nonaktif. */
    private const ALLOWED = [
        'tentor.beranda', 'tentor.akun*', 'tentor.notifikasi*', 'tentor.laporan*', 'tentor.honorarium*',
        'api.v1.tentor.beranda', 'api.v1.tentor.profile*', 'api.v1.tentor.laporan*', 'api.v1.tentor.honorarium*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->role === Role::Tentor) {
            $tutor = Tutor::query()->where('user_id', $user->id)->with('statusChanges')->first();

            if ($tutor !== null && TutorAccounts::inactiveSince($tutor) !== null && ! $request->routeIs(...self::ALLOWED)) {
                abort(403, 'Akun tentor nonaktif hanya dapat menyelesaikan laporan lama dan mengunduh slip.');
            }
        }

        return $next($request);
    }
}
