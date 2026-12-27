@php
    $create = $errors->create;
    $edit = $errors->edit;
    $tabs = ['all' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif'];
    $query = fn (array $extra = []) => array_filter(['daftar' => $kind->slug(), 'status' => $status === 'all' ? null : $status, 'cari' => $search, ...$extra]);
@endphp
<x-layouts.admin title="Pengaturan">
    @include('admin.partials.settings-nav')
    <p class="max-w-[72ch] text-muted">
        Daftar rujukan yang dipakai pada pengadaan, inventaris, dan laporan kendala perangkat. Butir yang sudah dipakai tidak dapat dihapus,
        hanya dinonaktifkan; data lama tetap menampilkannya dan pilihan baru tidak.
    </p>

    <nav aria-label="Jenis daftar" class="mt-5 flex gap-1 border-b border-line">
        @foreach ($kinds as $k)
            <a href="{{ route('admin.pengaturan', ['daftar' => $k->slug()]) }}" @if ($k === $kind) aria-current="page" @endif
               @class(['-mb-px border-b-2 px-3 py-2 font-medium', 'border-royal text-royal' => $k === $kind, 'border-transparent text-muted hover:text-ink' => $k !== $kind])>
                {{ $k->label() }}
            </a>
        @endforeach
    </nav>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.pengaturan') }}" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="daftar" value="{{ $kind->slug() }}">
            <div role="radiogroup" aria-label="Status" class="flex rounded-control bg-quiet p-1">
                @foreach ($tabs as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="{{ $value }}" class="peer sr-only" @checked($status === $value) onchange="this.form.submit()">
                        <span class="block rounded-[9px] px-3.5 py-1.5 font-medium text-muted transition-colors peer-checked:bg-white peer-checked:text-ink peer-checked:shadow-sm peer-focus-visible:outline-2 peer-focus-visible:outline-royal">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <label class="relative">
                <span class="sr-only">Cari nama</span>
                <input type="search" name="cari" value="{{ $search }}" placeholder="Cari nama" class="field h-10 w-60">
            </label>
        </form>
        <button type="button" class="btn btn-primary" data-dialog-open="tambah-butir" commandfor="tambah-butir" command="show-modal">Tambah {{ mb_strtolower($kind->label()) }}</button>
    </div>

    @if (session('status'))
        <x-alert tone="success" class="mt-5">{{ session('status') }}</x-alert>
    @endif
    @if ($errors->any() && ! $create->any() && ! $edit->any())
        <x-alert class="mt-5">{{ $errors->first() }}</x-alert>
    @endif

    @if ($items->isEmpty())
        <p class="mt-6 rounded-card border border-line px-6 py-12 text-center text-muted">{{ filled($search) || $status !== 'all' ? 'Tidak ada butir yang cocok.' : 'Belum ada butir.' }}</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-card border border-line">
            @foreach ($items as $item)
                @php($used = $item->usage_count)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-4 sm:flex-nowrap">
                    @if ($canReorder)
                        <div class="flex shrink-0 flex-col">
                            @foreach ([['naik', 'arrow_upward', 'Naikkan', $loop->first], ['turun', 'arrow_downward', 'Turunkan', $loop->last]] as [$dir, $icon, $label, $edge])
                                <form method="POST" action="{{ route('admin.pengaturan.move', [$item, $dir]) }}">
                                    @csrf
                                    <button type="submit" aria-label="{{ $label }} {{ $item->name }}" @disabled($edge)
                                            class="flex size-7 items-center justify-center rounded-full text-muted hover:bg-quiet hover:text-ink disabled:opacity-30">
                                        <x-icon :name="$icon" class="size-4" />
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @endif

                    <p @class(['min-w-0 flex-1 font-medium', 'text-muted' => ! $item->is_active])>
                        {{ $item->name }}
                        @if ($item->kind === \App\Enums\DeviceReferenceKind::DeviceType && $item->code_prefix)
                            <span class="ml-2 inline-block rounded-full bg-quiet px-2.5 py-1 text-caption font-medium text-muted">{{ $item->code_prefix }}</span>
                        @endif
                    </p>
                    <span class="w-24 shrink-0 text-caption text-muted">{{ $used ? "Dipakai {$used}×" : 'Belum dipakai' }}</span>
                    <x-chip :tone="$item->is_active ? 'success' : 'neutral'" class="w-20 justify-center">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</x-chip>

                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" data-dialog-open="ubah-{{ $item->id }}" commandfor="ubah-{{ $item->id }}" command="show-modal" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Ubah</button>
                        <form method="POST" action="{{ route('admin.pengaturan.'.($item->is_active ? 'deactivate' : 'activate'), $item) }}">
                            @csrf
                            <button type="submit" class="btn h-9 w-28 px-3 text-muted hover:bg-quiet hover:text-ink">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                        <span title="{{ $used ? 'Sudah pernah dipakai, hanya dapat dinonaktifkan' : '' }}">
                            <button type="button" data-dialog-open="hapus-{{ $item->id }}" commandfor="hapus-{{ $item->id }}" command="show-modal" aria-label="Hapus {{ $item->name }}" @disabled($used)
                                    class="flex size-9 items-center justify-center rounded-full text-muted hover:bg-danger-bg hover:text-danger disabled:opacity-30">
                                <x-icon name="delete" class="size-5" />
                            </button>
                        </span>
                    </div>

                    @php($mine = $edit->any() && (int) old('_edit_id') === $item->id)
                    <dialog id="ubah-{{ $item->id }}" aria-labelledby="judul-ubah-{{ $item->id }}" class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40" @if ($mine) data-open-on-load @endif>
                        <form method="POST" action="{{ route('admin.pengaturan.update', $item) }}" class="flex flex-col gap-5 p-6" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_edit_id" value="{{ $item->id }}">
                            <h2 id="judul-ubah-{{ $item->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah nama</h2>
                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Nama</span>
                                <input name="name" required maxlength="150" value="{{ $mine ? old('name') : $item->name }}" class="field" @if ($mine && $edit->has('name')) aria-invalid="true" @endif>
                                @if ($mine && $edit->has('name'))<span class="text-caption text-danger">{{ $edit->first('name') }}</span>@endif
                            </label>
                            @if ($item->kind === \App\Enums\DeviceReferenceKind::DeviceType)
                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">Awalan kode (opsional, 2–5 huruf kapital)</span>
                                    <input name="code_prefix" maxlength="5" placeholder="Misal: LAP" value="{{ $mine ? old('code_prefix') : ($item->code_prefix ?? '') }}" class="field" @if ($mine && $edit->has('code_prefix')) aria-invalid="true" @endif>
                                    <span class="text-caption text-muted">Kosongkan untuk menghapus awalan; ubah nama tanpa mengisi ini tidak menghapusnya.</span>
                                    @if ($mine && $edit->has('code_prefix'))<span class="text-caption text-danger">{{ $edit->first('code_prefix') }}</span>@endif
                                </label>
                            @endif
                            @if ($item->kind === \App\Enums\DeviceReferenceKind::IssueCategory)
                                <label class="flex min-h-12 items-center gap-3">
                                    <input type="checkbox" name="is_damage" value="1" @checked($item->is_damage)>
                                    <span>Kerusakan (perangkat langsung ditandai Rusak saat dilaporkan)</span>
                                </label>
                            @endif
                            <div class="flex justify-end gap-3">
                                <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                                <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Simpan</button>
                            </div>
                        </form>
                    </dialog>

                    @unless ($used)
                        <dialog id="hapus-{{ $item->id }}" aria-labelledby="judul-hapus-{{ $item->id }}" class="m-auto w-[min(440px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                            <form method="POST" action="{{ route('admin.pengaturan.destroy', $item) }}" class="flex flex-col gap-4 p-6">
                                @csrf
                                @method('DELETE')
                                <h2 id="judul-hapus-{{ $item->id }}" class="text-[18px] leading-[26px] font-semibold">Hapus "{{ $item->name }}"?</h2>
                                <p class="text-muted">Butir ini belum pernah dipakai, jadi dapat dihapus permanen.</p>
                                <div class="flex justify-end gap-3">
                                    <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                                    <button type="submit" class="btn btn-danger" data-pending-label="Menghapus…">Hapus</button>
                                </div>
                            </form>
                        </dialog>
                    @endunless
                </li>
            @endforeach
        </ul>
    @endif

    <dialog id="tambah-butir" aria-labelledby="judul-tambah" @if ($create->any()) data-open-on-load @endif class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.pengaturan.store', $kind->slug()) }}" class="flex flex-col gap-5 p-6" novalidate>
            @csrf
            <h2 id="judul-tambah" class="text-[18px] leading-[26px] font-semibold">Tambah {{ mb_strtolower($kind->label()) }}</h2>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Nama</span>
                <input name="name" required maxlength="150" value="{{ $create->any() ? old('name') : '' }}" class="field" @if ($create->has('name')) aria-invalid="true" @endif>
                @if ($create->has('name'))<span class="text-caption text-danger">{{ $create->first('name') }}</span>@endif
            </label>
            @if ($kind === \App\Enums\DeviceReferenceKind::DeviceType)
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Awalan kode (opsional, 2–5 huruf kapital)</span>
                    <input name="code_prefix" maxlength="5" placeholder="Misal: LAP" value="{{ $create->any() ? old('code_prefix') : '' }}" class="field" @if ($create->has('code_prefix')) aria-invalid="true" @endif>
                    <span class="text-caption text-muted">Format kode aset: AWALAN-NOMOR (contoh LAP-000001)</span>
                    @if ($create->has('code_prefix'))<span class="text-caption text-danger">{{ $create->first('code_prefix') }}</span>@endif
                </label>
            @endif
            <div class="flex justify-end gap-3">
                <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Tambah</button>
            </div>
        </form>
    </dialog>
</x-layouts.admin>
