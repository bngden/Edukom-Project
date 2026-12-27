{{-- Pesan status khusus tampilan Admin (desain v2): kartu putih, satu blok teks berwarna.
     Sukses hijau, peringatan kuning, gagal merah. Menerima `tone` atau `type`; bawaannya gagal. --}}
@props(['tone' => null, 'type' => null])
@php
    $kind = $tone ?? $type ?? 'danger';
    $text = [
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
    ][$kind] ?? 'text-ink';
@endphp
<div role="{{ $kind === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class(['rounded-card border border-line bg-white px-4 py-3 text-body font-medium', $text]) }}>{{ $slot }}</div>
