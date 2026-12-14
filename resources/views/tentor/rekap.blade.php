<x-layouts.tentor title="Rekap administrasi" active="akun" heading="Rekap administrasi saya">
    <a href="{{ route('tentor.akun') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Akun</a>
    <form method="get" class="mt-3 space-y-2 rounded-card border border-line bg-white p-4">
        <label class="block text-[12px] font-medium text-muted" for="ay">Tahun ajaran</label>
        <input id="ay" name="academic_year" value="{{ $recap['academic_year'] }}" class="field block min-h-12" placeholder="2026/2027">
        <label class="block text-[12px] font-medium text-muted" for="sm">Semester</label>
        <select id="sm" name="semester" class="field block min-h-12">
            <option value="odd" @selected($recap['semester'] === 'odd')>Ganjil</option><option value="even" @selected($recap['semester'] === 'even')>Genap</option>
        </select>
        <label class="block text-[12px] font-medium text-muted" for="mo">Bulan (opsional)</label>
        <input id="mo" type="month" name="month" value="{{ $recap['month'] }}" class="field block min-h-12">
        <button class="btn btn-primary min-h-12 w-full">Tampilkan</button>
    </form>

    @php
        $docPct = (int) round(100 * $recap['documents']['submitted'] / max($recap['documents']['required'], 1));
        $repTotal = max($recap['reports']['submitted'] + $recap['reports']['missing'], 1);
        $repPct = (int) round(100 * $recap['reports']['submitted'] / $repTotal);
    @endphp
    <div class="stagger mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        <div class="rounded-card border border-line bg-white p-4"><p class="text-[11px] font-medium tracking-wide text-muted uppercase">Dokumen terkumpul</p><p class="mt-1 text-[22px] leading-7 font-extrabold tabular-nums">{{ $recap['documents']['submitted'] }}<span class="text-[14px] font-semibold text-muted">/{{ $recap['documents']['required'] }}</span></p>
            <div class="mt-2 h-1.5 rounded-full bg-quiet"><div class="grow-w h-1.5 rounded-full bg-royal" style="width: {{ min($docPct, 100) }}%"></div></div></div>
        <div class="rounded-card border border-line bg-white p-4"><p class="text-[11px] font-medium tracking-wide text-muted uppercase">Terverifikasi</p><p class="mt-1 text-[22px] leading-7 font-extrabold tabular-nums">{{ $recap['documents']['verified'] }}</p>
            <p class="mt-2 text-[12px] text-muted">Terlambat {{ $recap['documents']['late'] }}</p></div>
        <div class="rounded-card border border-line bg-white p-4"><p class="text-[11px] font-medium tracking-wide text-muted uppercase">Laporan terkirim</p><p class="mt-1 text-[22px] leading-7 font-extrabold tabular-nums">{{ $recap['reports']['submitted'] }}</p>
            <div class="mt-2 h-1.5 rounded-full bg-quiet"><div class="grow-w h-1.5 rounded-full bg-jingga" style="width: {{ min($repPct, 100) }}%"></div></div></div>
        <div class="rounded-card border border-line bg-white p-4"><p class="text-[11px] font-medium tracking-wide text-muted uppercase">Belum dilaporkan</p><p class="mt-1 text-[22px] leading-7 font-extrabold tabular-nums">{{ $recap['reports']['missing'] }}</p>
            <p class="mt-2 text-[12px] text-muted">Perlu perbaikan {{ $recap['reports']['needs_revision'] }}</p></div>
    </div>

    <section class="mt-5"><h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Dokumen</h2>
        <a href="{{ route('tentor.dokumen') }}" class="card-lift block rounded-card border border-line bg-white p-4 font-medium text-royal">
            Terkumpul {{ $recap['documents']['submitted'] }} dari {{ $recap['documents']['required'] }} · Terverifikasi {{ $recap['documents']['verified'] }} · Terlambat {{ $recap['documents']['late'] }}</a>
        <ul class="mt-2 space-y-2">
            @foreach ($recap['documents']['items'] as $d)
                <li><a href="{{ route('tentor.dokumen') }}#o{{ $d['id'] }}" class="block rounded-card border border-line bg-white p-3">{{ $d['type'] }} · {{ $d['school'] ?? 'Umum' }}<br><span class="text-muted">{{ $d['status_label'] }} · batas {{ \Carbon\Carbon::parse($d['due_date'])->format('d/m/Y') }}@if ($d['late_label']) · {{ $d['late_label'] }}@endif</span></a></li>
            @endforeach
        </ul>
    </section>

    <section class="mt-5"><h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Kelengkapan administrasi per sekolah</h2>
        <ul class="mt-2 space-y-2">
            @forelse ($recap['completeness'] as $c)
                <li class="rounded-card border border-line bg-white p-3"><b>{{ $c['school'] }}</b> · {{ $c['label'] }} ({{ $c['verified'] }}/{{ $c['required'] }} terverifikasi)
                    @if ($c['missing'])<br><span class="text-muted">Belum terverifikasi: {{ collect($c['missing'])->pluck('name')->implode(', ') }}</span>@endif
                    <div class="mt-2 h-1.5 rounded-full bg-quiet"><div class="grow-w h-1.5 rounded-full bg-royal" style="width: {{ min((int) round(100 * $c['verified'] / max($c['required'], 1)), 100) }}%"></div></div></li>
            @empty<li class="text-muted">Belum ada data.</li>@endforelse
        </ul>
    </section>

    <section class="mt-5"><h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Penugasan dan laporan</h2>
        <p class="rounded-card border border-line bg-white p-3">Pertemuan ditugaskan: {{ $recap['assignments']['total'] }} · Laporan terkirim {{ $recap['reports']['submitted'] }} (terverifikasi {{ $recap['reports']['verified'] }}, perlu perbaikan {{ $recap['reports']['needs_revision'] }}) · Belum dilaporkan {{ $recap['reports']['missing'] }}</p>
        <ul class="mt-2 space-y-2">
            @foreach ($recap['assignments']['items'] as $m)
                <li><a href="{{ route('tentor.jadwal.show', $m['id']) }}" class="block rounded-card border border-line bg-white p-3">{{ \Carbon\Carbon::parse($m['date'])->format('d/m/Y') }} {{ $m['starts_at'] }} · {{ $m['school'] }}</a></li>
            @endforeach
        </ul>
    </section>

    <section class="mt-5"><h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Absensi siswa, nilai, portofolio</h2>
        <p class="rounded-card border border-line bg-white p-3">Hadir {{ $recap['student_attendance']['present'] }} · Izin {{ $recap['student_attendance']['permit'] }} · Sakit {{ $recap['student_attendance']['sick'] }} · Alpa {{ $recap['student_attendance']['absent'] }}<br>Nilai terisi {{ $recap['assessments']['scores'] }} · Portofolio {{ $recap['assessments']['portfolios'] }}</p>
    </section>
</x-layouts.tentor>
