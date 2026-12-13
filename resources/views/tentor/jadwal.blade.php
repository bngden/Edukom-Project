<x-layouts.tentor title="Jadwal" active="jadwal">
    <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
        <label class="flex flex-1 flex-col gap-1.5"><span class="font-medium">Dari</span><input type="date" name="from" value="{{ $from->toDateString() }}" class="field min-h-12 text-base"></label>
        <label class="flex flex-1 flex-col gap-1.5"><span class="font-medium">Sampai</span><input type="date" name="to" value="{{ $to->toDateString() }}" class="field min-h-12 text-base"></label>
        <button type="submit" class="btn btn-secondary min-h-12">Tampilkan</button>
    </form>

    @forelse ($meetings as $date => $day)
        <section class="mt-6" aria-labelledby="d-{{ $date }}">
            <h2 id="d-{{ $date }}" class="text-[16px] leading-6 font-semibold">{{ \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y') }}</h2>
            <ul class="mt-2 flex flex-col gap-3">
                @foreach ($day as $m)
                    <li>
                        <a href="{{ route('tentor.jadwal.show', $m['id']) }}" class="block rounded-card border border-line bg-white p-4 active:bg-surface">
                            <p class="text-[18px] leading-7 font-semibold">{{ $m['starts_at'] }}–{{ $m['ends_at'] }}</p>
                            <p class="font-medium">{{ $m['school']['name'] }}</p>
                            <p class="text-muted">{{ $m['group'] }} · {{ $m['program'] }}</p>
                            @if ($m['co_tutors'])<p class="text-muted">Bersama {{ collect($m['co_tutors'])->pluck('name')->join(', ') }}</p>@endif
                            <p class="mt-2 flex flex-wrap gap-2">
                                <x-chip tone="neutral">Laporan: {{ $m['report_status_label'] }}</x-chip>
                                @if ($m['assessment_activities'])<x-chip tone="info">{{ count($m['assessment_activities']) }} kegiatan penilaian</x-chip>@endif
                            </p>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="mt-6 rounded-card border border-line px-4 py-8 text-center text-muted">Tidak ada Pertemuan pada rentang ini.</p>
    @endforelse

    @if ($periods)
        <section class="mt-10" aria-labelledby="unduh">
            <h2 id="unduh" class="text-[16px] leading-6 font-semibold">Unduh jadwal resmi</h2>
            <p class="mt-1 text-muted">Menggantikan dokumen Jadwal Pembelajaran; tidak perlu diunggah.</p>
            <ul class="mt-3 flex flex-col gap-3">
                @foreach ($periods as $p)
                    @php($q = ['school_id' => $p['school_id'], 'academic_year' => $p['academic_year'], 'semester' => $p['semester']])
                    <li class="rounded-card border border-line bg-white p-4">
                        <p class="font-medium">{{ $p['school'] }}</p>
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
