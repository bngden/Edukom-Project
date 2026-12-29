{{-- Kartu bagian Admin (desain v2): judul di atas garis, isi berpadding. Slot `actions` = tombol di sisi kanan judul. --}}
@props(['title', 'id' => null])
<section @if ($id) id="{{ $id }}" @endif aria-labelledby="{{ ($id ?? \Illuminate\Support\Str::slug($title)) }}-judul" {{ $attributes->class(['rounded-card border border-line bg-white']) }}>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 border-b border-line px-5 py-3.5">
        <h2 id="{{ ($id ?? \Illuminate\Support\Str::slug($title)) }}-judul" class="text-[15px] font-semibold">{{ $title }}</h2>
        @isset($actions){{ $actions }}@endisset
    </div>
    <div class="p-5">{{ $slot }}</div>
</section>
