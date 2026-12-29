{{-- Isian profil sekolah (desain v2), dipakai dialog Tambah sekolah dan kartu Profil sekolah.
     Variabel: $bag (MessageBag), $val (fn nama => nilai), $values (lat/lng/radius), $defaultRadius, $regencies, $physical (bool). --}}
@php($err = fn (string $f) => $bag->has($f) ? $bag->first($f) : null)
<div data-school-lookup data-search-url="{{ route('admin.sekolah-ref.cari') }}" data-detail-url="{{ url('admin/sekolah-ref') }}" class="flex flex-col gap-3">
    <x-admin.field label="Nama sekolah" :error="$err('name')">
        <div class="relative">
            <input name="name" data-school-name required maxlength="150" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list" value="{{ $val('name') }}" class="admin-control w-full" @if ($err('name')) aria-invalid="true" @endif>
            <ul data-school-results role="listbox" hidden class="absolute inset-x-0 top-full z-[1000] mt-1 max-h-64 overflow-auto rounded-[8px] border border-line bg-white py-1 text-[13px]"></ul>
        </div>
        <span data-school-status class="text-[12px] text-muted" role="status" aria-live="polite" hidden></span>
        <span class="text-[12px] text-muted">Ketik minimal 3 huruf untuk mencari sekolah; semua isian tetap bisa diubah.</span>
    </x-admin.field>
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
    <x-admin.field label="NPSN" :error="$err('npsn')">
        <input name="npsn" data-school-npsn required maxlength="8" inputmode="numeric" value="{{ $val('npsn') }}" class="admin-control tabular-nums" @if ($err('npsn')) aria-invalid="true" @endif>
    </x-admin.field>
    <x-admin.field label="Kabupaten/kota" :error="$err('regency')">
        <input name="regency" data-school-regency required maxlength="100" @if (! empty($regencies)) list="daftar-kabupaten-{{ $listId ?? 'x' }}" @endif autocomplete="off" value="{{ $val('regency') }}" class="admin-control" @if ($err('regency')) aria-invalid="true" @endif>
        @if (! empty($regencies))
            <datalist id="daftar-kabupaten-{{ $listId ?? 'x' }}">@foreach ($regencies as $option)<option value="{{ $option }}"></option>@endforeach</datalist>
        @endif
    </x-admin.field>
</div>
<x-admin.field label="Alamat" :error="$err('address')">
    <input name="address" data-school-address required maxlength="255" value="{{ $val('address') }}" class="admin-control" @if ($err('address')) aria-invalid="true" @endif>
</x-admin.field>
</div>
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
    <x-admin.field label="Nama penanggung jawab" :error="$err('pic_name')">
        <input name="pic_name" required maxlength="150" value="{{ $val('pic_name') }}" class="admin-control" @if ($err('pic_name')) aria-invalid="true" @endif>
    </x-admin.field>
    <x-admin.field label="Nomor kontak sekolah" :error="$err('contact_phone')">
        <input name="contact_phone" required maxlength="30" value="{{ $val('contact_phone') }}" class="admin-control tabular-nums" @if ($err('contact_phone')) aria-invalid="true" @endif>
    </x-admin.field>
</div>
@include('admin.sekolah-mitra._location', ['bag' => $bag, 'values' => $values, 'defaultRadius' => $defaultRadius])
<label class="flex min-h-[44px] items-center gap-2.5 text-[14px]">
    <input type="checkbox" name="requires_physical_sheet" value="1" @checked($physical) class="size-4 rounded border-line text-royal focus:ring-royal">
    Masih mewajibkan lembar presensi fisik
</label>
