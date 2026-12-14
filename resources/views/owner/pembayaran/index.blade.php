@php use App\Support\Format; @endphp
<x-layouts.owner title="Pembayaran Honor">
    <form method="GET" action="{{ route('owner.pembayaran') }}" class="flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Bulan</span><input type="month" name="month" value="{{ $month }}" class="field"></label>
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
    </form>

    @if (! $period || ! count($rows))
        <div class="mt-6 flex flex-col items-center gap-3 rounded-card border border-line px-6 py-12 text-center">
            <x-icon name="receipt_long" class="size-10 text-muted" />
            <p class="text-muted">Belum ada honorarium yang disetujui pada bulan ini.</p>
        </div>
    @else
        <p class="mt-4 text-muted">Disetujui <strong class="text-ink">{{ Format::rupiah($totals['approved']) }}</strong> · dibayar <strong class="text-ink">{{ Format::rupiah($totals['paid']) }}</strong> · sisa <strong class="text-ink">{{ Format::rupiah($totals['remaining']) }}</strong>@if ($period->planned_pay_on) · rencana bayar {{ $period->planned_pay_on->translatedFormat('d F Y') }}@endif</p>
        <div class="mt-4 overflow-x-auto rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="bg-surface-2"><tr><th class="px-4 py-3">Tentor</th><th class="px-4 py-3">Disetujui</th><th class="px-4 py-3">Dibayar</th><th class="px-4 py-3">Sisa</th><th class="px-4 py-3">Status</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $r)
                        <tr><td class="px-4 py-3">{{ $r['tutor'] }}</td><td class="px-4 py-3">{{ Format::rupiah($r['approved']) }}</td><td class="px-4 py-3">{{ Format::rupiah($r['paid']) }}</td><td class="px-4 py-3">{{ Format::rupiah($r['remaining']) }}</td>
                            <td class="px-4 py-3"><x-chip :tone="$r['status'] === 'paid' ? 'success' : ($r['status'] === 'delayed' ? 'danger' : ($r['status'] === 'partial' ? 'info' : 'neutral'))">{{ $r['status_label'] }}</x-chip></td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h3 class="mt-6 font-semibold">Riwayat pembayaran</h3>
        <ul class="mt-3 divide-y divide-line rounded-card border border-line">
            @forelse ($payments as $x)
                <li class="px-5 py-3">
                    <p class="font-medium">{{ $x->tutor->name }} · {{ Format::rupiah((int) $x->amount) }} · {{ $x->paid_on->translatedFormat('d M Y') }} · {{ $x->method->label() }}@if ($x->voided_at) <x-chip tone="danger">Dibatalkan</x-chip>@endif</p>
                    @if ($x->batch_ref || $x->proof_note)<p class="text-caption text-muted">{{ $x->batch_ref }} {{ $x->proof_note }}</p>@endif
                    @if ($x->voided_at)<p class="text-caption text-muted">Alasan pembatalan: {{ $x->void_reason }}</p>@endif
                </li>
            @empty
                <li class="px-5 py-6 text-center text-muted">Belum ada pembayaran tercatat.</li>
            @endforelse
        </ul>
    @endif
</x-layouts.owner>
