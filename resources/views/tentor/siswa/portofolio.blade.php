<x-layouts.tentor title="Administrasi Siswa" active="siswa" heading="Administrasi Siswa">
    @php $tab = 'portofolio' @endphp
    @include('tentor.siswa._filter', ['extra' => ''])
    @if ($errors->any())<p class="mb-3 rounded-card border border-danger bg-white p-3 text-danger" role="alert">{{ $errors->first() }}</p>@endif
    @if (session('status'))<p class="mb-3 text-[13px] font-medium" role="status">{{ session('status') }}</p>@endif
    @if (! $group)
        <p class="rounded-card border border-line bg-white p-6 text-center text-muted">Belum ada kelompok pada penugasan Anda.</p>
    @else
        @php
            $q = ['sekolah' => $schoolId, 'kelas' => $grade, 'kelompok' => $groupId, 'semester' => $term];
            $lab = 'text-[12px] leading-4 font-semibold text-muted';
            $cnt = fn ($sid, $k) => $counts[$sid][$k] ?? 0;
        @endphp
        <div class="mb-4 flex justify-end">
            <button type="button" data-dialog-open="unggah" commandfor="unggah" command="show-modal" class="inline-flex min-h-11 items-center justify-center rounded-full bg-royal px-6 text-[14px] font-semibold text-white max-md:w-full">Unggah portofolio</button>
        </div>

        <div class="hidden overflow-x-auto rounded-card border border-line bg-white md:block">
            <table class="w-full border-collapse text-[14px]">
                <thead class="bg-quiet text-left text-muted"><tr><th class="px-3 py-2">No</th><th class="px-3 py-2">Nama</th>@foreach ($months as $m)<th class="px-3 py-2">{{ $m['label'] }}</th>@endforeach<th class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($students as $i => $s)
                        <tr><td class="px-3 py-2 tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td><td class="px-3 py-2 font-medium">{{ $s->name }}</td>
                            @foreach ($months as $m)<td class="px-3 py-2 tabular-nums">{{ $cnt($s->id, $m['key']) > 0 ? $cnt($s->id, $m['key']).' karya' : ($m['key'] > $current ? '-' : 'Belum ada') }}</td>@endforeach
                            <td class="px-3 py-2 whitespace-nowrap"><button type="button" class="min-h-11 text-royal underline" data-dialog-open="unggah" commandfor="unggah" command="show-modal" data-siswa="{{ $s->id }}">Unggah</button>
                                <a class="ml-3 inline-flex min-h-11 items-center text-royal underline" href="{{ route('tentor.siswa.portofolio.siswa', ['student' => $s->id] + $q) }}">Lihat</a></td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-3 md:hidden">
            @foreach ($students as $i => $s)
                <div class="flex flex-col gap-3 rounded-card border border-line bg-white p-4">
                    <p class="font-semibold"><span class="mr-2 text-muted tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>{{ $s->name }}</p>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-[13px] tabular-nums">
                        @foreach ($months as $m)<div><dt class="{{ $lab }}">{{ $m['label'] }}</dt><dd>{{ $cnt($s->id, $m['key']) > 0 ? $cnt($s->id, $m['key']).' karya' : ($m['key'] > $current ? '-' : 'Belum ada') }}</dd></div>@endforeach
                    </dl>
                    <div class="flex gap-4 border-t border-line pt-2"><button type="button" class="min-h-11 text-royal underline" data-dialog-open="unggah" commandfor="unggah" command="show-modal" data-siswa="{{ $s->id }}">Unggah</button>
                        <a class="inline-flex min-h-11 items-center text-royal underline" href="{{ route('tentor.siswa.portofolio.siswa', ['student' => $s->id] + $q) }}">Lihat</a></div>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-[13px] text-muted tabular-nums">{{ \Carbon\CarbonImmutable::parse($current.'-01')->translatedFormat('F Y') }}: {{ $inMonth }} dari {{ $students->count() }} siswa sudah punya portofolio, minimal 1 karya setiap bulan.</p>

        @include('tentor.siswa._dialog-unggah', ['students' => $students, 'months' => $months, 'current' => $current, 'selected' => null])
    @endif
</x-layouts.tentor>
