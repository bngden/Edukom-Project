{{-- Titik lokasi dan radius area sekolah (AC-AD-01.4), tampilan v2: peta lalu Lintang, Bujur, Radius area (meter).
     Klik peta atau geser penanda mengisi lintang/bujur; isian tetap bisa diketik. Variabel: $bag (MessageBag), $values, $defaultRadius. --}}
@php
    $value = fn (string $field) => $bag->any() ? old($field) : ($values[$field] ?? '');
@endphp
<fieldset data-location-picker data-geoapify-key="{{ config('services.geoapify.key') }}" data-tile-style="{{ config('services.geoapify.tile_style') }}" data-search-url="{{ route('geo.cari') }}" class="flex flex-col gap-3 sm:col-span-2">
    <legend class="sr-only">Lokasi dan radius area sekolah</legend>
    @if (config('services.geoapify.key'))
        <div class="relative flex flex-col gap-2 sm:flex-row sm:items-start">
            <div class="relative min-w-0 flex-1">
                <input type="search" data-location-search autocomplete="off" placeholder="Cari alamat atau nama tempat" aria-label="Cari alamat atau nama tempat"
                       role="combobox" aria-expanded="false" aria-controls="location-results-{{ $bag->count() }}" class="admin-control w-full">
                <ul data-location-results id="location-results-{{ $bag->count() }}" role="listbox" hidden
                    class="absolute inset-x-0 top-full z-[1000] mt-1 max-h-56 overflow-auto rounded-[8px] border border-line bg-white py-1 text-[13px]"></ul>
            </div>
            <button type="button" data-location-here class="btn btn-secondary">Lokasi saya</button>
        </div>
        <p data-location-status class="text-[12px] text-muted" role="status" aria-live="polite" hidden></p>
    @endif
    <div data-location-map class="h-[200px] w-full overflow-hidden rounded-[8px] border border-line bg-quiet" role="application" aria-label="Peta lokasi sekolah"></div>
    <div class="grid grid-cols-1 items-start gap-3 sm:grid-cols-3">
        <x-admin.field label="Lintang" :error="$bag->first('latitude')">
            <input name="latitude" data-location-lat inputmode="decimal" value="{{ $value('latitude') }}" class="admin-control tabular-nums" @if ($bag->has('latitude')) aria-invalid="true" @endif>
        </x-admin.field>
        <x-admin.field label="Bujur" :error="$bag->first('longitude')">
            <input name="longitude" data-location-lng inputmode="decimal" value="{{ $value('longitude') }}" class="admin-control tabular-nums" @if ($bag->has('longitude')) aria-invalid="true" @endif>
        </x-admin.field>
        <x-admin.field label="Radius area (meter)" :error="$bag->first('geofence_radius_m')">
            <input name="geofence_radius_m" data-location-radius data-default="{{ $defaultRadius }}" inputmode="numeric" value="{{ $value('geofence_radius_m') }}"
                   @if ($defaultRadius) placeholder="Bawaan {{ $defaultRadius }} m" @endif class="admin-control tabular-nums" @if ($bag->has('geofence_radius_m')) aria-invalid="true" @endif>
        </x-admin.field>
    </div>
</fieldset>
