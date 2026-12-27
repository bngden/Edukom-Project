{{-- Status Admin (desain v2): teks biasa berwarna, tanpa pil dan tanpa titik. --}}
@props(['tone' => 'neutral'])
@php($color = ['success' => 'text-success', 'warning' => 'text-warning', 'danger' => 'text-danger', 'neutral' => 'text-muted', 'info' => 'text-royal'][$tone] ?? 'text-muted')
<span {{ $attributes->class([$color]) }}>{{ $slot }}</span>
