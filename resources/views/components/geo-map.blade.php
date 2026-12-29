@props(['lat', 'lng', 'radius' => 0, 'label' => 'Lokasi'])
{{-- Peta titik sekolah + radius area (tampilan saja). Kosong bila koordinat sekolah belum diisi. Atribusi Geoapify dan OSM tampil di peta. --}}
@if (filled($lat) && filled($lng))
    <div data-geo-map data-lat="{{ $lat }}" data-lng="{{ $lng }}" data-radius="{{ $radius }}" data-label="{{ $label }}"
         data-geoapify-key="{{ config('services.geoapify.key') }}" data-tile-style="{{ config('services.geoapify.tile_style') }}"
         {{ $attributes->class(['flex flex-col gap-2']) }}>
        <div data-geo-canvas class="h-[180px] w-full overflow-hidden rounded-[8px] border border-line bg-quiet" role="application" aria-label="Peta {{ $label }}"></div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="button" data-geo-here class="btn btn-secondary h-9 px-3 text-[13px]">Posisi saya</button>
            <p data-geo-status class="min-w-0 flex-1 text-[12px] text-muted" role="status" aria-live="polite" hidden></p>
        </div>
    </div>
@endif
