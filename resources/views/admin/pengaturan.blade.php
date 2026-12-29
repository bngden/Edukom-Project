@php
    $create = $errors->create;
    $edit = $errors->edit;
    $tabs = ['all' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif'];
    $kindTabs = collect($kinds)->mapWithKeys(fn ($k) => [$k->slug() => $k->label()])->all();
    $kindUrls = collect($kinds)->mapWithKeys(fn ($k) => [$k->slug() => route('admin.pengaturan', ['daftar' => $k->slug()])])->all();
@endphp
<x-layouts.admin title="Pengaturan">
    @include('admin.partials.settings-nav')

    <x-admin.tabs label="Jenis daftar" :tabs="$kindTabs" :urls="$kindUrls" :active="$kind->slug()" />

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.pengaturan') }}" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="daftar" value="{{ $kind->slug() }}">
            <div role="radiogroup" aria-label="Status" class="flex border-b border-line">
                @foreach ($tabs as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="{{ $value }}" class="peer sr-only" @checked($status === $value) onchange="this.form.submit()">
                        <span class="flex min-h-[44px] items-center border-b-2 border-transparent px-3 text-[14px] font-medium text-muted peer-checked:border-royal peer-checked:text-royal peer-focus-visible:outline-2 peer-focus-visible:outline-royal">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <label>
                <span class="sr-only">Cari nama</span>
                <input type="search" name="cari" value="{{ $search }}" placeholder="Cari nama" class="admin-control w-60">
            </label>
        </form>
        <x-admin.button variant="primary" data-dialog-open="tambah-butir" commandfor="tambah-butir" command="show-modal" class="max-md:w-full">Tambah {{ mb_strtolower($kind->label()) }}</x-admin.button>
    </div>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-5">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any() && ! $create->any() && ! $edit->any())
        <x-admin.alert class="mt-5">{{ $errors->first() }}</x-admin.alert>
    @endif

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-12 text-center text-muted">{{ filled($search) || $status !== 'all' ? 'Tidak ada butir yang cocok.' : 'Belum ada butir.' }}</p>
    @else
        @php($heads = array_keys(array_filter(['Urutan' => $canReorder, 'Nama' => true, 'Awalan kode' => $kind === \App\Enums\DeviceReferenceKind::DeviceType, 'Pemakaian' => true, 'Status' => true, '' => true])))
        <x-admin.table :heads="$heads" class="mt-4">
            @foreach ($items as $item)
                @php($used = $item->usage_count)
                <tr class="align-top">
                    @if ($canReorder)
                        <x-admin.td label="Urutan">
                            <div class="flex items-center">
                                @foreach ([['naik', 'arrow_upward', 'Naikkan', $loop->first], ['turun', 'arrow_downward', 'Turunkan', $loop->last]] as [$dir, $icon, $label, $edge])
                                    <form method="POST" action="{{ route('admin.pengaturan.move', [$item, $dir]) }}">
                                        @csrf
                                        <button type="submit" aria-label="{{ $label }} {{ $item->name }}" @disabled($edge) class="flex size-11 items-center justify-center text-muted hover:text-royal disabled:opacity-30">
                                            <x-icon :name="$icon" class="size-4" />
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </x-admin.td>
                    @endif
                    <x-admin.td label="Nama" strong>{{ $item->name }}</x-admin.td>
                    @if ($kind === \App\Enums\DeviceReferenceKind::DeviceType)
                        <x-admin.td label="Awalan kode" class="tabular-nums">{{ $item->code_prefix ?: '-' }}</x-admin.td>
                    @endif
                    <x-admin.td label="Pemakaian" class="tabular-nums">{{ $used ? "Dipakai {$used}×" : 'Belum dipakai' }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$item->is_active ? 'success' : 'neutral'">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.status></x-admin.td>
                    <x-admin.td label="" :actions="true">
                        <div class="flex flex-wrap items-center justify-end gap-x-4">
                            <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="ubah-{{ $item->id }}" commandfor="ubah-{{ $item->id }}" command="show-modal">Ubah</x-admin.button>
                            <form method="POST" action="{{ route('admin.pengaturan.'.($item->is_active ? 'deactivate' : 'activate'), $item) }}">
                                @csrf
                                <x-admin.button type="submit" variant="link" class="min-h-[44px]">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-admin.button>
                            </form>
                            <span title="{{ $used ? 'Sudah pernah dipakai, hanya dapat dinonaktifkan' : '' }}">
                                <button type="button" data-dialog-open="hapus-{{ $item->id }}" commandfor="hapus-{{ $item->id }}" command="show-modal" aria-label="Hapus {{ $item->name }}" @disabled($used)
                                        class="flex size-11 items-center justify-center text-muted hover:text-danger disabled:opacity-30">
                                    <x-icon name="delete" class="size-5" />
                                </button>
                            </span>
                        </div>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>

        @foreach ($items as $item)
            @php($used = $item->usage_count)
            @php($mine = $edit->any() && (int) old('_edit_id') === $item->id)
            <x-admin.dialog :id="'ubah-'.$item->id" title="Ubah nama" :open-on-load="$mine">
                <form method="POST" action="{{ route('admin.pengaturan.update', $item) }}" class="flex flex-col gap-5" novalidate>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_edit_id" value="{{ $item->id }}">
                    <x-admin.field label="Nama" :error="$mine && $edit->has('name') ? $edit->first('name') : null">
                        <input name="name" required maxlength="150" value="{{ $mine ? old('name') : $item->name }}" class="admin-control" @if ($mine && $edit->has('name')) aria-invalid="true" @endif>
                    </x-admin.field>
                    @if ($item->kind === \App\Enums\DeviceReferenceKind::DeviceType)
                        <x-admin.field label="Awalan kode (opsional, 2-5 huruf kapital)" :error="$mine && $edit->has('code_prefix') ? $edit->first('code_prefix') : null">
                            <input name="code_prefix" maxlength="5" placeholder="LAP" value="{{ $mine ? old('code_prefix') : ($item->code_prefix ?? '') }}" class="admin-control uppercase" @if ($mine && $edit->has('code_prefix')) aria-invalid="true" @endif>
                        </x-admin.field>
                    @endif
                    @if ($item->kind === \App\Enums\DeviceReferenceKind::IssueCategory)
                        <label class="flex min-h-12 items-center gap-3">
                            <input type="checkbox" name="is_damage" value="1" @checked($item->is_damage) class="size-4 accent-royal">
                            <span>Kerusakan (perangkat langsung ditandai Rusak saat dilaporkan)</span>
                        </label>
                    @endif
                    <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Simpan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>

            @unless ($used)
                <x-admin.dialog :id="'hapus-'.$item->id" :title="'Hapus &quot;'.$item->name.'&quot;?'" :width="440">
                    <form method="POST" action="{{ route('admin.pengaturan.destroy', $item) }}" class="flex flex-col gap-4">
                        @csrf
                        @method('DELETE')
                        <p class="text-muted">Butir ini belum pernah dipakai, jadi dapat dihapus permanen.</p>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="danger" data-pending-label="Menghapus…">Hapus</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endunless
        @endforeach
    @endif

    <x-admin.dialog id="tambah-butir" :title="'Tambah '.mb_strtolower($kind->label())" :open-on-load="$create->any()">
        <form method="POST" action="{{ route('admin.pengaturan.store', $kind->slug()) }}" class="flex flex-col gap-5" novalidate>
            @csrf
            <x-admin.field label="Nama" :error="$create->has('name') ? $create->first('name') : null">
                <input name="name" required maxlength="150" value="{{ $create->any() ? old('name') : '' }}" class="admin-control" @if ($create->has('name')) aria-invalid="true" @endif>
            </x-admin.field>
            @if ($kind === \App\Enums\DeviceReferenceKind::DeviceType)
                <x-admin.field label="Awalan kode (opsional, 2-5 huruf kapital)" :error="$create->has('code_prefix') ? $create->first('code_prefix') : null">
                    <input name="code_prefix" maxlength="5" placeholder="LAP" value="{{ $create->any() ? old('code_prefix') : '' }}" class="admin-control uppercase" @if ($create->has('code_prefix')) aria-invalid="true" @endif>
                </x-admin.field>
            @endif
            <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Simpan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
