@php
    use App\Domain\Honorarium\HonorRates;
    use App\Enums\HonorComponentStatus;
    use App\Enums\RateType;
    use App\Models\HonorComponentRate;
    use App\Models\TransportTierSet;
    use App\Support\Format;
@endphp
<x-layouts.admin title="Komponen Honorarium">
    @include('admin.partials.settings-nav')
    <x-admin.table :heads="['Komponen', 'Besaran', 'Jadwal', '']">
        @foreach ($components as $honor)
            @php
                $tiered = $honor->rate_type === RateType::DistanceTiers;
                [$now, $next] = $tiered ? TransportTierSet::currentAndScheduled($honor->tierSets, today()) : HonorComponentRate::currentAndScheduled($honor->rates, today());
                $inactive = $honor->statusOn(today()) === HonorComponentStatus::Inactive;
            @endphp
            <tr class="align-top">
                <x-admin.td label="Komponen" strong>
                    <span @class(['text-muted' => $inactive])>{{ $honor->name }}</span>
                    <span class="block text-[13px] font-normal text-muted">{{ $honor->basis->label() }}</span>
                </x-admin.td>
                <x-admin.td label="Besaran" class="tabular-nums">
                    @if ($tiered){{ $now ? HonorRates::summarizeTiers($now->tiers) : 'Belum ada tingkatan' }}@else{{ $now ? Format::rupiah($now->amount) : 'Belum ada besaran' }}@endif
                    @if ($now)<span class="block text-[13px] text-muted">berlaku sejak {{ Format::date($now->effective_from, short: true) }}</span>@endif
                </x-admin.td>
                <x-admin.td label="Jadwal">
                    @if ($inactive)<x-admin.status>Nonaktif</x-admin.status>@endif
                    @if ($next)<x-admin.status tone="info" class="tabular-nums">Berubah {{ Format::date($next->effective_from, short: true) }}</x-admin.status>@endif
                    @if (! $inactive && ! $next)—@endif
                </x-admin.td>
                <x-admin.td label="" :actions="true"><x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.pengaturan.komponen.show', $honor)">Riwayat</x-admin.button></x-admin.td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>
