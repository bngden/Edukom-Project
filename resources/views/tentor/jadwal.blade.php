@php
    $chips = [
        'Hari ini' => [today(), today()],
        'Pekan ini' => [today()->startOfWeek(), today()->endOfWeek()],
        'Bulan ini' => [today()->startOfMonth(), today()->endOfMonth()],
    ];
@endphp
<x-layouts.tentor title="Jadwal" active="jadwal">
    <nav aria-label="Rentang cepat" class="flex flex-wrap gap-2">
        @foreach ($chips as $label => [$a, $b])
            @php($on = $from->toDateString() === $a->toDateString() && $to->toDateString() === $b->toDateString())
            <a href="{{ route('tentor.jadwal', ['from' => $a->toDateString(), 'to' => $b->toDateString()]) }}" @if ($on) aria-current="true" @endif
                class="tab-pill rounded-full border px-3.5 py-1.5 text-[12px] font-semibold {{ $on ? 'border-royal bg-royal text-white' : 'border-line bg-white text-muted hover:border-royal/40' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <form method="GET" class="mt-3 flex flex-col gap-3 rounded-card border border-line bg-white p-3 sm:flex-row sm:items-end">
        <label class="flex flex-1 flex-col gap-1.5"><span class="text-[12px] font-medium text-muted">Dari</span><input type="date" name="from" value="{{ $from->toDateString() }}" class="field min-h-12 text-base"></label>
        <label class="flex flex-1 flex-col gap-1.5"><span class="text-[12px] font-medium text-muted">Sampai</span><input type="date" name="to" value="{{ $to->toDateString() }}" class="field min-h-12 text-base"></label>
        <button type="submit" class="btn btn-primary min-h-12">Tampilkan</button>
    </form>

    @forelse ($meetings as $date => $day)
        <section class="mt-6" aria-labelledby="d-{{ $date }}">
            <div class="flex items-center justify-between gap-2">
                <h2 id="d-{{ $date }}" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>{{ \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y') }}</h2>
                <span class="text-[11px] font-medium text-muted tabular-nums">{{ count($day) }} Sesi</span>
            </div>
            <ul class="stagger mt-2 flex flex-col gap-3">
                @foreach ($day as $m)
                    <li>
                        <a href="{{ route('tentor.jadwal.show', $m['id']) }}" class="card-lift group flex flex-col gap-3 rounded-card border border-line bg-white p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-royal-50 px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-royal uppercase">{{ $m['program'] }}</span>
                                    @if ($m['assessment_activities'])<x-chip tone="info">{{ count($m['assessment_activities']) }} kegiatan penilaian</x-chip>@endif
                                </span>
                                <x-chip tone="neutral">Laporan: {{ $m['report_status_label'] }}</x-chip>
                            </div>
                            <div>
                                <p class="text-[16px] leading-6 font-semibold">{{ $m['school']['name'] }}</p>
                                <p class="text-[12px] font-medium tracking-wide text-muted uppercase">{{ $m['group'] }}@if ($m['co_tutors']) · Bersama {{ collect($m['co_tutors'])->pluck('name')->join(', ') }}@endif</p>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-[12px] bg-surface p-3">
                                <span class="text-[18px] font-extrabold tracking-tight tabular-nums">{{ $m['starts_at'] }}</span>
                                <span class="flex flex-1 items-center gap-2" aria-hidden="true"><span class="h-px flex-1 bg-line"></span><span class="flex size-7 items-center justify-center rounded-full bg-royal text-white"><x-icon name="chevron_right" class="chev size-4" /></span><span class="h-px flex-1 bg-line"></span></span>
                                <span class="text-[18px] font-extrabold tracking-tight tabular-nums">{{ $m['ends_at'] }}</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="mt-6 rounded-card border border-line bg-white px-4 py-8 text-center text-muted">Tidak ada Pertemuan pada rentang ini.</p>
    @endforelse

    @if ($periods)
        <section class="mt-10" aria-labelledby="unduh">
            <h2 id="unduh" class="text-[16px] leading-6 font-extrabold tracking-tight">Unduh jadwal resmi</h2>
            <p class="mt-1 text-muted">Menggantikan dokumen Jadwal Pembelajaran; tidak perlu diunggah.</p>
            <ul class="stagger mt-3 flex flex-col gap-3">
                @foreach ($periods as $p)
                    @php($q = ['school_id' => $p['school_id'], 'academic_year' => $p['academic_year'], 'semester' => $p['semester']])
                    <li class="rounded-card border border-line bg-white p-4">
                        <p class="font-semibold">{{ $p['school'] }}</p>
                        <p class="text-muted">{{ $p['academic_year'] }} · {{ $p['semester_label'] }}</p>
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <a class="btn btn-secondary min-h-12" target="_blank" rel="noopener" href="{{ route('tentor.jadwal.unduh', $q + ['format' => 'print']) }}">Cetak</a>
                            <a class="btn btn-secondary min-h-12" href="{{ route('tentor.jadwal.unduh', $q + ['format' => 'csv']) }}">CSV</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.tentor>
