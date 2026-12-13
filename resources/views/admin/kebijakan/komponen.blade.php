@php
    use App\Domain\Honorarium\HonorRates;
    use App\Enums\HonorComponentStatus;
    use App\Enums\RateType;
    use App\Models\HonorComponentRate;
    use App\Models\TransportTierSet;
    use App\Support\Format;
@endphp
<x-layouts.admin title="Komponen Honorarium">
    <nav aria-label="Bagian pengaturan" class="mb-5 flex flex-wrap gap-2">
        <a class="btn btn-secondary" href="{{ route('admin.pengaturan') }}">Daftar rujukan perangkat</a>
        <a class="btn btn-secondary" href="{{ route('admin.pengaturan.komponen') }}">Komponen honorarium</a>
        <a class="btn btn-secondary" href="{{ route('admin.pengaturan.parameter') }}">Parameter kebijakan</a>
    </nav>
    <x-alert tone="info" class="mb-5">Halaman ini hanya untuk dilihat. Komponen honorarium dan parameter kebijakan hanya dapat diubah oleh Owner.</x-alert>
    <ul class="divide-y divide-line rounded-card border border-line">
        @foreach ($components as $honor)
            @php
                $tiered = $honor->rate_type === RateType::DistanceTiers;
                [$now, $next] = $tiered ? TransportTierSet::currentAndScheduled($honor->tierSets, today()) : HonorComponentRate::currentAndScheduled($honor->rates, today());
                $inactive = $honor->statusOn(today()) === HonorComponentStatus::Inactive;
            @endphp
            <li class="flex flex-wrap items-center gap-x-6 gap-y-1 px-5 py-4">
                <span class="min-w-0 flex-1"><span @class(['block font-medium', 'text-muted' => $inactive])>{{ $honor->name }}</span><span class="block text-caption text-muted">{{ $honor->basis->label() }}</span></span>
                <span>
                    @if ($tiered){{ $now ? HonorRates::summarizeTiers($now->tiers) : 'Belum ada tingkatan' }}@else{{ $now ? Format::rupiah($now->amount) : 'Belum ada besaran' }}@endif
                    @if ($now)<span class="block text-caption text-muted">berlaku sejak {{ Format::date($now->effective_from, short: true) }}</span>@endif
                </span>
                @if ($inactive)<x-chip>Nonaktif</x-chip>@endif
                @if ($next)<x-chip tone="info">Berubah {{ Format::date($next->effective_from, short: true) }}</x-chip>@endif
                <a class="underline" href="{{ route('admin.pengaturan.komponen.show', $honor) }}">Riwayat</a>
            </li>
        @endforeach
    </ul>
</x-layouts.admin>
