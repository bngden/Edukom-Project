{{-- Kalender bulanan bersama (Admin Jadwal, Admin Tanggal Tidak Efektif, Tentor), gaya Google Calendar.
     Props: month (CarbonImmutable tanggal 1), events (tanggal => daftar peristiwa dari CalendarEvents), prev/next/today (URL),
     pick (bool: tanggal dapat diklik, memicu data-cal-pick), id. Libur merah, cuti bersama jingga, tidak efektif kuning, Pertemuan biru. --}}
@props(['month', 'events' => [], 'prev' => null, 'next' => null, 'today' => null, 'pick' => false, 'id' => 'kalender'])
@php
    $month = $month->startOfMonth();
    $first = $month;
    $gridStart = $first->subDays($first->dayOfWeekIso - 1);
    $weeks = (int) ceil(($first->dayOfWeekIso - 1 + $month->daysInMonth) / 7);
    $todayKey = today()->toDateString();
    $chip = [
        'holiday' => 'bg-danger-bg text-danger',
        'joint' => 'bg-[#fdeee8] text-[#a93705]',
        'non_effective' => 'bg-warning-bg text-warning',
        'meeting' => 'bg-royal-50 text-royal',
    ];
    $kindLabel = ['holiday' => 'Libur', 'joint' => 'Cuti bersama', 'non_effective' => 'Tidak efektif', 'meeting' => 'Pertemuan'];
    $inMonth = collect($events)->filter(fn ($list, $date) => str_starts_with($date, $month->format('Y-m')));
