{{--
    Titik lokasi dan radius area sekolah (AC-AD-01.4). Klik peta atau geser penanda untuk mengisi
    lintang/bujur; isian tetap bisa diketik langsung. Variabel: $bag (MessageBag), $values (lat, lng, radius
    sebelum ada galat), $defaultRadius (nilai awal dari parameter Owner, boleh null).
--}}
@php
    $value = fn (string $field) => $bag->any() ? old($field) : ($values[$field] ?? '');
@endphp
<fieldset data-location-picker class="flex flex-col gap-3 sm:col-span-2">
    <legend class="mb-1 block font-medium">Lokasi dan radius area sekolah</legend>
    <p class="mt-1 text-caption text-muted">Klik peta atau geser penanda ke titik sekolah. Radius dipakai untuk presensi tentor dan serah terima perangkat. Boleh diisi setelah diukur di lapangan.</p>

    <div data-location-map class="h-[260px] w-full overflow-hidden rounded-[12px] border border-line bg-quiet" role="application" aria-label="Peta lokasi sekolah"></div>

    <div class="grid items-start gap-4 sm:grid-cols-3">
        <label class="flex flex-col gap-1.5">
            <span class="text-caption font-medium">Lintang</span>
            <input name="latitude" data-location-lat inputmode="decimal" value="{{ $value('latitude') }}" class="field" @if ($bag->has('latitude')) aria-invalid="true" @endif>
            @if ($bag->has('latitude'))<span class="text-caption text-danger">{{ $bag->first('latitude') }}</span>@endif
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="text-caption font-medium">Bujur</span>
            <input name="longitude" data-location-lng inputmode="decimal" value="{{ $value('longitude') }}" class="field" @if ($bag->has('longitude')) aria-invalid="true" @endif>
            @if ($bag->has('longitude'))<span class="text-caption text-danger">{{ $bag->first('longitude') }}</span>@endif
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="text-caption font-medium">Radius area (meter)</span>
            <input name="geofence_radius_m" data-location-radius data-default="{{ $defaultRadius }}" inputmode="numeric"
                   value="{{ $value('geofence_radius_m') }}" @if ($defaultRadius) placeholder="Bawaan {{ $defaultRadius }} m" @endif
                   class="field" @if ($bag->has('geofence_radius_m')) aria-invalid="true" @endif>
            @if ($bag->has('geofence_radius_m'))<span class="text-caption text-danger">{{ $bag->first('geofence_radius_m') }}</span>@endif
        </label>
    </div>
</fieldset>
