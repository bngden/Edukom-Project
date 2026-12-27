@php
    $q = fn (array $extra = []) => array_filter(['jenis' => $type, ...$filters, ...$extra], fn ($v) => filled($v));
@endphp
<x-layouts.admin title="Laporan & Ekspor">
    <p class="max-w-[72ch] text-muted">Cari dan saring laporan rinci, lalu ekspor ke lembar kerja (CSV) atau dokumen siap cetak. Setiap ekspor mencatat judul, penyaring, nama pengekspor, dan waktu ekspor.</p>

    @if (session('status'))<x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>@endif
    @if ($errors->any())<x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>@endif

    <nav aria-label="Jenis laporan" class="mt-5 flex flex-wrap gap-1 border-b border-line">
        @foreach ($types as $key => $label)
            <a href="{{ route('admin.laporan-ekspor', ['jenis' => $key]) }}" @if ($type === $key) aria-current="page" @endif
               class="px-4 py-2.5 {{ $type === $key ? 'border-b-2 border-primary font-semibold' : 'text-muted' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.laporan-ekspor') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <input type="hidden" name="jenis" value="{{ $type }}">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Dari</span><input type="date" name="from" value="{{ $filters['from'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sampai</span><input type="date" name="to" value="{{ $filters['to'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((string) $filters['school_id'] === (string) $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        @if ($type === 'participants')
            <label class="flex flex-col gap-1.5"><span class="font-medium">Kelas</span>
                <select name="class_id" class="field"><option value="">Semua</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((string) $filters['class_id'] === (string) $c->id)>{{ $c->name }} ({{ $c->academic_year }})</option>@endforeach</select></label>
        @endif
        @if ($type !== 'documents')
            <label class="flex flex-col gap-1.5"><span class="font-medium">Kelompok</span>
                <select name="group_id" class="field"><option value="">Semua</option>@foreach ($groups as $g)<option value="{{ $g->id }}" @selected((string) $filters['group_id'] === (string) $g->id)>{{ $g->label }}</option>@endforeach</select></label>
        @endif
        @if ($type !== 'participants')
            <label class="flex flex-col gap-1.5"><span class="font-medium">Tentor</span>
                <select name="tutor_id" class="field"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((string) $filters['tutor_id'] === (string) $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        @endif
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span><select name="status" class="field"><option value="">Semua</option>@foreach ($statusOptions as $code => $label)<option value="{{ $code }}" @selected((string) $filters['status'] === (string) $code)>{{ $label }}</option>@endforeach</select></label>
        <div class="flex items-end"><button type="submit" class="btn btn-primary">Terapkan</button></div>
    </form>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <p class="text-muted">{{ $report['total'] }} baris{{ $report['total'] > count($report['rows']) ? ', menampilkan '.count($report['rows']).' pertama' : '' }}.</p>
        <a class="btn btn-secondary" href="{{ route('admin.laporan-ekspor.export', $q(['format' => 'csv'])) }}">Ekspor lembar kerja (CSV)</a>
        <a class="btn btn-secondary" target="_blank" href="{{ route('admin.laporan-ekspor.export', $q(['format' => 'print'])) }}">Dokumen siap cetak</a>
        <form method="POST" action="{{ route('admin.laporan-ekspor.prepare') }}" class="inline">
            @csrf
            <input type="hidden" name="jenis" value="{{ $type }}">
            @foreach (array_filter($filters, fn ($v) => filled($v)) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <button type="submit" class="btn btn-secondary">Siapkan berkas (data besar)</button>
        </form>
    </div>
    @if ($limit === null)<p class="mt-1 text-caption text-muted">Batas ekspor langsung belum dikonfigurasi Owner.</p>@else<p class="mt-1 text-caption text-muted">Ekspor langsung maksimal {{ $limit }} baris; selebihnya persempit penyaring atau siapkan berkas.</p>@endif

    @if ($report['empty'])
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada data pada penyaring ini.</p>
    @else
        <div class="mt-4 overflow-x-auto rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="bg-surface-2"><tr>@foreach ($report['headers'] as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-line">@foreach ($report['rows'] as $r)<tr>@foreach ($r as $c)<td class="px-4 py-3">{{ $c }}</td>@endforeach</tr>@endforeach</tbody>
            </table>
        </div>
    @endif

    @if ($exports->isNotEmpty())
        <h2 class="mt-8 text-[16px] font-semibold">Berkas ekspor saya</h2>
        <ul class="mt-2 divide-y divide-line rounded-card border border-line">
            @foreach ($exports as $e)
                <li class="flex flex-wrap items-center gap-x-6 px-5 py-3">
                    <span class="flex-1">{{ $types[$e->type] }} ({{ $e->format === 'print' ? 'siap cetak' : 'CSV' }})</span>
                    @if ($e->status === 'ready')<a class="underline" href="{{ route('admin.laporan-ekspor.download', $e) }}">Unduh ({{ $e->row_count }} baris)</a>
                    @elseif ($e->status === 'failed')<x-chip tone="danger">Gagal</x-chip>
                    @else<x-chip tone="info">Sedang disiapkan</x-chip>@endif
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
