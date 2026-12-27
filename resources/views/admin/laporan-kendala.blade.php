<x-layouts.admin title="Laporan Kendala">
    <div class="mb-4 flex">
        <x-admin.button variant="primary" data-dialog-open="buat-laporan" commandfor="buat-laporan" command="show-modal" class="max-md:w-full">Buat laporan</x-admin.button>
    </div>

    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.laporan-kendala') }}" class="grid grid-cols-2 items-end gap-3 lg:flex lg:flex-wrap">
        <x-admin.field label="Status" class="max-lg:col-span-2">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Sekolah" class="max-lg:col-span-2">
            <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $school)<option value="{{ $school->id }}" @selected((int) $filters['school_id'] === $school->id)>{{ $school->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Dari tanggal"><input type="date" name="from" value="{{ $filters['from'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Sampai tanggal"><input type="date" name="to" value="{{ $filters['to'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <label class="flex min-h-[44px] items-center gap-2.5 max-lg:col-span-2"><input type="checkbox" name="priority" value="1" @checked($filters['priority']) class="size-4 accent-royal"><span>Lewat batas verifikasi</span></label>
        <x-admin.button type="submit" variant="primary" class="max-lg:col-span-2">Terapkan</x-admin.button>
    </form>

    @if ($reports->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-12 text-center text-muted">{{ array_filter($filters) ? 'Tidak ada laporan yang cocok.' : 'Belum ada laporan kendala.' }}</p>
    @else
        <x-admin.table :heads="['Nomor', 'Perangkat', 'Kategori', 'Lokasi', 'Pelapor', 'Dilaporkan', 'Status', '']" class="mt-4">
            @foreach ($reports as $r)
                <tr class="align-top">
                    <x-admin.td label="Nomor" strong class="tabular-nums"><a href="{{ route('admin.laporan-kendala.show', $r) }}" class="text-royal hover:underline">{{ $r->number }}</a></x-admin.td>
                    <x-admin.td label="Perangkat" class="tabular-nums">{{ $r->device->asset_code }}</x-admin.td>
                    <x-admin.td label="Kategori">{{ $r->category->name }}</x-admin.td>
                    <x-admin.td label="Lokasi">{{ $r->school?->name ?? 'Kantor Edukom' }}</x-admin.td>
                    <x-admin.td label="Pelapor">{{ $r->reporter->name }}</x-admin.td>
                    <x-admin.td label="Dilaporkan" class="tabular-nums">
                        {{ $r->reported_at->translatedFormat('j M Y H:i') }}
                        @if (\App\Domain\Inventory\DeviceIssues::isOverdue($r))<span class="block text-[13px] text-danger">Lewat batas verifikasi</span>@endif
                    </x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$r->status->tone()">{{ $r->status->label() }}</x-admin.status></x-admin.td>
                    <x-admin.td label="" :actions="true"><x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.laporan-kendala.show', $r)">Tinjau</x-admin.button></x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-4">{{ $reports->links() }}</div>
    @endif

    <x-admin.dialog id="buat-laporan" title="Buat laporan">
        <form method="POST" action="{{ route('admin.laporan-kendala.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf
            <x-admin.field label="Perangkat">
                <select name="device_id" class="admin-control" required><option value="">Pilih perangkat</option>@foreach ($devices as $d)<option value="{{ $d->id }}">{{ $d->asset_code }} — {{ $d->brand }} {{ $d->model_name }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.field label="Kategori">
                <select name="category_id" class="admin-control" required><option value="">Pilih kategori</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.field label="Uraian"><textarea name="description" rows="3" class="admin-control h-auto py-2.5" required maxlength="2000"></textarea></x-admin.field>
            <x-admin.field label="Foto (opsional, JPG/PNG maks. 5 MB)"><input type="file" name="photo" accept="image/jpeg,image/png" class="admin-control h-auto py-2"></x-admin.field>
            <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary">Kirim laporan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
