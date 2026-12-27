{{-- Isian profil sekolah (desain v2), dipakai dialog Tambah sekolah dan kartu Profil sekolah.
     Variabel: $bag (MessageBag), $val (fn nama => nilai), $values (lat/lng/radius), $defaultRadius, $regencies, $physical (bool). --}}
@php($err = fn (string $f) => $bag->has($f) ? $bag->first($f) : null)
<x-admin.field label="Nama sekolah" :error="$err('name')">
    <input name="name" required maxlength="150" value="{{ $val('name') }}" class="admin-control" @if ($err('name')) aria-invalid="true" @endif>
</x-admin.field>
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
    <x-admin.field label="NPSN" :error="$err('npsn')">
        <input name="npsn" required maxlength="8" inputmode="numeric" value="{{ $val('npsn') }}" class="admin-control tabular-nums" @if ($err('npsn')) aria-invalid="true" @endif>
    </x-admin.field>
    <x-admin.field label="Kabupaten/kota" :error="$err('regency')">
        <input name="regency" required maxlength="100" @if (! empty($regencies)) list="daftar-kabupaten-{{ $listId ?? 'x' }}" @endif autocomplete="off" value="{{ $val('regency') }}" class="admin-control" @if ($err('regency')) aria-invalid="true" @endif>
        @if (! empty($regencies))
            <datalist id="daftar-kabupaten-{{ $listId ?? 'x' }}">@foreach ($regencies as $option)<option value="{{ $option }}"></option>@endforeach</datalist>
        @endif
    </x-admin.field>
</div>
<x-admin.field label="Alamat" :error="$err('address')">
    <input name="address" required maxlength="255" value="{{ $val('address') }}" class="admin-control" @if ($err('address')) aria-invalid="true" @endif>
</x-admin.field>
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
