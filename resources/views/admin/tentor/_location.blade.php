{{-- Alamat dan titik domisili Tentor dengan peta (dipakai form tambah dan ubah). Hook lama dipertahankan: name address/latitude/longitude.
     Variabel: $address, $latitude, $longitude (nilai awal), $err (callable nama kolom -> pesan). Cari alamat atau klik peta mengisi lintang, bujur, dan alamat. --}}
<fieldset data-location-picker data-pin-title="Titik domisili tentor" data-geoapify-key="{{ config('services.geoapify.key') }}" data-tile-style="{{ config('services.geoapify.tile_style') }}"
          data-search-url="{{ route('geo.cari') }}" data-reverse-url="{{ route('geo.alamat') }}" class="flex flex-col gap-3">
    <legend class="sr-only">Alamat dan titik domisili tentor</legend>
    @if (config('services.geoapify.key'))
        <div class="relative flex flex-col gap-2 sm:flex-row sm:items-start">
            <div class="relative min-w-0 flex-1">
                <input type="search" data-location-search autocomplete="off" placeholder="Cari alamat atau nama tempat" aria-label="Cari alamat atau nama tempat"
                       role="combobox" aria-expanded="false" class="admin-control w-full">
                <ul data-location-results role="listbox" hidden class="absolute inset-x-0 top-full z-[1000] mt-1 max-h-56 overflow-auto rounded-[8px] border border-line bg-white py-1 text-[13px]"></ul>
            </div>
            <button type="button" data-location-here class="btn btn-secondary">Lokasi saya</button>
        </div>
        <p data-location-status class="text-[12px] text-muted" role="status" aria-live="polite" hidden></p>
    @endif
    <div data-location-map class="h-[200px] w-full overflow-hidden rounded-[8px] border border-line bg-quiet" role="application" aria-label="Peta domisili tentor"></div>
    <x-admin.field label="Alamat domisili" :error="$err('address')">
        <input name="address" data-location-address required maxlength="255" placeholder="Alamat lengkap domisili" value="{{ $address }}" class="admin-control">
    </x-admin.field>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <x-admin.field label="Lintang domisili" :error="$err('latitude')">
            <input name="latitude" data-location-lat required inputmode="decimal" placeholder="-7.741230" value="{{ $latitude }}" class="admin-control tabular-nums">
        </x-admin.field>
        <x-admin.field label="Bujur domisili" :error="$err('longitude')">
            <input name="longitude" data-location-lng required inputmode="decimal" placeholder="110.391240" value="{{ $longitude }}" class="admin-control tabular-nums">
        </x-admin.field>
    </div>
</fieldset>
