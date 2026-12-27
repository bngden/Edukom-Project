@php
    use App\Enums\DeviceStatus;

    $import = session('importResult');
    $formErrors = $errors->any() && old('_form');
    $query = fn (array $extra = []) => array_filter([...$filters, ...$extra]);
@endphp
<x-layouts.admin title="Inventaris">
    <p class="max-w-[72ch] text-muted">
        Setiap unit punya kode aset tetap dan label QR. Perangkat tidak dihapus: yang tidak dipakai lagi dinonaktifkan dan riwayatnya tetap tersimpan.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    @if ($import)
        <div class="mt-4 rounded-card border border-line p-4" role="status">
            <p class="font-medium">Berkas {{ $import['file'] }}: {{ $import['saved'] }} perangkat tersimpan, {{ count($import['rejected']) }} baris ditolak.</p>
            @if ($import['rejected'])
                <ul class="mt-2 list-disc pl-5 text-caption">
                    @foreach ($import['rejected'] as $r)
                        <li>Baris {{ $r['row'] }}{{ $r['serial'] ? ' ('.$r['serial'].')' : '' }}: {{ implode(' ', $r['reasons']) }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <form method="GET" action="{{ route('admin.inventaris') }}" class="mt-5 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="col-span-2 flex flex-col gap-1.5">
            <span class="font-medium">Cari</span>
            <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Nomor seri, kode aset, merek" class="field sm:w-64">
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Jenis</span>
            <select name="device_type_id" class="field">
                <option value="">Semua</option>
                @foreach ($allTypes as $t)
                    <option value="{{ $t->id }}" @selected((int) $filters['device_type_id'] === $t->id)>{{ $t->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Status</span>
            <select name="status" class="field">
                <option value="">Semua</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-span-2 flex flex-col gap-1.5">
            <span class="font-medium">Lokasi</span>
            <select name="location" class="field sm:min-w-[200px]">
                <option value="">Semua</option>
                <option value="office" @selected($filters['location'] === 'office')>Kantor Edukom</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}" @selected((string) $filters['location'] === (string) $school->id)>{{ $school->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn btn-secondary max-sm:col-span-2">Saring</button>
    </form>

    <div class="mt-4 flex flex-wrap gap-3">
        <button type="button" class="btn btn-primary" data-dialog-open="tambah-perangkat" commandfor="tambah-perangkat" command="show-modal">Daftarkan perangkat</button>
        <button type="button" class="btn btn-secondary" data-dialog-open="impor-perangkat" commandfor="impor-perangkat" command="show-modal">Unggah berkas</button>
        <a href="{{ route('admin.inventaris.template') }}" class="btn btn-secondary">Unduh templat</a>
    </div>

    @if ($devices->isEmpty())
        <p class="mt-6 rounded-card border border-line px-6 py-12 text-center text-muted">{{ array_filter($filters) ? 'Tidak ada perangkat yang cocok.' : 'Belum ada perangkat terdaftar.' }}</p>
    @else
        <form method="GET" action="{{ route('admin.inventaris.labels') }}" target="_blank" id="form-label"></form>
        <div class="mt-6 flex items-center justify-between gap-3">
            <p class="text-caption text-muted">{{ $devices->total() }} perangkat</p>
            <button type="submit" form="form-label" class="btn btn-secondary">Cetak label terpilih</button>
        </div>
        <ul class="mt-2 divide-y divide-line rounded-card border border-line">
            @foreach ($devices as $d)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
                    <input type="checkbox" form="form-label" name="ids[]" value="{{ $d->id }}" aria-label="Pilih {{ $d->asset_code }}" class="size-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $d->asset_code }} · {{ $d->type->name }}</p>
                        <p class="text-caption text-muted">{{ $d->brand }} {{ $d->model_name }} · SN {{ $d->serial_number }} · {{ $d->locationLabel() }}</p>
                    </div>
                    <span class="text-caption text-muted">{{ $d->condition->label() }}</span>
                    <x-chip :tone="$d->status->tone()">{{ $d->status->label() }}</x-chip>
                    <div class="flex items-center gap-1">
                        <a href="{{ route('admin.inventaris.labels', ['ids' => $d->id]) }}" target="_blank" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Label</a>
                        @if ($d->status === DeviceStatus::Inactive)
                            <form method="POST" action="{{ route('admin.inventaris.activate', $d) }}">
                                @csrf
                                <button type="submit" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Aktifkan</button>
                            </form>
                        @else
                            <button type="button" data-dialog-open="ubah-{{ $d->id }}" commandfor="ubah-{{ $d->id }}" command="show-modal" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Ubah</button>
                            <form method="POST" action="{{ route('admin.inventaris.deactivate', $d) }}">
                                @csrf
                                <button type="submit" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Nonaktifkan</button>
                            </form>
                        @endif
                    </div>

                    @if ($d->status !== DeviceStatus::Inactive)
                        <dialog id="ubah-{{ $d->id }}" aria-labelledby="judul-ubah-{{ $d->id }}" class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                            <div class="flex flex-col gap-5 p-6">
                                <h2 id="judul-ubah-{{ $d->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah {{ $d->asset_code }}</h2>
                                <form method="POST" action="{{ route('admin.inventaris.status', $d) }}" class="flex items-end gap-3">
                                    @csrf
                                    <label class="flex flex-1 flex-col gap-1.5">
                                        <span class="font-medium">Status</span>
                                        <select name="status" class="field">
                                            @foreach ($settable as $s)
                                                <option value="{{ $s->value }}" @selected($d->status === $s)>{{ $s->label() }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <button type="submit" class="btn btn-secondary">Ubah status</button>
                                </form>
                                <form method="POST" action="{{ route('admin.inventaris.update', $d) }}" class="flex flex-col gap-4" novalidate>
                                    @csrf
                                    @method('PATCH')
                                    @include('admin.partials.device-fields', ['device' => $d])
                                    <div class="flex justify-end gap-3">
                                        <button type="button" class="btn btn-secondary" data-dialog-close>Tutup</button>
                                        <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </dialog>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $devices->links() }}</div>
    @endif

    <dialog id="tambah-perangkat" aria-labelledby="judul-tambah" @if ($formErrors && old('_form') === 'create') data-open-on-load @endif class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.inventaris.store') }}" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <input type="hidden" name="_form" value="create">
            <h2 id="judul-tambah" class="text-[18px] leading-[26px] font-semibold">Daftarkan perangkat</h2>
            @include('admin.partials.device-fields', ['device' => null])
            <p class="text-caption text-muted">Kode aset dibuat otomatis setelah disimpan.</p>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Daftarkan</button>
            </div>
        </form>
    </dialog>

    <dialog id="impor-perangkat" aria-labelledby="judul-impor" class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.inventaris.import') }}" enctype="multipart/form-data" class="flex flex-col gap-4 p-6">
            @csrf
            <h2 id="judul-impor" class="text-[18px] leading-[26px] font-semibold">Unggah berkas perangkat</h2>
            <p class="text-muted">Pakai templat CSV. Lokasi diisi "Kantor Edukom" atau nama sekolah mitra. Baris bermasalah ditampilkan beserta alasannya.</p>
            <input type="file" name="file" accept=".csv,text/csv" required class="field">
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                <button type="submit" class="btn btn-primary" data-pending-label="Mengunggah…">Unggah</button>
            </div>
        </form>
    </dialog>
</x-layouts.admin>
