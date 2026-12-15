<?php

namespace App\Domain\Inventory;

use App\Enums\IssueReportStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\Role;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DistributionAssignmentUnit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Profil perangkat dari label QR (KR-05, TK-04.2). Isi label adalah tautan `/p/{kode aset}`; halaman hanya dibuka
 * setelah masuk. Cakupan mengikuti peran: Owner, Admin, Teknisi melihat riwayat lengkap (serah terima, kerusakan, perbaikan);
 * Kurir melihat riwayat serah terima dan kendala; Tentor hanya profil singkat perangkat di sekolahnya.
 */
class DeviceProfiles
{
    /** Kode aset dari isi QR: tautan penuh `/p/KODE`, atau kode yang diketik. */
    public static function extractCode(string $raw): string
    {
        $raw = trim($raw);
        if (preg_match('~/p/([^/?#\s]+)~i', $raw, $m)) {
            return rawurldecode($m[1]);
        }

        return $raw;
    }

    public static function find(string $raw): ?Device
    {
        $code = mb_strtolower(self::extractCode($raw));

        return $code === '' ? null : Device::query()->with(['type:id,name', 'school:id,name'])->whereRaw('lower(asset_code) = ?', [$code])->first();
    }

    /** Tingkat akses peran terhadap perangkat ini: `full`, `handover`, `brief`, atau null (tidak berhak → 404). */
    public static function level(User $viewer, Device $device): ?string
    {
        return match ($viewer->role) {
            Role::Owner, Role::Admin, Role::Teknisi => 'full',
            Role::Kurir => 'handover',
            Role::Tentor => in_array($device->school_id, TutorDevices::schoolIdsFor($viewer), true) ? 'brief' : null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function for(User $viewer, Device $device, string $level): array
    {
        $open = DeviceIssueReport::query()->with(['category:id,name', 'ticket:id,device_issue_report_id,number,status'])
            ->where('device_id', $device->id)->whereIn('status', [IssueReportStatus::Submitted, IssueReportStatus::Confirmed])
            ->orderByDesc('reported_at')->get();

        $profile = [
            'device' => $device,
            'level' => $level,
            'location' => $device->locationLabel(),
            'open_issues' => $open->map(fn (DeviceIssueReport $r) => [
                'number' => $r->number, 'category' => $r->category?->name, 'status' => $r->status->label(), 'at' => $r->reported_at,
                'description' => $r->description,
                'ticket' => $level === 'full' && $r->ticket ? ['number' => $r->ticket->number, 'status' => $r->ticket->status->label()] : null,
            ])->all(),
            'history' => [],
        ];

        if ($level !== 'brief') {
            $profile['history'] = self::history($device, $level)->all();
        }

        return $profile;
    }

    /**
     * Riwayat transaksi perangkat, terbaru di atas. Tiap baris: waktu, jenis, judul, keterangan, nada.
     *
     * @return Collection<int, array{at: Carbon|null, kind: string, title: string, detail: string, tone: string}>
     */
    private static function history(Device $device, string $level): Collection
    {
        $rows = collect();

        $units = DistributionAssignmentUnit::query()->with(['assignment:id,number,kind,school_id,courier_id', 'assignment.school:id,name', 'assignment.courier:id,name'])
            ->where('device_id', $device->id)->get();
        foreach ($units as $u) {
            $a = $u->assignment;
            $who = $a?->courier?->name ?? 'Kurir';
            $kind = $a?->kind?->label() ?? 'Distribusi';
            $school = $a?->school?->name ?? '—';
            $base = "{$kind} {$a?->number} · {$school} · {$who}";
            $at = $u->scanned_at ?? $u->not_found_at ?? $u->removed_at ?? $u->created_at;
            [$title, $tone] = match ($u->status->value) {
                'scanned' => ["Serah terima dipindai ({$kind})", 'success'],
                'rejected' => ['Ditolak saat pemindaian', 'danger'],
                'not_found' => ['Unit tidak ditemukan', 'danger'],
                'removed' => ['Dikeluarkan dari tugas', 'neutral'],
                default => ["Masuk daftar tugas ({$kind})", 'info'],
            };
            if ($u->check_note) {
                $base .= ' · '.$u->check_note;
            }
            $rows->push(['at' => $at, 'kind' => 'handover', 'title' => $title, 'detail' => $base, 'tone' => $tone]);
        }

        $reports = DeviceIssueReport::query()->with(['category:id,name', 'reporter:id,name,role', 'ticket', 'events.user:id,name'])
            ->where('device_id', $device->id)->get();
        foreach ($reports as $r) {
            $by = $r->reporter ? $r->reporter->name.' ('.$r->reporter->role->label().')' : 'Pelapor';
            $rows->push(['at' => $r->reported_at, 'kind' => 'issue', 'title' => 'Kerusakan dilaporkan: '.($r->category?->name ?? 'Kendala'),
                'detail' => "{$r->number} · {$by} · {$r->description}", 'tone' => 'warning']);
            foreach ($r->events as $e) {
                if ($e->event === 'reported') {
                    continue;
                }
                $label = match ($e->event) {
                    'confirmed' => 'Kerusakan dikonfirmasi, masuk perbaikan',
                    'rejected' => 'Laporan ditolak',
                    'closed' => 'Laporan ditutup',
                    'unrepairable' => 'Dinyatakan tidak dapat diperbaiki',
                    default => 'Laporan: '.$e->event,
                };
                $rows->push(['at' => $e->occurred_at, 'kind' => 'issue', 'title' => $label, 'detail' => $r->number.($e->note ? ' · '.$e->note : ''),
                    'tone' => in_array($e->event, ['rejected', 'unrepairable'], true) ? 'danger' : 'info']);
            }
            if ($level === 'full' && $r->ticket) {
                $t = $r->ticket;
                $rows->push(['at' => $t->decided_at ?? $t->proposed_at ?? $t->updated_at, 'kind' => 'repair',
                    'title' => 'Tiket perbaikan '.$t->number.': '.$t->status->label(),
                    'detail' => $t->technician_note ?: 'Belum ada catatan teknisi.',
                    'tone' => match ($t->status) {
                        RepairTicketStatus::Repaired => 'success',
                        RepairTicketStatus::Unrepairable => 'danger',
                        default => 'warning',
                    }]);
            }
        }

        $rows->push(['at' => $device->created_at, 'kind' => 'asset', 'title' => 'Aset terdaftar', 'detail' => $device->asset_code.' · '.$device->brand.' '.$device->model_name, 'tone' => 'neutral']);

        return $rows->sortByDesc(fn ($r) => $r['at']?->getTimestamp() ?? 0)->values();
    }
}