@endphp
<section id="{{ $id }}" aria-labelledby="{{ $id }}-judul" data-calendar class="rounded-card border border-line bg-white">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 md:px-5">
        <h2 id="{{ $id }}-judul" class="text-[16px] font-semibold tabular-nums">{{ $month->locale('id')->translatedFormat('F Y') }}</h2>
        <div class="flex items-center gap-1">
            @if ($today)<a href="{{ $today }}" class="inline-flex min-h-11 items-center rounded-[8px] border border-line px-3 text-[13px] font-medium hover:bg-canvas">Hari ini</a>@endif
            @if ($prev)<a href="{{ $prev }}" class="inline-flex size-11 items-center justify-center rounded-[8px] hover:bg-canvas" aria-label="Bulan sebelumnya"><x-icon name="chevron_left" class="size-5" /></a>@endif
            @if ($next)<a href="{{ $next }}" class="inline-flex size-11 items-center justify-center rounded-[8px] hover:bg-canvas" aria-label="Bulan berikutnya"><x-icon name="chevron_right" class="size-5" /></a>@endif
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-line px-4 py-2 text-[12px] text-muted md:px-5" aria-label="Keterangan warna">
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-danger" aria-hidden="true"></span>Libur nasional</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-jingga" aria-hidden="true"></span>Cuti bersama</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-warning" aria-hidden="true"></span>Tidak efektif</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-royal" aria-hidden="true"></span>Pertemuan</span>
    </div>
    <div class="p-2 md:p-4">
        <div class="grid grid-cols-7 text-center text-[12px] font-semibold text-muted md:text-[13px]" aria-hidden="true">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)<span class="pb-2">{{ $d }}</span>@endforeach
        </div>
        <ol class="grid grid-cols-7 border-l border-t border-line">
            @for ($i = 0; $i < $weeks * 7; $i++)
                @php
                    $day = $gridStart->addDays($i);
                    $key = $day->toDateString();
                    $out = $day->month !== $month->month;
                    $list = $events[$key] ?? [];
                    $off = collect($list)->contains(fn ($e) => in_array($e['kind'], ['holiday', 'joint'], true)) || $day->dayOfWeekIso === 7;
                    $isToday = $key === $todayKey;
                    $dayLabel = $day->locale('id')->translatedFormat('l, j F Y');
                @endphp
                <li @class(['relative min-h-[56px] border-b border-r border-line p-1 text-left md:min-h-[104px] md:p-1.5', 'bg-canvas' => $out, 'bg-white' => ! $out]) @if ($isToday) aria-current="date" @endif>
                    @if ($pick && ! $out)
                        <button type="button" data-cal-pick="{{ $key }}" class="absolute inset-0 rounded-none hover:bg-royal-50/60 focus-visible:outline-2 focus-visible:outline-royal" aria-label="Tambah tanggal tidak efektif pada {{ $dayLabel }}"></button>
                    @endif
                    <span @class(['pointer-events-none relative inline-flex size-6 items-center justify-center rounded-full text-[12px] tabular-nums md:text-[13px]', 'bg-royal font-semibold text-white' => $isToday, 'text-muted' => $out && ! $isToday, 'font-semibold text-danger' => ! $out && $off && ! $isToday])>{{ $day->day }}</span>
                    @if (! $out && $list !== [])
                        <ul class="pointer-events-none relative mt-0.5 flex flex-col gap-0.5">
                            @foreach (array_slice($list, 0, 3) as $e)
                                <li class="max-md:hidden">
                                    @if (! empty($e['href']))
                                        <a href="{{ $e['href'] }}" class="pointer-events-auto block truncate rounded-[4px] px-1.5 py-0.5 text-[11px] leading-4 {{ $chip[$e['kind']] }}" title="{{ $e['label'] }}">@if (! empty($e['time']))<span class="tabular-nums">{{ $e['time'] }}</span> @endif{{ $e['label'] }}</a>
                                    @else
                                        <span class="block truncate rounded-[4px] px-1.5 py-0.5 text-[11px] leading-4 {{ $chip[$e['kind']] }}" title="{{ $e['label'] }}">@if (! empty($e['time']))<span class="tabular-nums">{{ $e['time'] }}</span> @endif{{ $e['label'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                            @if (count($list) > 3)<li class="px-1.5 text-[11px] leading-4 text-muted max-md:hidden">+{{ count($list) - 3 }} lainnya</li>@endif
                            <li class="flex gap-0.5 md:hidden" aria-hidden="true">
                                @foreach (collect($list)->pluck('kind')->unique()->take(4) as $k)
                                    <span class="size-1.5 rounded-full {{ ['holiday' => 'bg-danger', 'joint' => 'bg-jingga', 'non_effective' => 'bg-warning', 'meeting' => 'bg-royal'][$k] }}"></span>
                                @endforeach
                            </li>
                        </ul>
                    @endif
                </li>
            @endfor
        </ol>
    </div>
    {{-- Agenda bulan ini: bacaan utama di HP dan padanan teks bagi pembaca layar. --}}
    <div class="border-t border-line px-4 py-3 md:px-5">
        <h3 class="text-[14px] font-semibold">Agenda bulan ini</h3>
        @if ($inMonth->isEmpty())
            <p class="mt-2 text-[13px] text-muted">Tidak ada libur, tanggal tidak efektif, atau Pertemuan pada bulan ini.</p>
        @else
            <ul class="mt-2 divide-y divide-line">
                @foreach ($inMonth as $date => $list)
                    <li class="flex gap-3 py-2">
                        <span class="w-16 shrink-0 text-[13px] font-medium tabular-nums">{{ \Carbon\CarbonImmutable::parse($date)->locale('id')->translatedFormat('D, j M') }}</span>
                        <ul class="flex min-w-0 flex-1 flex-col gap-1">
                            @foreach ($list as $e)
                                <li class="flex min-w-0 items-baseline gap-2 text-[13px]">
                                    <span class="shrink-0 rounded-[4px] px-1.5 py-0.5 text-[11px] leading-4 {{ $chip[$e['kind']] }}">{{ $kindLabel[$e['kind']] }}</span>
                                    @if (! empty($e['href']))<a href="{{ $e['href'] }}" class="min-w-0 truncate link">@if (! empty($e['time']))<span class="tabular-nums">{{ $e['time'] }}</span> @endif{{ $e['label'] }}</a>
                                    @else<span class="min-w-0 truncate">@if (! empty($e['time']))<span class="tabular-nums">{{ $e['time'] }}</span> @endif{{ $e['label'] }}</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
