<x-layouts.tentor title="Portofolio Siswa" active="siswa" heading="Administrasi Siswa">
    @php
        $tab = 'portofolio';
        $q = ['sekolah' => $schoolId, 'kelas' => $grade, 'kelompok' => $groupId, 'semester' => $term];
        $lab = 'text-[12px] leading-4 font-semibold text-muted';
    @endphp
    @if ($errors->any())<p class="mb-3 rounded-card border border-danger bg-white p-3 text-danger" role="alert">{{ $errors->first() }}</p>@endif
    @if (session('status'))<p class="mb-3 text-[13px] font-medium" role="status">{{ session('status') }}</p>@endif
    <a href="{{ route('tentor.siswa.portofolio', $q) }}" class="inline-flex min-h-11 items-center gap-1 text-royal"><x-icon name="chevron_left" class="size-4" />Kembali ke daftar</a>
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3 max-md:flex-col">
        <div><h2 class="text-[20px] font-semibold">{{ $student->name }}</h2><p class="text-muted">{{ $group['school'] }}, Kelas {{ $group['grade'] }}, {{ $group['label'] }}</p></div>
        <button type="button" data-dialog-open="unggah" class="inline-flex min-h-11 items-center justify-center rounded-full bg-royal px-6 text-[14px] font-semibold text-white max-md:w-full">Unggah portofolio</button>
    </div>
    @forelse ($items as $key => $list)
        <section class="mb-5"><h3 class="mb-2 text-[16px] font-semibold">{{ \Carbon\CarbonImmutable::parse($key.'-01')->translatedFormat('F Y') }}</h3>
            <div class="hidden overflow-x-auto rounded-card border border-line bg-white md:block"><table class="w-full border-collapse text-[14px]">
                <thead class="bg-quiet text-left text-muted"><tr><th class="px-3 py-2">Judul karya</th><th class="px-3 py-2">Materi</th><th class="px-3 py-2">Jenis</th><th class="px-3 py-2">Tanggal unggah</th><th class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-line">@foreach ($list as $p)<tr><td class="px-3 py-2 font-medium">{{ $p->title }}</td><td class="px-3 py-2">{{ $p->material }}</td><td class="px-3 py-2">{{ $p->kindLabel() }}</td><td class="px-3 py-2 tabular-nums">{{ $p->created_at->translatedFormat('j M Y') }}</td><td class="px-3 py-2">@include('tentor.siswa._aksi', ['p' => $p])</td></tr>@endforeach</tbody></table></div>
            <div class="flex flex-col gap-3 md:hidden">@foreach ($list as $p)
                <div class="flex flex-col gap-2 rounded-card border border-line bg-white p-4 text-[14px]">
                    <div><span class="{{ $lab }}">Judul karya</span><p class="font-semibold">{{ $p->title }}</p></div>
                    <div><span class="{{ $lab }}">Materi</span><p>{{ $p->material ?: '—' }}</p></div>
                    <div><span class="{{ $lab }}">Jenis</span><p>{{ $p->kindLabel() }}</p></div>
                    <div><span class="{{ $lab }}">Tanggal unggah</span><p class="tabular-nums">{{ $p->created_at->translatedFormat('j M Y') }}</p></div>
                    <div class="border-t border-line pt-2">@include('tentor.siswa._aksi', ['p' => $p])</div></div>@endforeach</div>
        </section>
    @empty
        <p class="rounded-card border border-line bg-white p-6 text-center text-muted">Belum ada portofolio.</p>
    @endforelse
    @include('tentor.siswa._dialog-unggah', ['students' => collect([$student]), 'months' => collect(range(0, 5))->map(fn ($i) => ['key' => now()->subMonths(5 - $i)->format('Y-m'), 'label' => now()->subMonths(5 - $i)->translatedFormat('F')])->all(), 'current' => now()->format('Y-m')])
</x-layouts.tentor>
