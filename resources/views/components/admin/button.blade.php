{{-- Tombol Admin (desain v2): tinggi minimal 44px. variant: primary | secondary | danger | accent | link | link-danger.
     Memakai <a> bila ada `href`, selain itu <button>. --}}
@props(['variant' => 'secondary', 'href' => null, 'type' => 'button'])
@php
    $base = 'inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors disabled:opacity-50';
    $variants = [
        'primary' => 'rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700',
        'accent' => 'rounded-control bg-jingga px-5 text-[14px] text-white hover:opacity-95',
        'secondary' => 'rounded-[8px] border border-line bg-white px-5 text-[14px] font-medium text-ink hover:bg-canvas',
        'danger' => 'rounded-control bg-danger px-5 text-[14px] text-white hover:opacity-95',
        'link' => 'text-[13px] font-medium text-royal hover:underline',
        'link-danger' => 'text-[13px] font-medium text-danger hover:underline',
    ];
    $classes = $base.' '.($variants[$variant] ?? $variants['secondary']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$classes]) }}>{{ $slot }}</button>
@endif
