@php
    $nowHm = now()->format('H:i');
    $next = collect($home['today'])->first(fn ($m) => $m['ends_at'] >= $nowHm);
    $pendingTotal = collect($home['pending'])->sum('count');
    $menu = [
        ['Honorarium', 'tentor.honorarium', 'account_balance_wallet', 'bg-royal-50 text-royal'],
        ['Laporan', $home['today'] !== [] ? ['tentor.jadwal.laporan', $home['today'][0]['id']] : 'tentor.jadwal', 'description', 'bg-[#ffede8] text-jingga'],
        ['Dokumen', 'tentor.dokumen', 'folder', 'bg-[#e6f4f1] text-[#0f766e]'],
        ['Rekap', 'tentor.rekap', 'bar_chart', 'bg-[#f3eeff] text-[#6d28d9]'],
        ['Kurikulum', 'tentor.kurikulum', 'menu_book', 'bg-[#fef3c7] text-[#b45309]'],
        ['Kendala', 'tentor.kendala', 'build', 'bg-[#fee2e2] text-[#dc2626]'],
    ];
    $pendingIcon = ['notifications' => ['notifications', 'text-jingga', 'bg-jingga text-ink'], 'substitute_requests' => ['swap_horiz', 'text-royal', 'bg-royal-50 text-royal']];
    $pendingRoute = fn ($p) => $p['route'] ?: ($p['key'] === 'substitute_requests' ? 'tentor.permintaan-pengganti' : null);
    $eyebrow = $tutor->code.' · Tentor · '.now()->translatedFormat('l, j F Y');
    $h2 = 'text-[18px] leading-6 font-extrabold tracking-tight';
