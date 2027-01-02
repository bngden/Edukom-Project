{{-- Status Admin (desain v2): teks biasa berwarna, tanpa pil dan tanpa titik. `strong` = font-medium + warna lebih pekat (success/warning/danger). --}}
@props(['tone' => 'neutral', 'strong' => false])
@php($color = ['success' => 'text-success', 'warning' => 'text-warning', 'danger' => 'text-danger', 'neutral' => 'text-muted', 'info' => 'text-royal'][$tone] ?? 'text-muted')
@php($deep = ['success' => 'text-[#166534]', 'warning' => 'text-[#854d0e]', 'danger' => 'text-[#b91c1c]'][$tone] ?? null)
<span {{ $attributes->class([$strong && $deep ? $deep : $color, 'font-medium' => $strong]) }}>{{ $slot }}</span>
