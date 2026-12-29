<?php

namespace App\Domain\Tutor;

use App\Models\Tutor;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Isi beranda Tentor: Pertemuan hari ini dan pekerjaan yang masih menunggu (TT0.1).
 * Sumber pekerjaan bertambah di tiap task Tentor berikutnya (presensi, laporan, materi, dokumen).
 */
class TutorHome
{
    /**
     * @return array{today: list<array<string, mixed>>, pending: list<array{key: string, label: string, count: int, route: string|null}>}
     */
    public static function for(User $user, Tutor $tutor, CarbonInterface $today): array
    {
        $meetings = CurrentTutor::meetings($tutor)
            ->whereDate('date', $today->toDateString())
            ->with(['school:id,name', 'group:id,name', 'program:id,name', 'tutors'])
            ->orderBy('starts_at')
            ->get();

        $today = $meetings->map(fn ($m) => [
            'id' => $m->id,
            'school' => $m->school->name,
            'group' => $m->group->label(),
            'program' => $m->program->name,
            'date' => $m->date->toDateString(),
            'starts_at' => substr((string) $m->starts_at, 0, 5),
            'ends_at' => substr((string) $m->ends_at, 0, 5),
            'co_tutors' => $m->tutors->where('tutor_id', '!=', $tutor->id)->count(),
        ])->all();

        $waiting = DB::table('substitute_requests')
            ->where('candidate_tutor_id', $tutor->id)
            ->where('status', 'waiting_response')
            ->where('expires_at', '>', now())
            ->count();

        $pending = [
            ['key' => 'notifications', 'label' => 'Notifikasi belum dibaca', 'count' => $user->unreadNotifications()->count(), 'route' => 'tentor.notifikasi'],
            ['key' => 'substitute_requests', 'label' => 'Permintaan menjadi pengganti menunggu tanggapan', 'count' => $waiting, 'route' => null],
        ];

        return ['today' => $today, 'pending' => array_values(array_filter($pending, fn ($p) => $p['count'] > 0))];
    }
}
