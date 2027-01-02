@php
    use App\Enums\DeviceStatus;

    $import = session('importResult');
    $formErrors = $errors->any() && old('_form');
@endphp
<x-layouts.admin title="Inventaris">
    <div class="mb-4 flex flex-wrap gap-3 max-md:flex-col">
        <x-admin.button variant="primary" data-dialog-open="tambah-perangkat" commandfor="tambah-perangkat" command="show-modal">Daftarkan perangkat</x-admin.button>
        <x-admin.button data-dialog-open="impor-perangkat" commandfor="impor-perangkat" command="show-modal">Unggah berkas</x-admin.button>
        <x-admin.button :href="route('admin.inventaris.template')">Unduh templat</x-admin.button>
    </div>

    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    @if ($import)
        <div class="mb-4 rounded-card border border-line bg-white p-4" role="status">
            <p class="font-medium">Berkas {{ $import['file'] }}: {{ $import['saved'] }} perangkat tersimpan, {{ count($import['rejected']) }} baris ditolak.</p>
            @if ($import['rejected'])
                <ul class="mt-2 list-disc pl-5 text-[13px]">
                    @foreach ($import['rejected'] as $r)
                        <li>Baris {{ $r['row'] }}{{ $r['serial'] ? ' ('.$r['serial'].')' : '' }}: {{ implode(' ', $r['reasons']) }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <form method="GET" action="{{ route('admin.inventaris') }}" class="grid grid-cols-2 items-end gap-3 lg:flex lg:flex-wrap">
        <x-admin.field label="Cari" class="max-lg:col-span-2"><input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Nomor seri, kode aset, merek" class="admin-control lg:w-64"></x-admin.field>
        <x-admin.field label="Jenis">
            <select name="device_type_id" class="admin-control"><option value="">Semua</option>@foreach ($allTypes as $t)<option value="{{ $t->id }}" @selected((int) $filters['device_type_id'] === $t->id)>{{ $t->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Status">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Lokasi" class="max-lg:col-span-2">
            <select name="location" class="admin-control lg:min-w-[200px]">
                <option value="">Semua</option>
                <option value="office" @selected($filters['location'] === 'office')>Kantor Edukom</option>
                @foreach ($schools as $school)<option value="{{ $school->id }}" @selected((string) $filters['location'] === (string) $school->id)>{{ $school->name }}</option>@endforeach
            </select>
        </x-admin.field>
        <x-admin.button type="submit" variant="primary" class="max-lg:col-span-2">Saring</x-admin.button>
    </form>

    @if ($devices->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-12 text-center text-muted">{{ array_filter($filters) ? 'Tidak ada perangkat yang cocok.' : 'Belum ada perangkat terdaftar.' }}</p>
    @else
        <form method="GET" action="{{ route('admin.inventaris.labels') }}" target="_blank" id="form-label"></form>
        <div class="mt-4 flex items-center justify-between gap-3">
            <p class="text-[13px] text-muted tabular-nums">{{ $devices->total() }} perangkat</p>
            <x-admin.button type="submit" form="form-label">Cetak label terpilih</x-admin.button>
        </div>
        <x-admin.table :heads="['', 'Kode aset', 'Perangkat', 'Nomor seri', 'Lokasi', 'Kondisi', 'Status', '']" class="mt-3">
            @foreach ($devices as $d)
                <tr class="align-top">
                    <x-admin.td label=""><input type="checkbox" form="form-label" name="ids[]" value="{{ $d->id }}" aria-label="Pilih {{ $d->asset_code }}" class="size-4 accent-royal"></x-admin.td>
                    <x-admin.td label="Kode aset" strong class="tabular-nums">{{ $d->asset_code }}</x-admin.td>
                    <x-admin.td label="Perangkat">{{ $d->type->name }}, {{ $d->brand }} {{ $d->model_name }}</x-admin.td>
                    <x-admin.td label="Nomor seri" class="tabular-nums">SN {{ $d->serial_number }}</x-admin.td>
                    <x-admin.td label="Lokasi">{{ $d->locationLabel() }}</x-admin.td>
                    <x-admin.td label="Kondisi">{{ $d->condition->label() }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$d->status->tone()" strong>{{ $d->status->label() }}</x-admin.status></x-admin.td>
                    <x-admin.td label="" :actions="true">
                        <div class="flex flex-wrap items-center justify-end gap-x-4">
                            <x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.inventaris.labels', ['ids' => $d->id])" target="_blank">Label</x-admin.button>
                            @if ($d->status === DeviceStatus::Inactive)
                                <form method="POST" action="{{ route('admin.inventaris.activate', $d) }}">@csrf<x-admin.button type="submit" variant="link" class="min-h-[44px]">Aktifkan</x-admin.button></form>
                            @else
                                <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="ubah-{{ $d->id }}" commandfor="ubah-{{ $d->id }}" command="show-modal">Ubah</x-admin.button>
                                <form method="POST" action="{{ route('admin.inventaris.deactivate', $d) }}">@csrf<x-admin.button type="submit" variant="link-danger" class="min-h-[44px]">Nonaktifkan</x-admin.button></form>
                            @endif
                        </div>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-4">{{ $devices->links() }}</div>

        @foreach ($devices as $d)
            @if ($d->status !== DeviceStatus::Inactive)
                <x-admin.dialog :id="'ubah-'.$d->id" :title="'Ubah '.$d->asset_code">
                    <form method="POST" action="{{ route('admin.inventaris.status', $d) }}" class="flex items-end gap-3">
                        @csrf
                        <x-admin.field label="Status" class="flex-1">
                            <select name="status" class="admin-control">@foreach ($settable as $s)<option value="{{ $s->value }}" @selected($d->status === $s)>{{ $s->label() }}</option>@endforeach</select>
                        </x-admin.field>
                        <x-admin.button type="submit">Ubah status</x-admin.button>
                    </form>
                    <form method="POST" action="{{ route('admin.inventaris.update', $d) }}" class="flex flex-col gap-4" novalidate>
                        @csrf
                        @method('PATCH')
                        @include('admin.partials.device-fields', ['device' => $d])
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Tutup</x-admin.button>
                            <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Simpan</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endif
        @endforeach
    @endif

    <x-admin.dialog id="tambah-perangkat" title="Daftarkan perangkat" :open-on-load="$formErrors && old('_form') === 'create'">
        <form method="POST" action="{{ route('admin.inventaris.store') }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="_form" value="create">
            @include('admin.partials.device-fields', ['device' => null])
            <p class="text-[13px] text-muted">Kode aset dibuat otomatis setelah disimpan.</p>
            <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Daftarkan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>

    <x-admin.dialog id="impor-perangkat" title="Unggah berkas perangkat">
        <form method="POST" action="{{ route('admin.inventaris.import') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf
            <p class="text-muted">Pakai templat CSV. Lokasi diisi "Kantor Edukom" atau nama sekolah mitra. Baris bermasalah ditampilkan beserta alasannya.</p>
            <input type="file" name="file" accept=".csv,text/csv" required class="admin-control h-auto py-2">
            <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" data-pending-label="Mengunggah…">Unggah</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
