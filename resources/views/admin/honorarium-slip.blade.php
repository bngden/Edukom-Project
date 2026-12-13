<x-layouts.admin title="Slip Honorarium">
    <a class="underline" href="{{ route('admin.honorarium', ['month' => $month]) }}">← Kembali ke honorarium</a>
    <h2 class="mt-3 text-xl font-semibold">Slip {{ $period->starts_on->translatedFormat('F Y') }}</h2>
    @if ($slips->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Slip belum terbit. Slip terbit setelah Owner menyetujui honorarium.</p>
    @else
        <div class="mt-4 overflow-x-auto rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="bg-surface-2"><tr><th class="px-4 py-3">Tentor</th><th class="px-4 py-3">Versi</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">Unduh</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($slips as $s)
                        <tr>
                            <td class="px-4 py-3">{{ $s['tutor'] }}</td>
                            <td class="px-4 py-3">v{{ $s['version'] }} @if ($s['is_revision'])<x-chip tone="warning">Revisi</x-chip>@endif</td>
                            <td class="px-4 py-3">Rp{{ number_format($s['total'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3"><x-chip :tone="$s['opened'] ? 'success' : 'neutral'">{{ $s['opened_label'] }}</x-chip></td>
                            <td class="px-4 py-3"><a class="underline" href="{{ route('admin.honorarium.slip-download', $s['id']) }}">CSV</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
