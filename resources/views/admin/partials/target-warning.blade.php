{{-- Peringatan satu baris pemantauan target (AC-AD-03.5), teks biasa tanpa pil: merah hanya bila jadwal sudah Terbit. --}}
@if ($row['unmet'] && $live)
    <x-admin.status tone="danger">Target Belum Terpenuhi · kurang {{ $row['shortfall'] }}</x-admin.status>
@elseif ($row['unmet'])
    <x-admin.status tone="warning">Belum terbit · kurang {{ $row['shortfall'] }}</x-admin.status>
@else
    <x-admin.status tone="success">Terpenuhi</x-admin.status>
@endif
