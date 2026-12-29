@php
    $q = fn (array $extra = []) => array_filter(['jenis' => $type, ...$filters, ...$extra], fn ($v) => filled($v));
    $typeUrls = collect($types)->mapWithKeys(fn ($label, $key) => [$key => route('admin.laporan-ekspor', ['jenis' => $key])])->all();
@endphp
<x-layouts.admin title="Laporan & Ekspor">
    @if (session('status'))<x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>@endif
    @if ($errors->any())<x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>@endif

    <form method="GET" action="{{ route('admin.laporan-ekspor') }}" class="md:w-[320px]">
        <x-admin.field label="Jenis laporan">
            <select name="jenis" class="admin-control" onchange="this.form.submit()">@foreach ($types as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach</select>
        </x-admin.field>
        <noscript><x-admin.button type="submit" class="mt-2">Tampilkan</x-admin.button></noscript>
    </form>

    <form method="GET" action="{{ route('admin.laporan-ekspor') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <input type="hidden" name="jenis" value="{{ $type }}">
        <x-admin.field label="Dari"><input type="date" name="from" value="{{ $filters['from'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Sampai"><input type="date" name="to" value="{{ $filters['to'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Sekolah">
            <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((string) $filters['school_id'] === (string) $s->id)>{{ $s->name }}</option>@endforeach</select>
        </x-admin.field>
        @if ($type === 'participants')
            <x-admin.field label="Kelas">
                <select name="class_id" class="admin-control"><option value="">Semua</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected((string) $filters['class_id'] === (string) $c->id)>{{ $c->school?->name }}, {{ $c->name }} ({{ $c->academic_year }})</option>@endforeach</select>
            </x-admin.field>
        @endif
        @if ($type !== 'documents')
            <x-admin.field label="Kelompok">
                <select name="group_id" class="admin-control"><option value="">Semua</option>@foreach ($groups as $g)<option value="{{ $g->id }}" @selected((string) $filters['group_id'] === (string) $g->id)>{{ $g->label }}</option>@endforeach</select>
            </x-admin.field>
        @endif
        @if ($type !== 'participants')
            <x-admin.field label="Tentor">
                <select name="tutor_id" class="admin-control"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((string) $filters['tutor_id'] === (string) $t->id)>{{ $t->name }}</option>@endforeach</select>
            </x-admin.field>
        @endif
        <x-admin.field label="Status">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach ($statusOptions as $code => $label)<option value="{{ $code }}" @selected((string) $filters['status'] === (string) $code)>{{ $label }}</option>@endforeach</select>
        </x-admin.field>
        <div class="flex items-end"><x-admin.button type="submit" variant="primary" class="max-sm:w-full">Terapkan</x-admin.button></div>
    </form>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <p class="text-muted tabular-nums">{{ $report['total'] }} baris{{ $report['total'] > count($report['rows']) ? ', menampilkan '.count($report['rows']).' pertama' : '' }}.</p>
        <x-admin.button :href="route('admin.laporan-ekspor.export', $q(['format' => 'csv']))">Ekspor lembar kerja (CSV)</x-admin.button>
        <x-admin.button target="_blank" :href="route('admin.laporan-ekspor.export', $q(['format' => 'print']))">Dokumen siap cetak</x-admin.button>
        <form method="POST" action="{{ route('admin.laporan-ekspor.prepare') }}" class="inline">
            @csrf
            <input type="hidden" name="jenis" value="{{ $type }}">
            @foreach (array_filter($filters, fn ($v) => filled($v)) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <x-admin.button type="submit">Siapkan berkas (data besar)</x-admin.button>
        </form>
    </div>
    @if ($limit === null)<p class="mt-1 text-[13px] text-muted">Batas ekspor langsung belum dikonfigurasi Owner.</p>@else<p class="mt-1 text-[13px] text-muted">Ekspor langsung maksimal {{ $limit }} baris; selebihnya persempit penyaring atau siapkan berkas.</p>@endif

    @if ($report['empty'])
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada data pada penyaring ini.</p>
    @else
        <x-admin.table :heads="$report['headers']" class="mt-4">
            @foreach ($report['rows'] as $r)
                <tr class="align-top">
                    @foreach ($r as $i => $c)
                        <x-admin.td :label="$report['headers'][$i] ?? ''" class="tabular-nums">{{ $c }}</x-admin.td>
                    @endforeach
                </tr>
            @endforeach
        </x-admin.table>
    @endif

    @if ($exports->isNotEmpty())
        <x-admin.card title="Berkas ekspor saya" class="mt-6">
            <ul class="divide-y divide-line">
                @foreach ($exports as $e)
                    <li class="flex flex-wrap items-center gap-x-6 py-3">
                        <span class="flex-1">{{ $types[$e->type] }} ({{ $e->format === 'print' ? 'siap cetak' : 'CSV' }})</span>
                        @if ($e->status === 'ready')<a class="text-royal hover:underline" href="{{ route('admin.laporan-ekspor.download', $e) }}">Unduh ({{ $e->row_count }} baris)</a>
                        @elseif ($e->status === 'failed')<x-admin.status tone="danger">Gagal</x-admin.status>
                        @else<x-admin.status tone="info">Sedang disiapkan</x-admin.status>@endif
                    </li>
                @endforeach
            </ul>
        </x-admin.card>
    @endif
</x-layouts.admin>
