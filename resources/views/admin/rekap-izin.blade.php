<x-layouts.admin title="Rekap Izin">
    <form method="GET" action="{{ route('admin.rekap-izin') }}" class="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
        <x-admin.field label="Dari"><input type="date" name="from" value="{{ $filters['from'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Sampai"><input type="date" name="to" value="{{ $filters['to'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Tentor" class="max-md:col-span-2">
            <select name="tutor_id" class="admin-control"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((string) $filters['tutor_id'] === (string) $t->id)>{{ $t->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Status kasus" class="max-md:col-span-2">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.button type="submit" variant="primary" class="max-md:col-span-2">Terapkan</x-admin.button>
        <x-admin.button :href="route('admin.rekap-izin.export', array_filter($filters))" class="max-md:col-span-2 md:ml-auto">Ekspor CSV</x-admin.button>
    </form>
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    @if ($threshold === null)
        <p class="mt-3 text-[13px] text-muted">Ambang frekuensi izin belum dikonfigurasi Owner, sehingga penanda tidak ditampilkan.</p>
    @else
        <p class="mt-3 text-[13px] text-muted tabular-nums">Ambang frekuensi izin: lebih dari {{ $threshold }} izin per periode.</p>
    @endif

    @if ($rows->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada izin atau penggantian pada penyaring ini.</p>
    @else
        <x-admin.table :heads="['Tentor', 'Izin', 'Sesi digantikan', 'Sesi menggantikan', 'Keterangan']" class="mt-4">
            @foreach ($rows as $r)
                <tr>
                    <x-admin.td label="Tentor" strong>{{ $r['tutor'] }}</x-admin.td>
                    <x-admin.td label="Izin" class="tabular-nums">{{ $r['leaves'] }}</x-admin.td>
                    <x-admin.td label="Sesi digantikan" class="tabular-nums">{{ $r['replaced_sessions'] }}</x-admin.td>
                    <x-admin.td label="Sesi menggantikan" class="tabular-nums">{{ $r['replacing_sessions'] }}</x-admin.td>
                    <x-admin.td label="Keterangan">@if ($r['over_threshold'])<x-admin.status tone="warning">Melampaui ambang</x-admin.status>@else — @endif</x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
</x-layouts.admin>
