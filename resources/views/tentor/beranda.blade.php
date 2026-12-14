@php
    $nowHm = now()->format('H:i');
    $next = collect($home['today'])->first(fn ($m) => $m['ends_at'] >= $nowHm);
    $pendingTotal = collect($home['pending'])->sum('count');
    $menu = [
        ['Honorarium', 'tentor.honorarium', 'account_balance_wallet', 'bg-royal-50 text-royal'],
        ['Laporan', $home['today'] !== [] ? ['tentor.jadwal.laporan', $home['today'][0]['id']] : 'tentor.jadwal', 'description', 'bg-jingga-50 text-jingga-700'],
        ['Dokumen', 'tentor.dokumen', 'folder', 'bg-[#e6f4f1] text-[#0f766e]'],
        ['Rekap', 'tentor.rekap', 'bar_chart', 'bg-[#f3eeff] text-[#6d28d9]'],
        ['Kurikulum', 'tentor.kurikulum', 'menu_book', 'bg-[#fef3c7] text-[#b45309]'],
        ['Kendala', 'tentor.kendala', 'build', 'bg-[#fee2e2] text-[#dc2626]'],
    ];
@endphp
<x-layouts.tentor title="Beranda" active="beranda" :heading="'Halo, '.$tutor->name" :eyebrow="$tutor->code.' · Tentor'">
    <div class="md:grid md:grid-cols-12 md:items-start md:gap-6">
        <div class="flex flex-col gap-4 md:col-span-8">
            <section aria-label="Sesi mengajar berikutnya" class="pixel-grid relative overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
                <div class="absolute top-3 right-3 grid grid-cols-2 gap-1" aria-hidden="true">
                    <span class="pixel-float size-1.5 rounded-[2px] bg-jingga"></span>
                    <span class="size-1.5 rounded-[2px] bg-white/25"></span>
                    <span class="size-1.5 rounded-[2px] bg-white/25"></span>
                    <span class="pixel-pulse size-1.5 rounded-[2px] bg-jingga"></span>
                </div>
                @if ($next)
                    <div class="relative flex items-stretch justify-between gap-3">
                        <div class="flex min-w-0 flex-col justify-between gap-2">
                            <div class="flex flex-col items-start gap-1">
                                <span class="rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] font-semibold tracking-wider text-ink uppercase">Sesi berikutnya</span>
                                <p class="text-[18px] leading-6 font-extrabold tracking-tight text-balance">{{ $next['school'] }}</p>
                                <p class="text-[12px] text-white/90">{{ $next['group'] }} · {{ $next['program'] }}</p>
                            </div>
                            @if ($next['co_tutors'] > 0)<p class="inline-flex items-center gap-1 text-[12px] font-medium text-white/90"><x-icon name="group" class="size-4" />Bersama {{ $next['co_tutors'] }} tentor lain</p>@endif
                        </div>
                        <div class="flex shrink-0 flex-col items-end justify-between gap-3 text-right">
                            <div class="flex flex-col items-end leading-none">
                                <span class="mb-1 text-[11px] font-medium tracking-wider text-white/75 uppercase">Mulai / selesai</span>
                                <span class="text-[28px] font-extrabold tracking-tight tabular-nums">{{ $next['starts_at'] }}</span>
                                <span class="mt-0.5 text-[18px] font-extrabold text-white/80 tabular-nums">{{ $next['ends_at'] }}</span>
                            </div>
                            @if (Route::has('tentor.presensi'))<a href="{{ route('tentor.presensi') }}" class="rounded-full bg-jingga px-4 py-2 text-[12px] font-semibold text-ink transition-all duration-150 hover:brightness-105 active:scale-[0.97]">Presensi</a>@endif
                        </div>
                    </div>
                @else
                    <div class="relative">
                        <span class="rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] font-semibold tracking-wider text-ink uppercase">Sesi berikutnya</span>
                        <p class="mt-2 text-[18px] leading-6 font-extrabold tracking-tight">Tidak ada sesi lagi hari ini</p>
                        <p class="mt-1 text-[12px] text-white/90">{{ now()->translatedFormat('l, j F Y') }}</p>
                    </div>
                @endif
            </section>

            <section aria-label="Ringkasan" class="overflow-hidden rounded-card border border-line bg-white">
                <div class="grid grid-cols-2 [&>*]:border-line [&>*:nth-child(-n+2)]:border-b [&>*:nth-child(odd)]:border-r">
                    <p class="flex items-center gap-2 p-3 text-[14px] font-semibold"><x-icon name="calendar_today" class="size-5 text-royal" />{{ now()->translatedFormat('j M Y') }}</p>
                    <p class="flex items-center gap-2 p-3 text-[14px] font-semibold tabular-nums"><x-icon name="schedule" class="size-5 text-jingga" />{{ count($home['today']) }} Sesi hari ini</p>
                    <p class="flex items-center gap-2 p-3 text-[14px] font-semibold tabular-nums"><x-icon name="assignment" class="size-5 text-royal" />{{ $pendingTotal }} Pekerjaan tertunda</p>
                    <p class="flex items-center gap-2 p-3 text-[14px] font-semibold tabular-nums"><x-icon name="notifications" class="size-5 text-success" />{{ auth()->user()->unreadNotifications()->count() }} Notifikasi baru</p>
                </div>
            </section>

            <nav aria-label="Menu cepat" class="stagger grid grid-cols-3 gap-3">
                @foreach ($menu as [$label, $target, $icon, $tint])
                    @php($href = is_array($target) ? (Route::has($target[0]) ? route($target[0], $target[1]) : null) : (Route::has($target) ? route($target) : null))
                    @if ($href)
                        <a href="{{ $href }}" class="card-lift group flex flex-col items-center justify-center gap-2 rounded-card border border-line bg-white p-3 text-center text-[12px] font-medium">
                            <span class="tile flex size-12 items-center justify-center rounded-[12px] {{ $tint }}"><x-icon :name="$icon" class="size-6" /></span>{{ $label }}
                        </a>
                    @endif
                @endforeach
            </nav>
        </div>

        <div class="mt-4 flex flex-col gap-6 md:col-span-4 md:mt-0">
            <section aria-labelledby="hari-ini">
                <h2 id="hari-ini" class="text-[16px] leading-6 font-semibold">Pertemuan hari ini</h2>
                @if ($home['today'] === [])
                    <p class="mt-2 rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Tidak ada Pertemuan hari ini.</p>
                @else
                    <ul class="stagger mt-2 flex flex-col gap-3">
                        @foreach ($home['today'] as $m)
                            <li class="rounded-card border border-line bg-white p-4">
                                <p class="text-[18px] leading-7 font-extrabold tracking-tight tabular-nums">{{ $m['starts_at'] }}–{{ $m['ends_at'] }}</p>
                                <p class="font-semibold">{{ $m['school'] }}</p>
                                <p class="text-muted">{{ $m['group'] }} · {{ $m['program'] }}@if ($m['co_tutors'] > 0) · bersama {{ $m['co_tutors'] }} tentor lain @endif</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="tertunda">
                <h2 id="tertunda" class="text-[16px] leading-6 font-semibold">Pekerjaan tertunda</h2>
                @if ($home['pending'] === [])
                    <p class="mt-2 rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Tidak ada pekerjaan tertunda.</p>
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
        </div>
    </div>
</x-layouts.tentor>
