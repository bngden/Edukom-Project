@php
    use App\Domain\Policy\ParameterCatalog;
    use App\Models\PolicyParameterVersion;
    use App\Support\Format;

    [$current, $scheduled] = PolicyParameterVersion::currentAndScheduled($parameter->versions, today());
@endphp
<x-layouts.admin title="Parameter Kebijakan">
    <a class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline" href="{{ route('admin.pengaturan.parameter') }}">&larr; Semua parameter</a>
    <h2 class="mt-3 text-[20px] font-semibold">{{ $parameter->label }}</h2>
    <p class="text-muted">{{ $parameter->group->label() }}</p>
    @if ($parameter->description)<p class="mt-2">{{ $parameter->description }}</p>@endif
    <p class="mt-3 text-[20px] font-semibold tabular-nums">
        @if ($current){{ ParameterCatalog::display($parameter->key, $current->value) }} <span class="text-[13px] font-normal text-muted">berlaku sejak {{ Format::date($current->effective_from, short: true) }}</span>@else<x-admin.status tone="warning">Belum dikonfigurasi</x-admin.status>@endif
    </p>
    @if ($scheduled)<x-admin.alert tone="info" class="mt-3">Akan berubah menjadi {{ ParameterCatalog::display($parameter->key, $scheduled->value) }} mulai {{ Format::date($scheduled->effective_from, short: true) }}.</x-admin.alert>@endif
    <h3 class="mt-8 text-[16px] font-semibold">Riwayat perubahan</h3>
    @include('owner._version-history', ['versions' => $parameter->versions, 'display' => fn ($v) => ParameterCatalog::display($parameter->key, $v->value), 'empty' => 'Belum ada nilai yang ditetapkan.'])
</x-layouts.admin>
