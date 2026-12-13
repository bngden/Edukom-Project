@php
    use App\Domain\Policy\ParameterCatalog;
    use App\Models\PolicyParameterVersion;
    use App\Support\Format;
@endphp
<x-layouts.admin title="Parameter Kebijakan">
    <nav aria-label="Bagian pengaturan" class="mb-5 flex flex-wrap gap-2">
        <a class="btn btn-secondary" href="{{ route('admin.pengaturan') }}">Daftar rujukan perangkat</a>
        <a class="btn btn-secondary" href="{{ route('admin.pengaturan.komponen') }}">Komponen honorarium</a>
        <a class="btn btn-secondary" href="{{ route('admin.pengaturan.parameter') }}">Parameter kebijakan</a>
    </nav>
    <x-alert tone="info" class="mb-5">Halaman ini hanya untuk dilihat. Komponen honorarium dan parameter kebijakan hanya dapat diubah oleh Owner.</x-alert>
    <div class="flex flex-col gap-8">
        @foreach ($groups as $group => $parameters)
            <section aria-labelledby="g-{{ \Illuminate\Support\Str::slug($group) }}">
                <h2 id="g-{{ \Illuminate\Support\Str::slug($group) }}" class="text-[16px] font-semibold">{{ $group }}</h2>
                <ul class="mt-3 divide-y divide-line rounded-card border border-line">
                    @foreach ($parameters as $parameter)
                        @php([$current, $scheduled] = PolicyParameterVersion::currentAndScheduled($parameter->versions, today()))
                        <li class="flex flex-wrap items-center gap-x-6 gap-y-1 px-5 py-3.5">
                            <span class="min-w-0 flex-1"><span class="block font-medium">{{ $parameter->label }}</span>@if ($parameter->description)<span class="block text-caption text-muted">{{ $parameter->description }}</span>@endif</span>
                            <span>
                                @if ($current)
                                    {{ ParameterCatalog::display($parameter->key, $current->value) }}
                                    <span class="block text-caption text-muted">berlaku sejak {{ Format::date($current->effective_from, short: true) }}</span>
                                @else
                                    <x-chip tone="warning">Belum dikonfigurasi</x-chip>
                                @endif
                            </span>
                            @if ($scheduled)<x-chip tone="info">Berubah {{ Format::date($scheduled->effective_from, short: true) }}</x-chip>@endif
                            <a class="underline" href="{{ route('admin.pengaturan.parameter.show', $parameter) }}">Riwayat</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-layouts.admin>
