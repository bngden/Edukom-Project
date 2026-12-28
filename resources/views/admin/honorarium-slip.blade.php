<x-layouts.admin title="Slip Honorarium">
    <a class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline" href="{{ route('admin.honorarium', ['month' => $month]) }}">&larr; Kembali ke honorarium</a>
    <h2 class="text-[20px] leading-7 font-semibold">Slip {{ $period->starts_on->translatedFormat('F Y') }}</h2>
    @if ($slips->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Slip belum terbit. Slip terbit setelah Owner menyetujui honorarium.</p>
    @else
        <x-admin.table :heads="['Tentor', 'Versi', 'Total', 'Keterangan', 'Unduh']" class="mt-4">
            @foreach ($slips as $s)
                <tr class="align-top">
                    <x-admin.td label="Tentor" strong>{{ $s['tutor'] }}</x-admin.td>
                    <x-admin.td label="Versi" class="tabular-nums">v{{ $s['version'] }} @if ($s['is_revision'])<x-admin.status tone="warning">Revisi</x-admin.status>@endif</x-admin.td>
                    <x-admin.td label="Total" class="tabular-nums">Rp{{ number_format($s['total'], 0, ',', '.') }}</x-admin.td>
                    <x-admin.td label="Keterangan"><x-admin.status :tone="$s['opened'] ? 'success' : 'neutral'">{{ $s['opened_label'] }}</x-admin.status></x-admin.td>
                    <x-admin.td label="Unduh" :actions="true"><x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.honorarium.slip-download', $s['id'])">CSV</x-admin.button></x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
</x-layouts.admin>
