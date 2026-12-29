<x-layouts.tentor title="Rekap Nilai Siswa" active="siswa" heading="Administrasi Siswa">
    @php
        $tab = 'nilai';
        $G = \App\Domain\Students\StudentGrades::class;
        $keys = array_column($recap['months'], 'key');
        $lab = 'text-[12px] leading-4 font-semibold text-muted';
        $q = ['sekolah' => $schoolId, 'kelas' => $grade, 'kelompok' => $groupId, 'semester' => $term];
    @endphp
    @include('tentor.siswa._filter', ['extra' => ''])
    @if (! $group)
        <p class="rounded-card border border-line bg-white p-6 text-center text-muted">Belum ada kelompok pada penugasan Anda.</p>
    @else
        <div class="mb-4 flex flex-wrap items-center justify-end gap-3 max-md:flex-col max-md:items-stretch">
            <a class="inline-flex min-h-11 items-center justify-center rounded-full border border-royal px-5 text-[14px] font-semibold text-royal" href="{{ route('tentor.siswa.nilai', $q) }}">Kembali ke isian</a>
            <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center justify-center rounded-full border border-royal px-5 text-[14px] font-semibold text-royal">Cetak</button>
        </div>

        {{-- Desktop: semua bulan. --}}
        <div class="hidden overflow-x-auto rounded-card border border-line bg-white md:block">
            <table class="w-full min-w-max border-collapse text-[13px]">
                <thead class="bg-quiet text-muted uppercase">
                    <tr><th rowspan="2" class="px-3 py-2 text-left">No</th><th rowspan="2" class="px-3 py-2 text-left">Nama</th>
                        <th colspan="{{ count($keys) }}" class="border-l border-line px-3 py-2 text-center">Ujian teori</th><th colspan="{{ count($keys) }}" class="border-l border-line px-3 py-2 text-center">Ujian praktik</th>
                        <th rowspan="2" class="border-l border-line px-3 py-2">UTS</th><th rowspan="2" class="border-l border-line px-3 py-2">PAS</th>
                        <th colspan="2" class="border-l border-line px-3 py-2 text-center">Nilai akhir</th><th colspan="2" class="border-l border-line px-3 py-2 text-center">Praktik</th></tr>
                    <tr>@foreach ([1, 2] as $_)@foreach ($recap['months'] as $m)<th class="border-l border-line px-2 py-1.5 text-center">{{ $m['label'] }}</th>@endforeach @endforeach
                        <th class="border-l border-line px-2 py-1.5">Angka</th><th class="px-2 py-1.5">Huruf</th><th class="border-l border-line px-2 py-1.5">Angka</th><th class="px-2 py-1.5">Huruf</th></tr>
                </thead>
                <tbody class="divide-y divide-line tabular-nums">
                    @foreach ($recap['rows'] as $i => $r)
                        <tr><td class="px-3 py-2">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td><td class="px-3 py-2 font-medium">{{ $r['name'] }}</td>
                            @foreach ($keys as $k)<td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($r['theory'][$k]) }}</td>@endforeach
                            @foreach ($keys as $k)<td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($r['practical'][$k]) }}</td>@endforeach
                            <td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($r['uts']) }}</td><td class="px-2 py-2 text-center">{{ $G::fmt($r['pas']) }}</td>
                            <td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($r['final']) }}</td><td class="px-2 py-2 text-center">{{ $r['final_letter'] }}</td>
                            <td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($r['prac']) }}</td><td class="px-2 py-2 text-center">{{ $r['prac_letter'] }}</td></tr>
                    @endforeach
                </tbody>
                @if ($recap['rows'])
                    <tfoot class="bg-quiet font-semibold tabular-nums"><tr><td colspan="2" class="px-3 py-2">Nilai Terendah</td>
                        @foreach ($keys as $k)<td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($recap['lowest']['theory'][$k] ?? null) }}</td>@endforeach
                        @foreach ($keys as $k)<td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($recap['lowest']['practical'][$k] ?? null) }}</td>@endforeach
                        <td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($recap['lowest']['uts']) }}</td><td class="px-2 py-2 text-center">{{ $G::fmt($recap['lowest']['pas']) }}</td>
                        <td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($recap['lowest']['final']) }}</td><td></td><td class="border-l border-line px-2 py-2 text-center">{{ $G::fmt($recap['lowest']['prac']) }}</td><td></td></tr></tfoot>
                @endif
            </table>
        </div>

        {{-- HP: kartu per siswa, semua bulan tetap tampil. --}}
        <div class="flex flex-col gap-3 md:hidden">
            @foreach ($recap['rows'] as $i => $r)
                <div class="flex flex-col gap-3 rounded-card border border-line bg-white p-4">
                    <p class="font-semibold"><span class="mr-2 text-muted tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>{{ $r['name'] }}</p>
                    <div class="overflow-x-auto"><table class="w-full border-collapse text-[13px] tabular-nums">
                        <thead class="bg-quiet text-muted"><tr><th class="px-2 py-1.5 text-left">Komponen</th>@foreach ($recap['months'] as $m)<th class="px-2 py-1.5 text-center">{{ $m['label'] }}</th>@endforeach</tr></thead>
                        <tbody class="divide-y divide-line">
                            <tr><td class="px-2 py-1.5">Teori</td>@foreach ($keys as $k)<td class="px-2 py-1.5 text-center">{{ $G::fmt($r['theory'][$k]) }}</td>@endforeach</tr>
                            <tr><td class="px-2 py-1.5">Praktik</td>@foreach ($keys as $k)<td class="px-2 py-1.5 text-center">{{ $G::fmt($r['practical'][$k]) }}</td>@endforeach</tr>
                        </tbody></table></div>
                    <dl class="grid grid-cols-3 gap-2 border-t border-line pt-3 text-[13px] tabular-nums">
                        <div><dt class="{{ $lab }}">UTS</dt><dd class="font-semibold">{{ $G::fmt($r['uts']) ?: '—' }}</dd></div>
                        <div><dt class="{{ $lab }}">PAS</dt><dd class="font-semibold">{{ $G::fmt($r['pas']) ?: '—' }}</dd></div>
                        <div><dt class="{{ $lab }}">Nilai akhir</dt><dd class="font-semibold">{{ $G::fmt($r['final']) ?: '—' }} {{ $r['final_letter'] }} · {{ $G::fmt($r['prac']) ?: '—' }} {{ $r['prac_letter'] }}</dd></div>
                    </dl>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-[13px] text-muted">Nilai bulanan adalah rata-rata nilai mingguan.</p>
    @endif
</x-layouts.tentor>
