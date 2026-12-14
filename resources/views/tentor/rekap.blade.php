<x-layouts.tentor title="Rekap administrasi" active="akun" heading="Rekap Administrasi Saya" :eyebrow="now()->translatedFormat('l, j M Y')">
    <span class="sr-only">Rekap administrasi saya</span>
    <a href="{{ route('tentor.akun') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Akun</a>
    @php
        $hm = fn ($v) => str_replace(':', '.', $v);
        $att = $recap['student_attendance'];
        $attTotal = max($att['present'] + $att['permit'] + $att['sick'] + $att['absent'], 1);
        $pct = fn ($n) => (int) round(100 * $n / $attTotal);
        $docReq = $recap['documents']['required'];
        $repTotal = $recap['reports']['submitted'] + $recap['reports']['missing'];
        $chip = 'inline-flex shrink-0 items-center rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium';
    @endphp
    <div class="flex flex-col gap-4">
        <form method="get" class="flex flex-col gap-2 rounded-card border border-line bg-white p-3 md:p-4">
            <div class="grid gap-2 md:grid-cols-3 md:items-end">
                <div class="flex flex-col gap-1"><label class="text-[11px] leading-[14px] font-medium text-muted" for="ay">Tahun Ajaran</label>
                    <input id="ay" name="academic_year" value="{{ $recap['academic_year'] }}" class="field block min-h-11 tabular-nums" placeholder="2026/2027"></div>
                <div class="flex flex-col gap-1"><label class="text-[11px] leading-[14px] font-medium text-muted" for="sm">Semester</label>
                    <select id="sm" name="semester" class="field block min-h-11">
                        <option value="odd" @selected($recap['semester'] === 'odd')>Ganjil</option><option value="even" @selected($recap['semester'] === 'even')>Genap</option>
                    </select></div>
                <div class="flex flex-col gap-1"><label class="text-[11px] leading-[14px] font-medium text-muted" for="mo">Bulan (Opsional)</label>
                    <input id="mo" type="month" name="month" value="{{ $recap['month'] }}" class="field block min-h-11"></div>
            </div>
            <button class="inline-flex min-h-11 w-full items-center justify-center rounded-full bg-royal px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97] md:w-48 md:self-end">Tampilkan</button>
        </form>

        <div class="grid items-start gap-4 lg:grid-cols-12 lg:gap-6">
            <div class="flex min-w-0 flex-col gap-4 lg:col-span-7">
                <section class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 md:p-5">
                    <h2 class="text-[16px] leading-[22px] font-semibold">Ringkasan Kehadiran &amp; Penilaian Siswa</h2>
                    <div class="flex h-3.5 w-full gap-0.5 overflow-hidden rounded-full bg-surface" role="img" aria-label="Komposisi kehadiran siswa">
                        <div class="h-full bg-royal" style="width: {{ $pct($att['present']) }}%"></div><div class="h-full bg-jingga" style="width: {{ $pct($att['permit']) }}%"></div><div class="h-full bg-[#d97706]" style="width: {{ $pct($att['sick']) }}%"></div><div class="h-full bg-[#dc2626]" style="width: {{ $pct($att['absent']) }}%"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-x-4 gap-y-1">
                        @foreach ([['Hadir', 'present', 'bg-royal'], ['Izin', 'permit', 'bg-jingga'], ['Sakit', 'sick', 'bg-[#d97706]'], ['Alpa', 'absent', 'bg-[#dc2626]']] as [$l, $k, $c])
                            <div class="flex items-center justify-between gap-1"><span class="inline-flex items-center gap-1.5 text-[11px] leading-[14px] font-medium text-muted"><span class="size-2 shrink-0 rounded-[2px] {{ $c }}"></span>{{ $l }}</span><span class="text-[14px] leading-5 font-semibold tabular-nums">{{ $att[$k] }} ({{ $pct($att[$k]) }}%)</span></div>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3">
                        <span class="inline-flex items-center rounded-full bg-royal-50 px-3 py-1 text-[11px] leading-[14px] font-medium text-royal tabular-nums">Nilai Terisi: {{ $recap['assessments']['scores'] }}</span>
                        <span class="inline-flex items-center rounded-full border border-line bg-surface px-3 py-1 text-[11px] leading-[14px] font-medium tabular-nums">Portofolio: {{ $recap['assessments']['portfolios'] }}</span>
                    </div>
                </section>

                <section class="grid grid-cols-2 items-stretch gap-3">
                    <div class="flex flex-col justify-between gap-1 rounded-card border border-line bg-white p-3 md:p-4"><span class="text-[11px] leading-[14px] font-medium tracking-wide text-muted uppercase">Dokumen Terkumpul</span>
                        <span class="text-[24px] leading-8 font-extrabold text-royal tabular-nums">{{ $recap['documents']['submitted'] }} / {{ $docReq }}</span>
                        <span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ $recap['documents']['verified'] }} Terverifikasi · {{ $recap['documents']['late'] }} Terlambat</span></div>
                    <div class="flex flex-col justify-between gap-1 rounded-card border border-line bg-white p-3 md:p-4"><span class="text-[11px] leading-[14px] font-medium tracking-wide text-muted uppercase">Laporan Pertemuan</span>
                        <span class="text-[24px] leading-8 font-extrabold text-jingga tabular-nums">{{ $recap['reports']['submitted'] }} / {{ $repTotal }}</span>
                        <span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ $recap['reports']['verified'] }} Terverifikasi · {{ $recap['reports']['missing'] }} Belum · {{ $recap['reports']['needs_revision'] }} Perlu perbaikan</span></div>
                </section>

                <section class="flex flex-col gap-2">
                    <h2 class="flex items-center gap-2 text-[16px] leading-[22px] font-semibold"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Kelengkapan Administrasi per Sekolah</h2>
                    <div class="flex flex-col gap-2">
                        @forelse ($recap['completeness'] as $c)
                            @php($full = $c['required'] > 0 && $c['verified'] >= $c['required'])
                            <div class="flex flex-col gap-2 rounded-card border border-line bg-white p-3 md:p-4">
                                <div class="flex items-center justify-between gap-2"><span class="text-[14px] leading-5 font-semibold">{{ $c['school'] }} <span class="text-[11px] font-medium text-muted">· {{ $c['label'] }}</span></span>
                                    <span class="{{ $chip }} tabular-nums {{ $full ? 'bg-[#e8f7f0] text-[#156e44]' : 'bg-jingga-50 text-[#b45309]' }}">{{ $full ? 'Lengkap · ' : '' }}{{ $c['verified'] }}/{{ $c['required'] }}{{ $full ? '' : ' Terverifikasi' }}</span></div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-surface"><div class="grow-w h-full rounded-full {{ $full ? 'bg-royal' : 'bg-jingga' }}" style="width: {{ min((int) round(100 * $c['verified'] / max($c['required'], 1)), 100) }}%"></div></div>
                                @if ($c['missing'])<p class="text-[12px] leading-4 text-muted">Belum terverifikasi: {{ collect($c['missing'])->pluck('name')->implode(', ') }}</p>@endif
                            </div>
                        @empty
                            <p class="rounded-card border border-line bg-white p-4 text-muted">Belum ada data.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="flex min-w-0 flex-col gap-4 lg:col-span-5">
                <section class="flex flex-col gap-2">
                    <div class="flex items-center justify-between"><h2 class="flex items-center gap-2 text-[16px] leading-[22px] font-semibold"><span class="size-2 shrink-0 rounded-[2px] bg-jingga" aria-hidden="true"></span>Daftar Dokumen</h2>
                        <a href="{{ route('tentor.dokumen') }}" class="text-[11px] leading-[14px] font-medium text-royal">Terkumpul {{ $recap['documents']['submitted'] }} dari {{ $docReq }} →</a></div>
                    <ul class="divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
                        @forelse ($recap['documents']['items'] as $d)
                            <li><a href="{{ route('tentor.dokumen') }}#o{{ $d['id'] }}" class="group flex items-center justify-between gap-3 px-4 py-3 transition-colors duration-150 hover:bg-surface">
                                <div class="flex min-w-0 flex-col gap-0.5"><span class="truncate text-[14px] leading-5 font-semibold">{{ $d['type'] }}</span><span class="truncate text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ $d['school'] ?? 'Umum' }} · Batas {{ \Carbon\Carbon::parse($d['due_date'])->format('d/m/Y') }}@if ($d['late_label']) · {{ $d['late_label'] }}@endif</span></div>
                                <div class="flex shrink-0 items-center gap-1.5"><span class="{{ $chip }} {{ $d['late_label'] ? 'bg-jingga-50 text-[#b45309]' : 'bg-royal-50 text-royal' }}">{{ $d['status_label'] }}</span><x-icon name="chevron_right" class="size-[18px] text-muted transition-transform duration-200 group-hover:translate-x-0.5" /></div></a></li>
                        @empty
                            <li class="px-4 py-4 text-muted">Belum ada dokumen.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="flex flex-col gap-2">
                    <h2 class="flex items-center gap-2 text-[16px] leading-[22px] font-semibold"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Penugasan Pertemuan <span class="text-[11px] font-medium text-muted tabular-nums">({{ $recap['assignments']['total'] }})</span></h2>
                    <ul class="divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
                        @forelse ($recap['assignments']['items'] as $m)
                            <li><a href="{{ route('tentor.jadwal.show', $m['id']) }}" class="group flex items-center justify-between gap-3 px-4 py-3 transition-colors duration-150 hover:bg-surface">
                                <div class="flex min-w-0 flex-col gap-0.5"><span class="truncate text-[14px] leading-5 font-semibold">{{ $m['school'] }}</span><span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ \Carbon\Carbon::parse($m['date'])->format('d/m/Y') }} · {{ $hm($m['starts_at']) }}</span></div>
                                <x-icon name="chevron_right" class="size-[18px] shrink-0 text-muted transition-transform duration-200 group-hover:translate-x-0.5" /></a></li>
                        @empty
                            <li class="px-4 py-4 text-muted">Belum ada penugasan.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-layouts.tentor>
