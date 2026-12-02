@php
    use App\Enums\DeviceSource;

    $createErrors = $errors->getBag('create');
@endphp
<x-layouts.admin title="Sekolah Mitra">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <p class="text-muted">
            {{ $schools->total() }} sekolah
            @if ($status === 'active') aktif @elseif ($status === 'inactive') nonaktif @endif
            terdaftar.
        </p>

        {{--
            AC-ADM-01.1: tombol baru aktif setelah Admin menjalankan pencarian, agar profil ganda
            tidak dibuat tanpa memeriksa data yang sudah ada.
        --}}
        <div class="flex flex-col items-end gap-1">
            <button type="button" data-dialog-open="tambah-sekolah" class="btn btn-primary" @disabled(! $hasSearched)
                    @if (! $hasSearched) title="Cari sekolah terlebih dahulu" @endif>
                <x-icon name="domain" class="size-[18px]" />Tambah Sekolah
            </button>
            @unless ($hasSearched)
                <span class="text-caption text-muted">Cari dahulu untuk mengaktifkan tombol ini.</span>
            @endunless
        </div>
    </div>

    {{-- AC-AD-01.1: Admin mencari dulu sebelum membuat profil baru. --}}
    <form method="GET" class="mt-5 flex flex-wrap items-end gap-3">
        <label class="min-w-[240px] flex-1 flex flex-col gap-1.5">
            <span class="font-medium">Cari sekolah</span>
            <span class="text-caption text-muted">Cari dulu sebelum menambah, untuk mencegah data ganda.</span>
            <input name="search" value="{{ $search }}" placeholder="Nama sekolah, NPSN, atau wilayah" class="field">
        </label>

        <label class="flex flex-col gap-1.5">
            <span class="text-caption font-medium">Kabupaten/kota</span>
            <select name="regency" class="field">
                <option value="">Semua</option>
                @foreach ($regencies as $option)
                    <option value="{{ $option }}" @selected($regency === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1.5">
            <span class="text-caption font-medium">Status</span>
            <select name="status" class="field">
                @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'all' => 'Semua'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="btn btn-secondary">Terapkan</button>
    </form>

    @if ($duplicates->isNotEmpty())
        <x-alert type="warning" class="mt-5">
            <p class="font-semibold">Ditemukan sekolah yang berpotensi sama:</p>
            <ul class="mt-1 flex flex-col gap-1">
                @foreach ($duplicates as $candidate)
                    <li>
                        <a href="{{ route('admin.sekolah-mitra.show', $candidate) }}" class="link">{{ $candidate->name }}</a>
                        <span class="text-caption text-muted">
                            ({{ $candidate->regency }}@if ($candidate->npsn) · NPSN {{ $candidate->npsn }}@endif)
                        </span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-2 text-caption">Pakai data lama bila sekolahnya sama. Bila memang sekolah berbeda, isi alasan saat menambah.</p>
        </x-alert>
    @endif

    <div class="mt-6 overflow-hidden rounded-card border border-line">
        <table class="w-full text-left">
            <thead class="border-b border-line bg-quiet/40">
                <tr class="text-caption text-muted">
                    <th class="px-5 py-3 font-medium">Nama sekolah</th>
                    <th class="px-5 py-3 font-medium">NPSN</th>
                    <th class="px-5 py-3 font-medium max-md:hidden">Kabupaten/kota</th>
                    <th class="px-5 py-3 font-medium max-lg:hidden">Perangkat</th>
                    <th class="px-5 py-3 font-medium max-lg:hidden">Kerja sama aktif</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schools as $school)
                    @php($active = $school->cooperations->first(fn ($c) => $c->status()->value === 'active'))
                    <tr class="border-b border-line last:border-0 transition-colors hover:bg-royal-50">
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.sekolah-mitra.show', $school) }}" class="font-medium text-royal hover:underline">{{ $school->name }}</a>
                            <span class="block text-caption text-muted md:hidden">{{ $school->regency }}</span>
                        </td>
                        <td class="px-5 py-3 tabular-nums text-muted">{{ $school->npsn ?? '—' }}</td>
                        <td class="px-5 py-3 max-md:hidden">{{ $school->regency }}</td>
                        <td class="px-5 py-3 max-lg:hidden">
                            <span class="inline-flex items-center gap-2">
                                <x-icon :name="$school->device_source->icon()" class="size-[18px] text-muted" />
                                {{ $school->device_source->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3 max-lg:hidden">
                            @if ($active)
                                {{ $active->periodLabel() }}
                            @else
                                <span class="text-muted">Tidak ada</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <x-chip :tone="$school->is_active ? 'success' : 'neutral'">{{ $school->is_active ? 'Aktif' : 'Nonaktif' }}</x-chip>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-muted">
                            {{ filled($search) || $status !== 'all' ? 'Tidak ada sekolah yang cocok.' : 'Belum ada sekolah mitra.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($schools->hasPages())
        <div class="mt-4">{{ $schools->links() }}</div>
    @endif

    {{-- Dialog tambah sekolah. Alasan wajib diisi hanya bila Admin melanjutkan walau ada sekolah mirip. --}}
    <dialog id="tambah-sekolah" aria-labelledby="judul-tambah-sekolah" @if ($createErrors->any()) data-open-on-load @endif
            class="m-auto w-[min(640px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.sekolah-mitra.store') }}" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="create">
            <div class="flex items-start justify-between gap-4">
                <h2 id="judul-tambah-sekolah" class="text-[18px] leading-[26px] font-semibold">Tambah Sekolah Mitra</h2>
                <button type="button" data-dialog-close aria-label="Tutup" class="text-muted hover:text-ink">
                    <x-icon name="close" class="size-5" />
                </button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nama sekolah</span>
                    <input name="name" required maxlength="150" value="{{ $createErrors->any() ? old('name') : $search }}" class="field" @if ($createErrors->has('name')) aria-invalid="true" @endif>
                    @if ($createErrors->has('name'))<span class="text-caption text-danger">{{ $createErrors->first('name') }}</span>@endif
                </label>
                </div>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">NPSN</span>
                    <span class="text-caption text-muted">8 angka, boleh dikosongkan</span>
                    <input name="npsn" maxlength="8" inputmode="numeric" value="{{ $createErrors->any() ? old('npsn') : '' }}" class="field" @if ($createErrors->has('npsn')) aria-invalid="true" @endif>
                    @if ($createErrors->has('npsn'))<span class="text-caption text-danger">{{ $createErrors->first('npsn') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Kabupaten/kota</span>
                    <input name="regency" required maxlength="100" value="{{ $createErrors->any() ? old('regency') : $regency }}" class="field" @if ($createErrors->has('regency')) aria-invalid="true" @endif>
                    @if ($createErrors->has('regency'))<span class="text-caption text-danger">{{ $createErrors->first('regency') }}</span>@endif
                </label>
                <div class="sm:col-span-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Alamat</span>
                    <input name="address" required maxlength="255" value="{{ $createErrors->any() ? old('address') : '' }}" class="field" @if ($createErrors->has('address')) aria-invalid="true" @endif>
                    @if ($createErrors->has('address'))<span class="text-caption text-danger">{{ $createErrors->first('address') }}</span>@endif
                </label>
                </div>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nama kontak sekolah</span>
                    <input name="contact_name" maxlength="150" value="{{ $createErrors->any() ? old('contact_name') : '' }}" class="field" @if ($createErrors->has('contact_name')) aria-invalid="true" @endif>
                    @if ($createErrors->has('contact_name'))<span class="text-caption text-danger">{{ $createErrors->first('contact_name') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nomor kontak</span>
                    <input name="contact_phone" maxlength="30" value="{{ $createErrors->any() ? old('contact_phone') : '' }}" class="field" @if ($createErrors->has('contact_phone')) aria-invalid="true" @endif>
                    @if ($createErrors->has('contact_phone'))<span class="text-caption text-danger">{{ $createErrors->first('contact_phone') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Sumber perangkat</span>
                    <select name="device_source" class="field" required>
                        @foreach (DeviceSource::cases() as $case)
                            <option value="{{ $case->value }}" @selected($createErrors->any() && old('device_source') === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                    @if ($createErrors->has('device_source'))<span class="text-caption text-danger">{{ $createErrors->first('device_source') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Batas area presensi (meter)</span>
                    <span class="text-caption text-muted">Radius toleransi GPS saat tentor presensi. Boleh diisi nanti.</span>
                    <input name="geofence_radius_m" inputmode="numeric" value="{{ $createErrors->any() ? old('geofence_radius_m') : '' }}" class="field" @if ($createErrors->has('geofence_radius_m')) aria-invalid="true" @endif>
                    @if ($createErrors->has('geofence_radius_m'))<span class="text-caption text-danger">{{ $createErrors->first('geofence_radius_m') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Lintang</span>
                    <span class="text-caption text-muted">Boleh diisi setelah diukur di lapangan.</span>
                    <input name="latitude" inputmode="decimal" value="{{ $createErrors->any() ? old('latitude') : '' }}" class="field" @if ($createErrors->has('latitude')) aria-invalid="true" @endif>
                    @if ($createErrors->has('latitude'))<span class="text-caption text-danger">{{ $createErrors->first('latitude') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Bujur</span>
                    <input name="longitude" inputmode="decimal" value="{{ $createErrors->any() ? old('longitude') : '' }}" class="field" @if ($createErrors->has('longitude')) aria-invalid="true" @endif>
                    @if ($createErrors->has('longitude'))<span class="text-caption text-danger">{{ $createErrors->first('longitude') }}</span>@endif
                </label>
                <label class="flex items-start gap-2.5 sm:col-span-2">
                    <input type="checkbox" name="requires_physical_sheet" value="1" @checked($createErrors->any() && old('requires_physical_sheet'))
                           class="mt-0.5 size-4 rounded border-line text-royal focus:ring-royal">
                    <span>
                        <span class="block font-medium">Masih mewajibkan lembar presensi fisik</span>
                        <span class="block text-caption text-muted">Tentor wajib menandatangani lembar presensi manual di sekolah.</span>
                    </span>
                </label>
                @if ($duplicates->isNotEmpty() || $createErrors->has('duplicate_override_reason'))
                    <div class="sm:col-span-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Alasan tetap membuat sekolah baru</span>
                    <input name="duplicate_override_reason" maxlength="255" placeholder="Wajib diisi karena ada sekolah yang mirip" value="{{ $createErrors->any() ? old('duplicate_override_reason') : '' }}" class="field" @if ($createErrors->has('duplicate_override_reason')) aria-invalid="true" @endif>
                    @if ($createErrors->has('duplicate_override_reason'))<span class="text-caption text-danger">{{ $createErrors->first('duplicate_override_reason') }}</span>@endif
                </label>
                    </div>
                @endif
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>
</x-layouts.admin>
