@php
    $chips = [
        'Hari ini' => [today(), today()],
        'Pekan ini' => [today()->startOfWeek(), today()->endOfWeek()],
        'Bulan ini' => [today()->startOfMonth(), today()->endOfMonth()],
    ];
    $rangeLabel = $from->isSameDay($to) ? $from->translatedFormat('j M Y') : $from->translatedFormat('j').($from->month === $to->month ? '' : ' '.$from->translatedFormat('M')).' – '.$to->translatedFormat('j M Y');
    $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jum\'at', 6 => 'Sabtu'];
    $dot = fn ($label) => str_contains($label, 'Belum') ? 'bg-[#ffede8] text-[#a93705]' : (preg_match('/verifikasi|setuju|terima/i', $label) ? 'bg-[#e8f7f0] text-[#156e44]' : 'bg-royal-50 text-royal');
    $hm = fn ($t) => str_replace(':', '.', $t);
@endphp
<x-layouts.tentor title="Jadwal" active="jadwal" heading="Jadwal Mengajar" :eyebrow="'Tentor · '.$rangeLabel">
    <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-3">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0 flex-1 overflow-x-auto rounded-card border border-line bg-white px-1 pt-1" role="tablist" aria-label="Filter hari mengajar">
                    <div class="flex min-w-max items-center gap-1">
                        <button type="button" role="tab" aria-selected="true" data-day="all" class="day-tab -mb-px border-b-[3px] px-3 py-2 text-[14px] leading-5 font-semibold">Semua</button>
                        @foreach ($days as $n => $label)
                            <button type="button" role="tab" aria-selected="false" data-day="{{ $n }}" class="day-tab -mb-px border-b-[3px] px-3 py-2 text-[12px] leading-4 font-medium">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <button id="toggle-filter" type="button" aria-expanded="false" aria-controls="filter-panel" class="inline-flex shrink-0 items-center gap-1 rounded-full border border-line bg-white px-3 py-2 text-[12px] leading-4 font-medium tabular-nums transition-all duration-150 hover:bg-royal-50 active:scale-[0.97]"><x-icon name="tune" class="size-4 text-royal" /><span class="max-md:hidden">{{ $rangeLabel }}</span><span class="md:hidden">Rentang</span></button>
            </div>

            <div id="filter-panel" hidden class="anim-down flex flex-col gap-3 rounded-card border border-line bg-white p-3">
                <nav aria-label="Rentang cepat" class="flex flex-wrap gap-2">
                    @foreach ($chips as $label => [$a, $b])
                        @php($on = $from->toDateString() === $a->toDateString() && $to->toDateString() === $b->toDateString())
                        <a href="{{ route('tentor.jadwal', ['from' => $a->toDateString(), 'to' => $b->toDateString()]) }}" @if ($on) aria-current="true" @endif
                            class="tab-pill rounded-full border px-3.5 py-1.5 text-[12px] font-semibold {{ $on ? 'border-royal bg-royal text-white' : 'border-line bg-white text-muted hover:border-royal/40' }}">{{ $label }}</a>
                    @endforeach
                </nav>
                <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <label class="flex flex-1 flex-col gap-1"><span class="text-[11px] font-medium tracking-wide text-muted uppercase">Dari</span><input type="date" name="from" value="{{ $from->toDateString() }}" class="field min-h-11 text-base"></label>
                    <label class="flex flex-1 flex-col gap-1"><span class="text-[11px] font-medium tracking-wide text-muted uppercase">Sampai</span><input type="date" name="to" value="{{ $to->toDateString() }}" class="field min-h-11 text-base"></label>
                    <button type="submit" class="btn btn-primary min-h-11 rounded-full">Tampilkan</button>
                </form>
            </div>
        </div>

        <x-calendar.month id="kalender-tentor" :month="$calMonth" :events="$calEvents" :prev="$calLinks['prev']" :next="$calLinks['next']" :today="$calLinks['today']" />

        @forelse ($meetings as $date => $day)
            @php($carbon = \Carbon\Carbon::parse($date))
            <section class="flex flex-col gap-3" aria-labelledby="d-{{ $date }}" data-day-section="{{ $carbon->dayOfWeekIso }}">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="size-2 shrink-0 rounded-[2px] {{ $loop->even ? 'bg-jingga' : 'bg-royal' }}" aria-hidden="true"></span>
                        <h2 id="d-{{ $date }}" class="text-[18px] leading-6 font-extrabold tracking-tight">{{ $carbon->translatedFormat('l, d F Y') }}</h2>
                    </div>
                    <span class="text-[11px] font-medium text-muted tabular-nums md:text-[12px]">{{ count($day) }} Sesi</span>
                </div>
                <ul class="stagger grid items-stretch gap-3 md:grid-cols-2">
                    @foreach ($day as $m)
                        <li class="flex">
                            <a href="{{ route('tentor.jadwal.show', $m['id']) }}" class="card-lift group flex w-full flex-col justify-between gap-3 rounded-card border border-line bg-white p-4">
                                <div class="flex flex-col gap-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="flex flex-wrap items-center gap-1">
                                            <span class="rounded-full bg-royal-50 px-2 py-0.5 text-[11px] leading-[14px] font-medium tracking-[0.4px] text-royal uppercase">{{ $m['program'] }}</span>
                                            @if ($m['assessment_activities'])<span class="rounded-full border border-line bg-surface px-2 py-0.5 text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ count($m['assessment_activities']) }} Penilaian</span>@endif
                                        </span>
                                        <span class="rounded-full px-2 py-0.5 text-[11px] leading-[14px] font-medium {{ $dot($m['report_status_label']) }}">Laporan: {{ $m['report_status_label'] }}</span>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <h3 class="text-[16px] leading-[22px] font-semibold tracking-[-0.1px]">{{ $m['school']['name'] }}</h3>
                                        <p class="text-[12px] leading-4 font-medium tracking-[0.2px] text-muted uppercase">{{ $m['group'] }} · @if ($m['co_tutors'])Bersama {{ collect($m['co_tutors'])->pluck('name')->join(', ') }}@else Mandiri @endif</p>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between gap-3 rounded-[12px] bg-surface p-3">
                                    <span class="text-[18px] leading-6 font-extrabold tracking-tight tabular-nums">{{ $hm($m['starts_at']) }}</span>
                                    <span class="flex flex-1 items-center gap-2" aria-hidden="true"><span class="h-px flex-1 bg-line"></span><span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-royal text-white"><x-icon name="arrow_forward" class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" /></span><span class="h-px flex-1 bg-line"></span></span>
                                    <span class="text-[18px] leading-6 font-extrabold tracking-tight tabular-nums">{{ $hm($m['ends_at']) }}</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="rounded-card border border-line bg-white px-4 py-8 text-center text-muted">Tidak ada Pertemuan pada rentang ini.</p>
        @endforelse
        <p id="day-empty" hidden class="rounded-card border border-line bg-white px-4 py-8 text-center text-muted">Tidak ada Pertemuan pada hari ini dalam rentang tersebut.</p>

        @if ($periods)
            <section class="mt-2 flex flex-col gap-3" aria-labelledby="unduh">
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-2"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span><h2 id="unduh" class="text-[18px] leading-6 font-extrabold tracking-tight">Unduh jadwal resmi</h2></div>
                    <p class="text-[12px] leading-4 text-pretty text-muted">Menggantikan dokumen Jadwal Pembelajaran; tidak perlu diunggah.</p>
                </div>
                <ul class="stagger grid gap-3 md:grid-cols-2">
                    @foreach ($periods as $p)
                        @php($q = ['school_id' => $p['school_id'], 'academic_year' => $p['academic_year'], 'semester' => $p['semester']])
                        <li class="flex flex-col gap-3 rounded-card border border-line bg-white p-4">
                            <div class="flex flex-col gap-0.5">
                                <p class="text-[16px] leading-[22px] font-semibold">{{ $p['school'] }}</p>
                                <p class="text-[12px] leading-4 font-medium text-muted tabular-nums">{{ $p['academic_year'] }} · {{ $p['semester_label'] }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <a class="inline-flex min-h-11 items-center justify-center gap-1 rounded-[12px] border border-royal bg-white text-[12px] font-medium text-royal transition-all duration-150 hover:bg-royal-50 active:scale-[0.97]" target="_blank" rel="noopener" href="{{ route('tentor.jadwal.unduh', $q + ['format' => 'print']) }}"><x-icon name="download" class="size-[18px]" />Cetak</a>
                                <a class="inline-flex min-h-11 items-center justify-center gap-1 rounded-[12px] border border-line bg-surface text-[12px] font-medium transition-all duration-150 hover:bg-royal-50 active:scale-[0.97]" href="{{ route('tentor.jadwal.unduh', $q + ['format' => 'csv']) }}"><x-icon name="download" class="size-[18px]" />CSV</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <style>
        .day-tab { border-color: transparent; color: var(--color-muted); transition: color 120ms ease-out, border-color 120ms ease-out; }
        .day-tab:hover { color: var(--color-royal); }
        .day-tab[aria-selected="true"] { border-color: var(--color-jingga); color: var(--color-royal); font-weight: 600; }
    </style>
    <script>
        (() => {
            const tabs = [...document.querySelectorAll('.day-tab')], secs = [...document.querySelectorAll('[data-day-section]')];
            const empty = document.getElementById('day-empty'), tg = document.getElementById('toggle-filter'), panel = document.getElementById('filter-panel');
            tabs.forEach((t) => t.addEventListener('click', () => {
                tabs.forEach((x) => x.setAttribute('aria-selected', x === t ? 'true' : 'false'));
                let shown = 0;
                secs.forEach((s) => { const on = t.dataset.day === 'all' || s.dataset.daySection === t.dataset.day; s.hidden = !on; if (on) shown++; });
                if (empty) empty.hidden = shown > 0 || secs.length === 0;
            }));
            tg.addEventListener('click', () => { const open = panel.hidden; panel.hidden = !open; tg.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        })();
    </script>
</x-layouts.tentor>
