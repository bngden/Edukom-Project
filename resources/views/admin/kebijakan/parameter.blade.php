@php
    use App\Domain\Policy\ParameterCatalog;
    use App\Models\PolicyParameterVersion;
    use App\Support\Format;
@endphp
<x-layouts.admin title="Parameter Kebijakan">
    @include('admin.partials.settings-nav')
    <div class="flex flex-col gap-6">
        @foreach ($groups as $group => $parameters)
            <x-admin.table :title="$group" :heads="['Parameter', 'Nilai', 'Jadwal', '']">
                @foreach ($parameters as $parameter)
                    @php([$current, $scheduled] = PolicyParameterVersion::currentAndScheduled($parameter->versions, today()))
                    <tr class="align-top">
                        <x-admin.td label="Parameter" strong>
                            {{ $parameter->label }}
                            @if ($parameter->description)<span class="block text-[13px] font-normal text-muted">{{ $parameter->description }}</span>@endif
                        </x-admin.td>
                        <x-admin.td label="Nilai" class="tabular-nums">
                            @if ($current)
                                {{ ParameterCatalog::display($parameter->key, $current->value) }}
                                <span class="block text-[13px] text-muted">berlaku sejak {{ Format::date($current->effective_from, short: true) }}</span>
                            @else
                                <x-admin.status tone="warning">Belum dikonfigurasi</x-admin.status>
                            @endif
                        </x-admin.td>
                        <x-admin.td label="Jadwal">
                            @if ($scheduled)<x-admin.status tone="info" class="tabular-nums">Berubah {{ Format::date($scheduled->effective_from, short: true) }}</x-admin.status>@else—@endif
                        </x-admin.td>
                        <x-admin.td label="" :actions="true"><x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.pengaturan.parameter.show', $parameter)">Riwayat</x-admin.button></x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endforeach
    </div>
</x-layouts.admin>
