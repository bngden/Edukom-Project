@php
    $createErrors = $errors->getBag('create');
    $val = fn (string $f) => $createErrors->any() ? old($f) : ($f === 'name' ? $search : ($f === 'regency' ? $regency : ''));
@endphp
<x-layouts.admin title="Sekolah Mitra">
    <div class="flex flex-col gap-6">
        {{-- Total terdaftar dan jumlah hasil tetap ada untuk pembaca layar; desain tidak menampilkannya. --}}
        <p class="sr-only">
            {{ $totalSchools }} sekolah{{ $status === 'active' ? ' aktif' : ($status === 'inactive' ? ' nonaktif' : '') }} terdaftar.
            @if (filled($search) || filled($regency))
                @if ($schools->total() > 0){{ $schools->total() }} sekolah cocok dengan pencarian.@else Tidak ada sekolah yang cocok dengan pencarian.@endif
            @endif
        </p>

        <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            {{-- AC-AD-01.1: Admin mencari dulu sebelum membuat profil baru. --}}
            <form method="GET" class="flex flex-col gap-3 md:flex-row md:items-end">
                <x-admin.field label="Cari sekolah" class="md:w-[240px]">
                    <input name="search" value="{{ $search }}" placeholder="Nama atau NPSN" class="admin-control">
                </x-admin.field>
                <div class="grid grid-cols-2 gap-3 md:contents">
                    <x-admin.field label="Kabupaten/kota" class="md:w-[200px]">
                        <select name="regency" class="admin-control">
                            <option value="">Semua</option>
                            @foreach ($regencies as $option)
                                <option value="{{ $option }}" @selected($regency === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </x-admin.field>
                    <x-admin.field label="Status" class="md:w-[160px]">
                        <select name="status" class="admin-control">
                            @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'all' => 'Semua'] as $value => $label)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-admin.field>
                </div>
                <label class="flex min-h-[44px] items-center gap-2 text-[14px]">
                    <input type="checkbox" name="show_test" value="1" @checked($showTest) class="size-4 rounded border-line text-royal focus:ring-royal">
                    Tampilkan data uji
                </label>
                <x-admin.button type="submit" class="max-md:w-full md:shrink-0">Terapkan</x-admin.button>
            </form>
            {{-- AC-ADM-01.1: tombol baru aktif setelah Admin menjalankan pencarian, agar profil ganda tidak dibuat tanpa memeriksa data yang ada. --}}
            <x-admin.button variant="primary" data-dialog-open="tambah-sekolah" commandfor="tambah-sekolah" command="show-modal" :disabled="! $hasSearched"
                            :title="$hasSearched ? null : 'Cari sekolah terlebih dahulu'" class="max-md:w-full md:shrink-0">Tambah sekolah</x-admin.button>
        </div>

        @if ($duplicates->isNotEmpty())
            <x-admin.alert type="warning">
                <p class="font-semibold">Ditemukan sekolah yang berpotensi sama:</p>
                <ul class="mt-1 flex flex-col gap-1">
                    @foreach ($duplicates as $candidate)
                        <li>
                            <a href="{{ route('admin.sekolah-mitra.show', $candidate) }}" class="font-medium text-royal hover:underline">{{ $candidate->name }}</a>
                            <span class="text-[13px] text-muted">({{ $candidate->regency }} · NPSN {{ $candidate->npsn }})</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-[13px]">Pakai data lama bila sekolahnya sama. Bila memang sekolah berbeda, isi alasan saat menambah.</p>
            </x-admin.alert>
        @endif

        <x-admin.table :heads="['Nama sekolah', 'NPSN', 'Kabupaten/kota', 'Kerja sama aktif', 'Status', '']">
            @forelse ($schools as $school)
                @php($active = $school->cooperations->first(fn ($c) => $c->status()->value === 'active'))
                <tr class="align-top">
                    <x-admin.td label="Nama sekolah" strong lead>{{ $school->name }}</x-admin.td>
                    <x-admin.td label="NPSN" class="tabular-nums">{{ $school->npsn }}</x-admin.td>
                    <x-admin.td label="Kabupaten/kota">{{ $school->regency }}</x-admin.td>
                    <x-admin.td label="Kerja sama aktif">
                        @if ($active)
                            <div class="max-md:text-right">
                                <div>{{ $active->academic_year }}, {{ $active->device_source->label() }}</div>
                                @if ($active->mouMissing())<x-admin.status tone="warning" class="text-[13px]">MoU belum diunggah</x-admin.status>@endif
                            </div>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$school->is_active ? 'success' : 'neutral'">{{ $school->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.status></x-admin.td>
                    <x-admin.td label="Aksi" actions>
                        <x-admin.button variant="link" :href="route('admin.sekolah-mitra.show', $school)">Lihat</x-admin.button>
                    </x-admin.td>
                </tr>
            @empty
                <tr><x-admin.td colspan="6">
                    {{ filled($search) || filled($regency) ? 'Tidak ada sekolah yang cocok dengan pencarian.' : ($status !== 'all' ? 'Tidak ada sekolah dengan status ini.' : 'Belum ada sekolah mitra.') }}
                </x-admin.td></tr>
            @endforelse
        </x-admin.table>

        @if ($schools->total() > 0)
            <x-admin.pager :paginator="$schools" />
        @endif
    </div>

    {{-- Dialog tambah sekolah. Alasan wajib diisi hanya bila Admin melanjutkan walau ada sekolah mirip. --}}
    <x-admin.dialog id="tambah-sekolah" title="Tambah sekolah" :width="560" tall :open-on-load="$createErrors->any()">
        <form method="POST" action="{{ route('admin.sekolah-mitra.store') }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="create">
            @include('admin.sekolah-mitra._school-fields', [
                'bag' => $createErrors, 'val' => $val, 'values' => [], 'defaultRadius' => $defaultRadius,
                'regencies' => $regencies, 'listId' => 'tambah', 'physical' => $createErrors->any() && old('requires_physical_sheet'),
            ])
            @if ($duplicates->isNotEmpty() || $createErrors->has('duplicate_override_reason'))
                <x-admin.field label="Alasan tetap membuat sekolah baru" :error="$createErrors->first('duplicate_override_reason')">
                    <input name="duplicate_override_reason" maxlength="255" placeholder="Wajib diisi karena ada sekolah yang mirip" value="{{ $createErrors->any() ? old('duplicate_override_reason') : '' }}" class="admin-control">
                </x-admin.field>
            @endif
            <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex items-center justify-end gap-3 border-t border-line bg-white px-6 py-4 max-md:-mx-5 max-md:-mb-6 max-md:grid max-md:grid-cols-2 max-md:px-5">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
