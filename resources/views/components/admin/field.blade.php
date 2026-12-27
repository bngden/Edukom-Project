{{-- Kolom isian Admin: label, kontrol (slot), pesan galat. Kontrol memakai kelas .admin-control. --}}
@props(['label', 'error' => null])
<label {{ $attributes->class(['flex flex-col gap-1.5']) }}>
    <span class="text-[13px] font-medium">{{ $label }}</span>
    {{ $slot }}
    @if ($error)<span class="text-[13px] text-danger">{{ $error }}</span>@endif
</label>
