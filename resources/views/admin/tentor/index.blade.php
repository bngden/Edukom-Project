@php
    $tutorBag = $errors->getBag('tutor');
    $val = fn (string $f) => $tutorBag->any() ? old($f) : '';
@endphp
<x-layouts.admin title="Tentor">
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <form method="GET" class="flex flex-col gap-3 md:flex-row md:items-end">
                <x-admin.field label="Cari tentor" class="md:w-[280px]">
                    <input name="search" value="{{ $search }}" placeholder="Nama atau kode tentor" class="admin-control">
                </x-admin.field>
                <x-admin.field label="Status" class="md:w-[180px]">
                    <select name="status" class="admin-control">
                        <option value="">Semua</option>
                        <option value="active" @selected($status === 'active')>Aktif</option>
                        <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    </select>
                </x-admin.field>
                <x-admin.button type="submit" class="max-md:w-full md:shrink-0">Terapkan</x-admin.button>
            </form>
            <x-admin.button variant="primary" data-dialog-open="tambah-tentor" commandfor="tambah-tentor" command="show-modal" class="max-md:w-full md:shrink-0">Tambah tentor</x-admin.button>
        </div>

        @if ($tutorBag->any() && ! $tutorBag->hasAny(['code', 'name', 'phone', 'email', 'address', 'latitude', 'longitude']))
            <x-admin.alert type="danger">{{ $tutorBag->first() }}</x-admin.alert>
        @endif

        {{-- Jumlah tentor terdaftar tetap ada untuk pembaca layar; desain tidak menampilkannya. --}}
        <p class="sr-only">{{ $tutors->total() }} tentor terdaftar.</p>

        <x-admin.table :heads="['Kode', 'Nama', 'Kontak', 'Status', '']">
            @forelse ($tutors as $tutor)
                @php
                    $tutorStatus = $tutor->statusOn();
                    $active = $tutorStatus->value === 'active';
                @endphp
                <tr class="align-top">
                    <x-admin.td label="Kode" class="tabular-nums whitespace-nowrap">{{ $tutor->code }}</x-admin.td>
                    <x-admin.td label="Nama" strong lead>{{ $tutor->name }}</x-admin.td>
                    <x-admin.td label="Kontak" class="tabular-nums">{{ $tutor->phone ?? $tutor->email ?? '—' }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$tutorStatus->tone()">{{ $tutorStatus->label() }}</x-admin.status></x-admin.td>
                    <x-admin.td label="Aksi" actions>
                        <x-admin.button variant="link" :href="route('admin.tentor.show', $tutor)">Lihat</x-admin.button>
                        {{-- Nonaktifkan / Aktifkan kembali dibuka dari halaman detail, dialognya ada di sana. --}}
                        @if ($active)
                            <x-admin.button variant="link-danger" :href="route('admin.tentor.show', $tutor).'#nonaktifkan'">Nonaktifkan</x-admin.button>
                        @else
                            <x-admin.button variant="link" :href="route('admin.tentor.show', $tutor).'#aktifkan'">Aktifkan kembali</x-admin.button>
                        @endif
                        @if (\App\Domain\Tutor\Tutors::canDelete($tutor))
                            <x-admin.button variant="link-danger" :href="route('admin.tentor.show', $tutor).'#hapus-tentor'">Hapus</x-admin.button>
                        @endif
                    </x-admin.td>
                </tr>
            @empty
                <tr><x-admin.td colspan="5">{{ filled($search) || $status ? 'Tidak ada tentor yang cocok.' : 'Belum ada tentor.' }}</x-admin.td></tr>
            @endforelse
        </x-admin.table>

        @if ($tutors->total() > 0)
            <x-admin.pager :paginator="$tutors" :count="$tutors->count()" />
        @endif
    </div>

    <x-admin.dialog id="tambah-tentor" title="Tambah tentor" :open-on-load="$tutorBag->any()">
        <form method="POST" action="{{ route('admin.tentor.store') }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="tutor">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-admin.field label="Kode tentor" :error="$tutorBag->first('code')">
                    <input name="code" required maxlength="30" placeholder="Contoh: TNT-06" value="{{ $val('code') }}" class="admin-control tabular-nums">
                </x-admin.field>
                <x-admin.field label="Nama lengkap" :error="$tutorBag->first('name')">
                    <input name="name" required maxlength="150" placeholder="Nama lengkap tentor" value="{{ $val('name') }}" class="admin-control">
                </x-admin.field>
                <x-admin.field label="Nomor telepon" :error="$tutorBag->first('phone')">
                    <input name="phone" maxlength="30" placeholder="0812-xxxx-xxxx" value="{{ $val('phone') }}" class="admin-control tabular-nums">
                </x-admin.field>
                <x-admin.field label="Surel" :error="$tutorBag->first('email')">
                    <input type="email" name="email" required maxlength="150" placeholder="nama@edukom.id" value="{{ $val('email') }}" class="admin-control">
                </x-admin.field>
            </div>
            <x-admin.field label="Alamat domisili" :error="$tutorBag->first('address')">
                <input name="address" required maxlength="255" placeholder="Alamat lengkap domisili" value="{{ $val('address') }}" class="admin-control">
            </x-admin.field>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-admin.field label="Lintang domisili" :error="$tutorBag->first('latitude')">
                    <input name="latitude" required inputmode="decimal" placeholder="-7.741230" value="{{ $val('latitude') }}" class="admin-control tabular-nums">
                </x-admin.field>
                <x-admin.field label="Bujur domisili" :error="$tutorBag->first('longitude')">
                    <input name="longitude" required inputmode="decimal" placeholder="110.391240" value="{{ $val('longitude') }}" class="admin-control tabular-nums">
                </x-admin.field>
            </div>
            <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
