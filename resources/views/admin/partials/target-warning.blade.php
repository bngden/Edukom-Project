{{-- Lencana peringatan satu baris pemantauan target (AC-AD-03.5): merah hanya bila jadwal sudah Terbit. $short: teks ringkas untuk layar HP (status dijelaskan lencana ringkasan di atas tabel). --}}
@if ($row['unmet'] && $live)
    <x-chip tone="danger">{{ ($short ?? false) ? 'Kurang' : 'Target Belum Terpenuhi · kurang' }} {{ $row['shortfall'] }}</x-chip>
@elseif ($row['unmet'])
    <x-chip tone="warning">{{ ($short ?? false) ? 'Kurang' : 'Belum terbit · kurang' }} {{ $row['shortfall'] }}</x-chip>
@else
    <x-chip tone="success">Terpenuhi</x-chip>
@endif
