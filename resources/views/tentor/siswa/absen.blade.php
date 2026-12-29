<x-layouts.tentor title="Administrasi Siswa" active="siswa" heading="Administrasi Siswa">
    @php $tab = 'absen' @endphp
    @include('tentor.siswa._filter', ['extra' => ''])
    @if (! $group)
        <p class="rounded-card border border-line bg-white p-6 text-center text-muted">Belum ada kelompok pada penugasan Anda.</p>
    @else
        @php $monthLabel = fn ($k) => \Carbon\CarbonImmutable::parse($k.'-01')->translatedFormat('F Y') @endphp
        <form method="GET" action="{{ url()->current() }}" class="mb-4 grid gap-3 md:max-w-xs">
            <input type="hidden" name="sekolah" value="{{ $schoolId }}"><input type="hidden" name="kelas" value="{{ $grade }}"><input type="hidden" name="kelompok" value="{{ $groupId }}"><input type="hidden" name="semester" value="{{ $term }}">
            <label class="flex flex-col gap-1.5 md:hidden"><span class="text-[12px] leading-4 font-semibold text-muted">Bulan</span>
                <select name="bulan" class="field block min-h-11 w-full" onchange="this.form.submit()">@foreach ($months as $k => $items)<option value="{{ $k }}" @selected($k === $month)>{{ $monthLabel($k) }}</option>@endforeach</select></label>
        </form>

        @if (empty($att['rows']))
            <p class="rounded-card border border-line bg-white p-6 text-center text-muted">Belum ada absen dari Laporan pertemuan.</p>
        @else
            {{-- Desktop: semua tanggal. --}}
            <div class="hidden overflow-x-auto rounded-card border border-line bg-white md:block">
                <table class="w-full min-w-max border-collapse text-[13px]">
                    <thead class="bg-quiet text-muted">
                        <tr><th rowspan="2" class="px-3 py-2 text-left">No</th><th rowspan="2" class="px-3 py-2 text-left">Nama</th>
                            @foreach ($months as $k => $items)<th colspan="{{ count($items) }}" class="border-l border-line px-3 py-2 text-center uppercase">{{ \Carbon\CarbonImmutable::parse($k.'-01')->translatedFormat('F') }}</th>@endforeach</tr>
                        <tr>@foreach ($att['meetings'] as $m)<th class="border-l border-line px-2 py-1.5 text-center tabular-nums">{{ $m['date']->format('j') }}</th>@endforeach</tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($att['rows'] as $i => $r)
                            <tr><td class="px-3 py-2 tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td><td class="px-3 py-2 font-medium">{{ $r['name'] }}</td>
                                @foreach ($r['cells'] as $c)<td class="border-l border-line px-2 py-2 text-center">{{ $c }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- HP: satu bulan per tampilan, pilih bulan di atas. --}}
            <div class="overflow-x-auto rounded-card border border-line bg-white md:hidden">
                @php $cols = collect($att['meetings'])->keys()->filter(fn ($i) => $att['meetings'][$i]['month'] === $month) @endphp
                <table class="w-full border-collapse text-[13px]">
                    <thead class="bg-quiet text-muted"><tr><th class="px-3 py-2 text-left">No</th><th class="px-3 py-2 text-left">Nama</th>@foreach ($cols as $i)<th class="px-2 py-2 text-center tabular-nums">{{ $att['meetings'][$i]['date']->format('j') }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($att['rows'] as $n => $r)
                            <tr><td class="px-3 py-2 tabular-nums">{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }}</td><td class="px-3 py-2 font-medium">{{ $r['name'] }}</td>@foreach ($cols as $i)<td class="px-2 py-2 text-center">{{ $r['cells'][$i] }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-[13px] text-muted">S sakit, I izin, A alpa</p>
            <a class="mt-2 inline-flex min-h-11 items-center text-[13px] text-royal underline" href="{{ route('tentor.jadwal') }}">Laporan pertemuan</a>
        @endif
    @endif
</x-layouts.tentor>
