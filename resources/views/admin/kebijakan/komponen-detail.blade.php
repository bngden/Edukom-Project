@php
    use App\Domain\Honorarium\HonorRates;
    use App\Enums\RateType;
    use App\Models\HonorComponentRate;
    use App\Models\TransportTierSet;
    use App\Support\Format;

    $tiered = $honor->rate_type === RateType::DistanceTiers;
    $versions = $tiered ? $honor->tierSets : $honor->rates;
    [$current, $scheduled] = ($tiered ? TransportTierSet::class : HonorComponentRate::class)::currentAndScheduled($versions, today());
    $display = fn ($v) => $tiered ? HonorRates::summarizeTiers($v->tiers) : Format::rupiah($v->amount);
@endphp
<x-layouts.admin title="Komponen Honorarium">
    <a class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline" href="{{ route('admin.pengaturan.komponen') }}">&larr; Semua komponen</a>
    <h2 class="mt-3 text-[20px] font-semibold">{{ $honor->name }}</h2>
    <p class="text-muted">{{ $honor->basis->label() }}</p>
    @if ($honor->description)<p class="mt-2">{{ $honor->description }}</p>@endif
    @if ($honor->deactivated_from)<x-admin.status tone="warning" class="mt-2 block">Nonaktif mulai {{ Format::date($honor->deactivated_from, short: true) }}</x-admin.status>@endif
    <p class="mt-3 text-[20px] font-semibold tabular-nums">
        @if ($current){{ $display($current) }} <span class="text-[13px] font-normal text-muted">berlaku sejak {{ Format::date($current->effective_from, short: true) }}</span>@else<x-admin.status tone="warning">Belum ada besaran</x-admin.status>@endif
    </p>
    @if ($scheduled)<x-admin.alert tone="info" class="mt-3">Akan berubah menjadi {{ $display($scheduled) }} mulai {{ Format::date($scheduled->effective_from, short: true) }}.</x-admin.alert>@endif
    <h3 class="mt-8 text-[16px] font-semibold">Riwayat perubahan</h3>
    @include('owner._version-history', ['versions' => $versions, 'display' => $display, 'empty' => 'Belum ada besaran yang ditetapkan.'])
</x-layouts.admin>
