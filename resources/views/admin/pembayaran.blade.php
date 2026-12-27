<x-layouts.admin title="Pembayaran Honorarium">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Bulan</span><input type="month" name="month" value="{{ $month }}" class="field"></label>
        <button class="btn btn-secondary" type="submit">Tampilkan</button>
        <a class="btn btn-secondary" href="{{ route('admin.pembayaran.export', ['month' => $month]) }}">Ekspor CSV</a>
    </form>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    @if ($rows === [])
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada honorarium yang disetujui Owner pada periode ini.</p>
    @else
        <form method="POST" action="{{ route('admin.pembayaran.plan') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <label class="flex flex-col gap-1.5"><span class="font-medium">Rencana tanggal pembayaran</span><input type="date" name="planned_pay_on" value="{{ $period->planned_pay_on?->toDateString() }}" class="field" required></label>
            <button class="btn btn-secondary" type="submit">Simpan rencana</button>
        </form>
        <form method="POST" action="{{ route('admin.pembayaran.bulk') }}" class="mt-4">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <div class="overflow-x-auto rounded-card border border-line">
                <table class="w-full text-left">
                    <thead class="bg-surface-2"><tr><th class="px-4 py-3">Transfer</th><th class="px-4 py-3">Tentor</th><th class="px-4 py-3">Disetujui</th><th class="px-4 py-3">Dibayar</th><th class="px-4 py-3">Sisa</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Rekening</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $i => $r)
                            <tr>
                                <td class="px-4 py-3">@if ($r['remaining'] > 0)<input type="checkbox" name="items[{{ $i }}][tutor_id]" value="{{ $r['tutor_id'] }}" aria-label="Pilih {{ $r['tutor'] }}">@endif</td>
                                <td class="px-4 py-3">{{ $r['tutor'] }}</td>
                                <td class="px-4 py-3">Rp{{ number_format($r['approved'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3">Rp{{ number_format($r['paid'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3">Rp{{ number_format($r['remaining'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3"><x-chip :tone="\App\Enums\PayoutStatus::from($r['status'])->tone()">{{ $r['status_label'] }}</x-chip></td>
                                <td class="px-4 py-3">{{ $r['bank'] ?? 'Belum diisi' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal transfer</span><input type="date" name="paid_on" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="field" required></label>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Catatan bukti</span><input type="text" name="proof_note" class="field" maxlength="255"></label>
                <button class="btn btn-primary" type="submit">Catat transfer tentor terpilih (lunas sisa)</button>
            </div>
        </form>
        <h3 class="mt-8 text-lg font-semibold">Catat pembayaran satu tentor</h3>
        <form method="POST" action="{{ route('admin.pembayaran.store') }}" enctype="multipart/form-data" class="mt-3 grid max-w-xl gap-3">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <label class="flex flex-col gap-1.5"><span class="font-medium">Tentor</span><select name="tutor_id" class="field">@foreach ($rows as $r)<option value="{{ $r['tutor_id'] }}">{{ $r['tutor'] }}</option>@endforeach</select></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal pembayaran</span><input type="date" name="paid_on" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="field" required></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Nominal (kosong = lunasi sisa)</span><input type="number" name="amount" min="1" class="field"></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Cara</span><select name="method" class="field"><option value="transfer">Transfer</option><option value="cash">Tunai</option></select></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Bukti pembayaran (jpg, png, pdf)</span><input type="file" name="proof" class="field" accept=".jpg,.jpeg,.png,.pdf"></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Catatan bukti</span><input type="text" name="proof_note" class="field" maxlength="255"></label>
            <button class="btn btn-primary" type="submit">Catat pembayaran</button>
        </form>
        <h3 class="mt-8 text-lg font-semibold">Riwayat pembayaran</h3>
        @if ($payments === [])
            <p class="mt-2 text-muted">Belum ada catatan pembayaran.</p>
        @else
            <ul class="mt-3 divide-y divide-line rounded-card border border-line">
                @foreach ($payments as $x)
                    <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                        <strong>{{ $x->tutor->name }}</strong>
                        <span>{{ $x->paid_on->format('d/m/Y') }} · Rp{{ number_format($x->amount, 0, ',', '.') }} · {{ $x->method->label() }}</span>
                        @if ($x->voided_at)
                            <x-chip tone="danger">Dibatalkan: {{ $x->void_reason }}</x-chip>
                        @else
                            <form method="POST" action="{{ route('admin.pembayaran.void', $x) }}" class="ml-auto flex gap-2">
                                @csrf
                                <input type="hidden" name="month" value="{{ $month }}">
                                <input type="text" name="reason" class="field" placeholder="Alasan pembatalan" required maxlength="2000" aria-label="Alasan pembatalan">
                                <button class="btn btn-secondary" type="submit">Batalkan</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</x-layouts.admin>
