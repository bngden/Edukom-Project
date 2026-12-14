<?php

namespace App\Domain\Owner;

use App\Domain\Audit\Audit;
use App\Domain\Policy\PolicyParameters;
use App\Enums\DeviceStatus;
use App\Enums\IssueReportStatus;
use App\Enums\ProcurementStatus;
use App\Enums\RepairTicketStatus;
use App\Exceptions\ApiException;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DistributionAssignmentUnit;
use App\Models\ProcurementRequest;
use App\Models\RepairTicket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard aset dan perangkat Owner (OW-11). Hanya membaca dan mengekspor.
 */
class AssetDashboard
{
    /** @return array<string, mixed> */
    public static function summary(): array
    {
        $byStatus = Device::query()->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');
        $byType = Device::query()->join('device_reference_items as t', 't.id', '=', 'devices.device_type_id')
            ->select('t.name', DB::raw('count(*) as n'))->groupBy('t.name')->orderBy('t.name')->pluck('n', 'name');
        $byLocation = Device::query()->leftJoin('schools as s', 's.id', '=', 'devices.school_id')
            ->select(DB::raw("coalesce(s.name, 'Kantor Edukom') as place"), DB::raw('count(*) as n'))->groupBy('place')->orderByRaw("place = 'Kantor Edukom' desc")->orderBy('place')->pluck('n', 'place');

        $openReports = DeviceIssueReport::query()->where('status', IssueReportStatus::Submitted)->count();
        $openTickets = RepairTicket::query()->whereIn('status', [RepairTicketStatus::Open, RepairTicketStatus::InProgress, RepairTicketStatus::UnrepairableProposed])->count();

        $submitted = ProcurementRequest::query()->where('status', ProcurementStatus::Submitted)->count();
        $approved = ProcurementRequest::query()->where('status', ProcurementStatus::Approved)->with('items')->get();
        $received = Device::query()->whereNotNull('procurement_request_item_id')->select('procurement_request_item_id', DB::raw('count(*) as n'))->groupBy('procurement_request_item_id')->pluck('n', 'procurement_request_item_id');
        $incomplete = $approved->filter(fn ($r) => $r->items->contains(fn ($i) => (int) $i->approved_quantity > (int) ($received[$i->id] ?? 0)))->count();

        return [
            'fetched_at' => now(),
            'total' => (int) $byStatus->sum(),
            'by_status' => collect(DeviceStatus::cases())->mapWithKeys(fn ($s) => [$s->value => ['label' => $s->label(), 'count' => (int) ($byStatus[$s->value] ?? 0)]])->all(),
            'by_type' => $byType,
            'by_location' => $byLocation,
            'open_reports' => $openReports,
            'open_tickets' => $openTickets,
            'procurement' => ['submitted' => $submitted, 'incomplete' => $incomplete, 'budget' => (int) $approved->sum(fn ($r) => $r->items->sum('estimated_budget'))],
            'repairs' => RepairTicket::query()->with(['device:id,asset_code,device_type_id', 'device.type:id,name'])->whereIn('status', [RepairTicketStatus::Open, RepairTicketStatus::InProgress, RepairTicketStatus::UnrepairableProposed])->orderBy('id')->limit(20)->get(),
        ];
    }

    /** @param array{search?: ?string, device_type_id?: ?int, status?: ?string, location?: ?string} $filters */
    public static function devices(array $filters): Builder
    {
        $location = $filters['location'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        return Device::query()->with(['type:id,name', 'school:id,name'])
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('asset_code', 'like', "%{$search}%")->orWhere('serial_number', 'like', "%{$search}%")->orWhere('brand', 'like', "%{$search}%")->orWhere('model_name', 'like', "%{$search}%")))
            ->when(filled($filters['device_type_id'] ?? null), fn (Builder $q) => $q->where('device_type_id', $filters['device_type_id']))
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($location === 'office', fn (Builder $q) => $q->whereNull('school_id'))
            ->when(filled($location) && $location !== 'office', fn (Builder $q) => $q->where('school_id', (int) $location))
            ->orderBy('asset_code');
    }

    /**
     * Profil singkat dan riwayat pergerakan satu unit (AC-OW-11.4): pengantaran/penjemputan, Kurir, sekolah, waktu,
     * hasil pemeriksaan lokasi, laporan kendala, dan riwayat perbaikan.
     *
     * @return array<string, mixed>
     */
    public static function unit(Device $device): array
    {
        $device->loadMissing(['type:id,name', 'school:id,name']);

        $moves = DistributionAssignmentUnit::query()->where('device_id', $device->id)->with(['assignment.school:id,name', 'assignment.courier:id,name'])->orderBy('id')->get();
        $reports = DeviceIssueReport::query()->where('device_id', $device->id)->with(['category:id,name'])->orderBy('reported_at')->get();
        $tickets = RepairTicket::query()->where('device_id', $device->id)->orderBy('id')->get();

        return ['device' => $device, 'moves' => $moves, 'reports' => $reports, 'tickets' => $tickets];
    }

    /**
     * Ekspor daftar aset (CSV), dengan batas baris dan jejak audit seperti AD-35 (AC-OW-11.6).
     *
     * @return list<list<string|int>>
     */
    public static function export(array $filters, string $exporter): array
    {
        $devices = self::devices($filters)->get();
        $limit = app(PolicyParameters::class)->getOrNull('export_row_limit');
        if ($limit !== null && $devices->count() > (int) $limit) {
            throw ApiException::conflict("Hasil {$devices->count()} baris melebihi batas ekspor {$limit} baris. Persempit penyaring.", [], 'EXPORT_TOO_LARGE');
        }
        $out = [
            ['Daftar Aset dan Perangkat'],
            ['Penyaring', collect($filters)->filter(fn ($v) => filled($v))->map(fn ($v, $k) => "{$k}={$v}")->implode('; ') ?: 'Semua'],
            ['Diekspor oleh', $exporter],
            ['Waktu ekspor', now()->format('d/m/Y H:i')],
            [],
            ['Kode aset', 'Jenis', 'Merek', 'Model', 'Nomor seri', 'Kondisi', 'Status', 'Lokasi'],
        ];
        foreach ($devices as $d) {
            $out[] = [$d->asset_code, $d->type?->name ?? '', $d->brand ?? '', $d->model_name ?? '', $d->serial_number ?? '', $d->condition?->label() ?? '', $d->status->label(), $d->locationLabel()];
        }
        Audit::record('asset.exported', ['type' => 'device_list', 'label' => 'Daftar aset dan perangkat'], null, ['Baris' => $devices->count()]);

        return $out;
    }
}
