@php
    use App\Support\Format;

    $stat = fn (string $label, $value, ?string $hint = null) => compact('label', 'value', 'hint');
    $cards = [
        $stat('Sekolah aktif', $d['schools']),
        $stat('Siswa (unik)', $d['students']),
        $stat('Kelompok', $d['groups']),
        $stat('Pertemuan', $d['meetings'], 'tidak termasuk yang dibatalkan'),
        $stat('Laporan terkirim', $d['reports'], 'terpisah dari jumlah Pertemuan'),
        $stat('Terlaksana', $d['reports_held']),
        $stat('Tidak terlaksana', $d['reports_not_held']),
        $stat('Terverifikasi', $d['reports_verified']),
        $stat('Belum dilaporkan', $d['reports_missing']),
        $stat('Materi rencana terisi', $d['lesson_plans']['filled'].' / '.$d['lesson_plans']['total']),
    ];
@endphp
<x-layouts.owner title="Ringkasan Pembelajaran">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-muted">Data diambil {{ Format::dateTime($d['fetched_at']) }}. Dashboard hanya untuk dilihat.</p>
        <a href="{{ route('owner.pembelajaran') }}" class="link">Daftar laporan Pertemuan</a>
    </div>

    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('owner.pembelajaran.ringkasan') }}" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Dari</span><input type="date" name="from" value="{{ $filters['from'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sampai</span><input type="date" name="to" value="{{ $filters['to'] }}" class="field"></label>
        @foreach (['school_id' => ['Sekolah', $schools], 'program_id' => ['Program', $programs], 'group_id' => ['Kelompok', $groups], 'tutor_id' => ['Tentor', $tutors]] as $name => [$label, $options])
            <label class="flex flex-col gap-1.5"><span class="font-medium">{{ $label }}</span>
                <select name="{{ $name }}" class="field"><option value="">Semua</option>@foreach ($options as $o)<option value="{{ $o->id }}" @selected((int) $filters[$name] === $o->id)>{{ $o->name }}</option>@endforeach</select></label>
        @endforeach
        <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas">Saring</button>
    </form>

    <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($cards as $c)
            <div class="rounded-card border border-line bg-white px-4 py-3">
                <dt class="text-caption text-muted">{{ $c['label'] }}</dt>
                <dd class="text-[22px] leading-8 font-semibold">{{ $c['value'] }}</dd>
                @if ($c['hint'])<dd class="text-caption text-muted">{{ $c['hint'] }}</dd>@endif
            </div>
        @endforeach
    </dl>

    <h3 class="mt-8 font-semibold">Kesiapan perangkat Pertemuan mendatang</h3>
    <ul class="mt-3 flex flex-wrap gap-2">
        @foreach ($d['readiness'] as $r)<li><x-chip>{{ $r['label'] }}: {{ $r['count'] }}</x-chip></li>@endforeach
    </ul>

    <h3 class="mt-8 font-semibold">Kelengkapan dokumen administrasi tentor per sekolah</h3>
    @if ($d['documents']['schools']->isEmpty())
        <p class="mt-3 rounded-card border border-line bg-white px-5 py-6 text-muted">Belum ada kewajiban dokumen.</p>
    @else
        <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
            @foreach ($d['documents']['schools'] as $s)
                <li class="flex items-center justify-between gap-4 px-5 py-3"><span class="font-medium">{{ $s['school'] }}</span><span>{{ $s['verified'] }} dari {{ $s['total'] }} terverifikasi</span></li>
            @endforeach
        </ul>
        @if ($d['documents']['pending']->isNotEmpty())
            <h4 class="mt-5 font-medium">Dokumen yang belum terverifikasi</h4>
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($d['documents']['pending']->take(50) as $p)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3"><span>{{ $p['tutor'] }} · {{ $p['type'] }} · {{ $p['school'] }}</span><x-chip tone="warning">{{ $p['label'] }}</x-chip></li>
                @endforeach
            </ul>
        @endif
    @endif

    <h3 class="mt-8 font-semibold">Butir tindak lanjut yang dieskalasi</h3>
    @if ($d['escalated']->isEmpty())
        <p class="mt-3 rounded-card border border-line bg-white px-5 py-6 text-muted">Tidak ada butir yang dieskalasi.</p>
    @else
        <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
            @foreach ($d['escalated'] as $e)
                <li class="px-5 py-3"><a class="link" href="{{ route('owner.eskalasi', ['tab' => 'tanpa-pengganti']) }}">{{ $e->originalTutor?->name }} · {{ $e->meeting?->school?->name }} · {{ $e->meeting?->date?->translatedFormat('j M Y') }}</a></li>
            @endforeach
        </ul>
    @endif
    <p class="mt-3 text-caption text-muted">{{ $d['follow_ups']['open'] }} butir Daftar Tindak Lanjut masih terbuka di Admin.</p>
</x-layouts.owner>
