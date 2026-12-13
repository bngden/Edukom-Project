<x-layouts.tentor title="Beranda" active="beranda">
    <p class="text-muted">Halo, {{ $tutor->name }}.</p>

    <section aria-labelledby="hari-ini" class="mt-5">
        <h2 id="hari-ini" class="text-[16px] leading-6 font-semibold">Pertemuan hari ini</h2>
        @if ($home['today'] === [])
            <p class="mt-2 rounded-card border border-line px-4 py-6 text-center text-muted">Tidak ada Pertemuan hari ini.</p>
        @else
            <ul class="mt-2 flex flex-col gap-3">
                @foreach ($home['today'] as $m)
                    <li class="rounded-card border border-line bg-white p-4">
                        <p class="text-[18px] leading-7 font-semibold">{{ $m['starts_at'] }}–{{ $m['ends_at'] }}</p>
                        <p class="font-medium">{{ $m['school'] }}</p>
                        <p class="text-muted">{{ $m['group'] }} · {{ $m['program'] }}@if ($m['co_tutors'] > 0) · bersama {{ $m['co_tutors'] }} tentor lain @endif</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="tertunda" class="mt-8">
        <h2 id="tertunda" class="text-[16px] leading-6 font-semibold">Pekerjaan tertunda</h2>
        @if ($home['pending'] === [])
            <p class="mt-2 rounded-card border border-line px-4 py-6 text-center text-muted">Tidak ada pekerjaan tertunda.</p>
        @else
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($home['pending'] as $p)
                    <li class="flex items-center justify-between gap-3 px-4 py-3">
                        @if ($p['route'] && Route::has($p['route']))<a class="underline" href="{{ route($p['route']) }}">{{ $p['label'] }}</a>@else<span>{{ $p['label'] }}</span>@endif
                        <x-chip tone="warning">{{ $p['count'] }}</x-chip>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.tentor>