@endphp
<x-layouts.tentor title="Beranda" active="beranda" :heading="'Halo, '.$tutor->name" :eyebrow="$eyebrow">
    <div class="flex flex-col gap-4 md:grid md:grid-cols-12 md:items-start md:gap-6">
        {{-- Kolom kiri desktop; di HP pembungkus ini "contents" sehingga urutan mengikuti order-* --}}
        <div class="contents md:col-span-8 md:flex md:flex-col md:gap-4">
            <section aria-label="Sesi mengajar berikutnya" class="pixel-grid relative order-1 overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
                <div class="absolute top-3 right-3 grid grid-cols-2 gap-1 md:top-4 md:right-4" aria-hidden="true">
                    <span class="pixel-float size-1.5 rounded-[2px] bg-jingga"></span>
                    <span class="size-1.5 rounded-[2px] bg-white/25"></span>
                    <span class="size-1.5 rounded-[2px] bg-white/25"></span>
                    <span class="pixel-pulse size-1.5 rounded-[2px] bg-jingga"></span>
                </div>
                @if ($next)
                    {{-- HP --}}
                    <div class="relative flex items-stretch justify-between gap-3 md:hidden">
                        <div class="flex min-w-0 flex-col justify-between gap-2">
                            <div class="flex flex-col items-start gap-1">
                                <span class="rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] leading-[14px] font-semibold tracking-wider text-ink uppercase">Sesi berikutnya</span>
                                <p class="text-[18px] leading-6 font-extrabold tracking-tight text-balance">{{ $next['school'] }}</p>
                                <p class="text-[12px] leading-4 text-white/90">{{ $next['group'] }} · {{ $next['program'] }}</p>
                            </div>
                            @if ($next['co_tutors'] > 0)<p class="inline-flex items-center gap-1 pt-1 text-[12px] font-medium text-white/90"><x-icon name="group" class="size-[15px]" />Bersama {{ $next['co_tutors'] }} tentor lain</p>@endif
                        </div>
                        <div class="flex shrink-0 flex-col items-end justify-between gap-3 pt-2 text-right">
                            <div class="flex flex-col items-end leading-none">
                                <span class="mb-1 text-[11px] font-medium tracking-wider text-white/75 uppercase">Mulai / selesai</span>
                                <span class="text-[28px] leading-8 font-extrabold tracking-tight tabular-nums">{{ $next['starts_at'] }}</span>
                                <span class="mt-0.5 text-[18px] leading-6 font-extrabold text-white/80 tabular-nums">{{ $next['ends_at'] }}</span>
                            </div>
                            <a href="{{ route('tentor.presensi') }}" class="rounded-full bg-jingga px-4 py-2 text-[12px] font-semibold text-ink transition-all duration-150 hover:brightness-105 active:scale-[0.97]">Presensi</a>
                        </div>
                    </div>
                    {{-- Desktop --}}
                    <div class="relative hidden items-center justify-between gap-6 md:flex">
                        <div class="flex min-w-0 flex-col items-start gap-1">
                            <span class="mb-1 rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] leading-[14px] font-semibold tracking-wider text-ink uppercase">Sesi berikutnya</span>
                            <p class="text-[22px] leading-7 font-extrabold tracking-tight">{{ $next['school'] }}</p>
                            <p class="text-[14px] leading-5 text-white/90">{{ $next['group'] }} · {{ $next['program'] }}@if ($next['co_tutors'] > 0) · Bersama {{ $next['co_tutors'] }} tentor lain @endif</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-4">
                            <div class="flex flex-col items-end">
                                <span class="text-[11px] font-medium tracking-wider text-white/75 uppercase">Jadwal sesi</span>
                                <div class="flex items-center gap-2 text-[28px] leading-8 font-extrabold tracking-tight tabular-nums"><span>{{ $next['starts_at'] }}</span><x-icon name="arrow_forward" class="size-[22px] text-jingga" /><span>{{ $next['ends_at'] }}</span></div>
                            </div>
                            <a href="{{ route('tentor.presensi') }}" class="rounded-full bg-jingga px-6 py-3 text-[14px] leading-5 font-semibold text-ink transition-all duration-150 hover:brightness-105 active:scale-[0.97]">Presensi masuk</a>
                        </div>
                    </div>
                @else
                    <div class="relative">
                        <span class="rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] leading-[14px] font-semibold tracking-wider text-ink uppercase">Sesi berikutnya</span>
                        <p class="mt-2 text-[18px] leading-6 font-extrabold tracking-tight md:text-[22px] md:leading-7">Tidak ada sesi lagi hari ini</p>
                        <p class="mt-1 text-[12px] text-white/90 md:text-[14px]">{{ now()->translatedFormat('l, j F Y') }}</p>
                    </div>
                @endif
            </section>

            <section aria-label="Ringkasan" class="order-2 overflow-hidden rounded-card border border-line bg-white">
                <div class="grid grid-cols-2 md:grid-cols-4 [&>*]:border-line [&>*:nth-child(-n+2)]:border-b [&>*:nth-child(odd)]:border-r md:[&>*]:border-r-0 md:[&>*]:border-b-0 md:[&>*+*]:border-l">
                    <p class="flex items-center gap-2 p-3 text-[14px] leading-5 font-semibold"><x-icon name="calendar_today" class="size-5 shrink-0 text-royal" />{{ now()->translatedFormat('j M Y') }}</p>
                    <p class="flex items-center gap-2 p-3 text-[14px] leading-5 font-semibold tabular-nums"><x-icon name="schedule" class="size-5 shrink-0 text-jingga" />{{ count($home['today']) }} Sesi hari ini</p>
                    <p class="flex items-center gap-2 p-3 text-[14px] leading-5 font-semibold tabular-nums"><x-icon name="assignment" class="size-5 shrink-0 text-royal" />{{ $pendingTotal }} Pekerjaan tertunda</p>
                    <p class="flex items-center gap-2 p-3 text-[14px] leading-5 font-semibold tabular-nums"><x-icon name="check_circle" class="size-5 shrink-0 text-success" />{{ auth()->user()->unreadNotifications()->count() }} Notifikasi baru</p>
                </div>
            </section>

            <section aria-label="Pertemuan hari ini" class="order-5 flex flex-col gap-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>
                        <h2 class="{{ $h2 }}"><span class="md:hidden">{{ now()->translatedFormat('l, j F') }}</span><span class="hidden md:inline">Pertemuan hari ini</span></h2>
                    </div>
                    <a href="{{ route('tentor.jadwal') }}" aria-label="Lihat semua jadwal" class="group inline-flex size-8 items-center justify-center rounded-full bg-jingga text-ink transition-all duration-150 hover:brightness-105 active:scale-95 md:hidden"><x-icon name="arrow_forward" class="size-[18px] transition-transform duration-200 group-hover:translate-x-0.5" /></a>
                    <span class="hidden text-[12px] font-medium text-muted md:inline">{{ now()->translatedFormat('l, j F Y') }}</span>
                </div>
                @if ($home['today'] === [])
                    <p class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Tidak ada Pertemuan hari ini.</p>
                @else
                    <ul class="stagger divide-y divide-line rounded-card border border-line bg-white">
                        @foreach ($home['today'] as $m)
                            @php($isNext = $next && $next['id'] === $m['id'])
                            <li>
                                <a href="{{ route('tentor.jadwal.show', $m['id']) }}" class="group flex items-center justify-between gap-3 px-4 py-3 transition-colors duration-150 hover:bg-surface md:gap-4">
                                    <div class="flex min-w-0 items-center gap-4">
                                        <span class="hidden shrink-0 rounded-[12px] px-3 py-1 text-[14px] leading-5 font-semibold tabular-nums md:block {{ $isNext ? 'bg-royal-50 text-royal' : 'border border-line bg-surface text-ink' }}">{{ $m['starts_at'] }} – {{ $m['ends_at'] }}</span>
                                        <div class="flex min-w-0 flex-col gap-0.5">
                                            <span class="flex items-center gap-2"><span class="text-[14px] leading-5 font-semibold md:text-[16px] md:leading-[22px]">{{ $m['school'] }}</span>@if ($isNext)<span class="rounded-[2px] bg-[#ffede8] px-1.5 py-0.5 text-[11px] leading-[14px] font-semibold text-[#a93705] md:hidden">Berikutnya</span>@endif</span>
                                            <span class="text-[12px] leading-4 text-muted">{{ $m['group'] }} · {{ $m['program'] }}@if ($m['co_tutors'] > 0)<span class="hidden md:inline"> · Bersama {{ $m['co_tutors'] }} tentor lain</span>@endif</span>
                                        </div>
                                    </div>
                                    <span class="shrink-0 text-[12px] leading-4 tabular-nums md:hidden {{ $isNext ? 'font-semibold text-royal' : 'font-medium text-muted' }}">{{ $m['starts_at'] }} – {{ $m['ends_at'] }}</span>
                                    <span class="hidden shrink-0 items-center gap-3 md:flex">
                                        <span class="rounded-[2px] px-2 py-1 text-[11px] leading-[14px] font-medium {{ $isNext ? 'bg-[#ffede8] text-[#a93705]' : 'bg-royal-50 text-royal' }}">{{ $isNext ? 'Berikutnya' : 'Terjadwal' }}</span>
                                        <span class="inline-flex size-8 items-center justify-center rounded-full border border-line bg-surface transition-colors duration-150 group-hover:bg-royal-50"><x-icon name="arrow_forward" class="size-[18px]" /></span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Kolom kanan desktop --}}
        <div class="contents md:col-span-4 md:flex md:flex-col md:gap-4">
            <nav aria-label="Menu cepat" class="order-3 md:flex md:flex-col md:gap-3 md:rounded-card md:border md:border-line md:bg-white md:p-4">
                <div class="hidden items-center justify-between md:flex"><h2 class="text-[16px] leading-[22px] font-semibold">Menu cepat</h2><span class="size-1.5 rounded-[2px] bg-jingga" aria-hidden="true"></span></div>
                <div class="stagger grid grid-cols-3 items-stretch gap-3">
                    @foreach ($menu as [$label, $target, $icon, $tint])
                        @php($href = is_array($target) ? (Route::has($target[0]) ? route($target[0], $target[1]) : null) : (Route::has($target) ? route($target) : null))
                        @if ($href)
                            <a href="{{ $href }}" class="card-lift group flex h-full flex-col items-center justify-center gap-2 rounded-card border border-line bg-white p-3 text-center text-[12px] leading-4 font-medium md:rounded-[12px] md:bg-surface md:px-1 md:py-3">
                                <span class="tile flex size-12 items-center justify-center rounded-[12px] {{ $tint }}"><x-icon :name="$icon" class="size-6" /></span>{{ $label }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </nav>

            <section aria-label="Pekerjaan tertunda" class="order-4 overflow-hidden rounded-card border border-line bg-white">
                <div class="hidden items-center justify-between border-b border-line px-4 py-3 md:flex"><h2 class="text-[16px] leading-[22px] font-semibold">Pekerjaan tertunda</h2><span class="text-[11px] font-medium text-muted tabular-nums">{{ $pendingTotal }} total</span></div>
                @if ($home['pending'] === [])
                    <p class="px-4 py-5 text-center text-muted">Tidak ada pekerjaan tertunda.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($home['pending'] as $p)
                            @php([$pi, $pc, $pb] = $pendingIcon[$p['key']] ?? ['assignment', 'text-royal', 'bg-royal-50 text-royal'])
                            @php($pr = $pendingRoute($p))
                            <li>
                                @if ($pr && Route::has($pr))<a href="{{ route($pr) }}" class="flex items-center justify-between gap-3 px-4 py-3 transition-colors duration-150 hover:bg-surface">@else<div class="flex items-center justify-between gap-3 px-4 py-3">@endif
                                    <span class="flex min-w-0 items-center gap-3"><x-icon :name="$pi" class="size-5 shrink-0 {{ $pc }}" /><span class="text-[14px] leading-5 font-semibold">{{ $p['label'] }}</span></span>
                                    <span class="inline-flex h-6 min-w-6 shrink-0 items-center justify-center rounded-full px-2 text-[12px] font-semibold tabular-nums {{ $pb }}">{{ $p['count'] }}</span>
                                @if ($pr && Route::has($pr))</a>@else</div>@endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.tentor>
