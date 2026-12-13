<x-layouts.tentor title="Rekap administrasi" active="akun">
    <a href="{{ route('tentor.akun') }}" class="inline-flex min-h-12 items-center underline">← Akun</a>
    <h1 class="text-[20px] leading-7 font-semibold">Rekap administrasi saya</h1>
    <form method="get" class="mt-3 space-y-2">
        <label class="block font-medium" for="ay">Tahun ajaran</label>
        <input id="ay" name="academic_year" value="{{ $recap['academic_year'] }}" class="block min-h-12 w-full rounded-card border border-line px-3" placeholder="2026/2027">
        <label class="block font-medium" for="sm">Semester</label>
        <select id="sm" name="semester" class="block min-h-12 w-full rounded-card border border-line px-3">
            <option value="odd" @selected($recap['semester'] === 'odd')>Ganjil</option><option value="even" @selected($recap['semester'] === 'even')>Genap</option>
        </select>
        <label class="block font-medium" for="mo">Bulan (opsional)</label>
        <input id="mo" type="month" name="month" value="{{ $recap['month'] }}" class="block min-h-12 w-full rounded-card border border-line px-3">
        <button class="btn btn-primary min-h-12 w-full">Tampilkan</button>
    </form>

    <section class="mt-5"><h2 class="font-semibold">Dokumen</h2>
        <a href="{{ route('tentor.dokumen') }}" class="block rounded-card border border-line bg-white p-4 underline">
            Terkumpul {{ $recap['documents']['submitted'] }} dari {{ $recap['documents']['required'] }} · Terverifikasi {{ $recap['documents']['verified'] }} · Terlambat {{ $recap['documents']['late'] }}</a>
        <ul class="mt-2 space-y-2">
            @foreach ($recap['documents']['items'] as $d)
                <li><a href="{{ route('tentor.dokumen') }}#o{{ $d['id'] }}" class="block rounded-card border border-line bg-white p-3">{{ $d['type'] }} · {{ $d['school'] ?? 'Umum' }}<br><span class="text-muted">{{ $d['status_label'] }} · batas {{ \Carbon\Carbon::parse($d['due_date'])->format('d/m/Y') }}@if ($d['late_label']) · {{ $d['late_label'] }}@endif</span></a></li>
            @endforeach
        </ul>
    </section>

    <section class="mt-5"><h2 class="font-semibold">Kelengkapan administrasi per sekolah</h2>
        <ul class="mt-2 space-y-2">
            @forelse ($recap['completeness'] as $c)
                <li class="rounded-card border border-line bg-white p-3"><b>{{ $c['school'] }}</b> · {{ $c['label'] }} ({{ $c['verified'] }}/{{ $c['required'] }} terverifikasi)
                    @if ($c['missing'])<br><span class="text-muted">Belum terverifikasi: {{ collect($c['missing'])->pluck('name')->implode(', ') }}</span>@endif</li>
            @empty<li class="text-muted">Belum ada data.</li>@endforelse
        </ul>
    </section>

    <section class="mt-5"><h2 class="font-semibold">Penugasan dan laporan</h2>
        <p class="rounded-card border border-line bg-white p-3">Pertemuan ditugaskan: {{ $recap['assignments']['total'] }} · Laporan terkirim {{ $recap['reports']['submitted'] }} (terverifikasi {{ $recap['reports']['verified'] }}, perlu perbaikan {{ $recap['reports']['needs_revision'] }}) · Belum dilaporkan {{ $recap['reports']['missing'] }}</p>
        <ul class="mt-2 space-y-2">
            @foreach ($recap['assignments']['items'] as $m)
                <li><a href="{{ route('tentor.jadwal.show', $m['id']) }}" class="block rounded-card border border-line bg-white p-3">{{ \Carbon\Carbon::parse($m['date'])->format('d/m/Y') }} {{ $m['starts_at'] }} · {{ $m['school'] }}</a></li>
            @endforeach
        </ul>
    </section>

    <section class="mt-5"><h2 class="font-semibold">Absensi siswa, nilai, portofolio</h2>
        <p class="rounded-card border border-line bg-white p-3">Hadir {{ $recap['student_attendance']['present'] }} · Izin {{ $recap['student_attendance']['permit'] }} · Sakit {{ $recap['student_attendance']['sick'] }} · Alpa {{ $recap['student_attendance']['absent'] }}<br>Nilai terisi {{ $recap['assessments']['scores'] }} · Portofolio {{ $recap['assessments']['portfolios'] }}</p>
    </section>
</x-layouts.tentor>
