<x-layouts.admin title="Distribusi">
    <div class="mb-4 flex">
        <x-admin.button variant="primary" :href="route('admin.distribusi.create')" class="max-md:w-full">Buat penugasan</x-admin.button>
    </div>

    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.distribusi') }}" class="grid grid-cols-2 items-end gap-3 lg:flex lg:flex-wrap">
        <x-admin.field label="Status">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Jenis">
            <select name="kind" class="admin-control"><option value="">Semua</option>@foreach ($kinds as $k)<option value="{{ $k->value }}" @selected($filters['kind'] === $k->value)>{{ $k->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Sekolah">
            <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Kurir">
            <select name="courier_id" class="admin-control"><option value="">Semua</option>@foreach ($couriers as $c)<option value="{{ $c->id }}" @selected((int) $filters['courier_id'] === $c->id)>{{ $c->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Dari"><input type="date" name="from" value="{{ $filters['from'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Sampai"><input type="date" name="to" value="{{ $filters['to'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.button type="submit" variant="primary" class="max-lg:col-span-2">Terapkan</x-admin.button>
    </form>

    @if ($assignments->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-12 text-center text-muted">{{ array_filter($filters) ? 'Tidak ada penugasan yang cocok.' : 'Belum ada penugasan distribusi.' }}</p>
    @else
        <x-admin.table :heads="['Nomor', 'Jenis', 'Sekolah', 'Jadwal', 'Kurir', 'Unit dipindai', 'Status', '']" class="mt-4">
            @foreach ($assignments as $a)
                <tr class="align-top">
                    <x-admin.td label="Nomor" strong class="tabular-nums"><a href="{{ route('admin.distribusi.show', $a) }}" class="text-royal hover:underline">{{ $a->number }}</a></x-admin.td>
                    <x-admin.td label="Jenis">{{ $a->kind->label() }}</x-admin.td>
                    <x-admin.td label="Sekolah">{{ $a->school->name }}</x-admin.td>
                    <x-admin.td label="Jadwal" class="tabular-nums">
                        {{ $a->scheduled_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                        @if ($a->schedule_changed_at)<span class="block text-[13px] text-warning">Jadwal berubah</span>@endif
                    </x-admin.td>
                    <x-admin.td label="Kurir">{{ $a->courier->name }}</x-admin.td>
                    <x-admin.td label="Unit dipindai" class="tabular-nums">{{ $a->units_scanned }}/{{ $a->units_total }} unit dipindai</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$a->status->tone()">{{ $a->status->label() }}</x-admin.status></x-admin.td>
                    <x-admin.td label="" :actions="true"><x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.distribusi.show', $a)">Lihat</x-admin.button></x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-4">{{ $assignments->links() }}</div>
    @endif
</x-layouts.admin>
