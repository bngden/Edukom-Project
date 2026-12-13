<x-layouts.tentor title="Slip honorarium" active="akun">
    @php($c = $slip['content'])
    <a href="{{ route('tentor.honorarium') }}" class="inline-flex min-h-12 items-center underline print:hidden">← Slip honorarium</a>
    <h1 class="text-[20px] leading-7 font-semibold">Slip honorarium {{ \Carbon\Carbon::createFromFormat('Y-m', $slip['period'])->format('m/Y') }}</h1>
    <p class="text-muted">{{ $c['tutor']['name'] ?? '' }} · Versi {{ $slip['version'] }}@if ($slip['is_revision']) (revisi: {{ $slip['revision_reason'] }})@endif @unless ($slip['is_current'])· <b>bukan versi terbaru</b>@endunless</p>
    <div id="slip" data-csrf="{{ csrf_token() }}" data-id="{{ $slip['id'] }}">
        <ul class="mt-3 space-y-2">
            @foreach ($c['lines'] as $l)
                <li class="rounded-card border border-line bg-white p-3">{{ \Carbon\Carbon::parse($l['date'])->format('d/m/Y') }} · {{ $l['component'] }}@if ($l['school']) · {{ $l['school'] }}@endif<br><b>Rp {{ number_format($l['amount'], 0, ',', '.') }}</b></li>
            @endforeach
            @foreach ($c['adjustments'] as $a)
                <li class="rounded-card border border-line bg-white p-3">Penyesuaian: {{ $a['reason'] }}<br><b>Rp {{ number_format($a['amount'], 0, ',', '.') }}</b></li>
            @endforeach
        </ul>
        <p class="mt-3 text-[18px] font-semibold">Total Rp {{ number_format($slip['total'], 0, ',', '.') }}</p>

        <h2 class="mt-5 font-semibold">Status pembayaran: {{ $slip['payment']['status_label'] }}</h2>
        <p class="text-muted">Dibayar Rp {{ number_format($slip['payment']['paid'], 0, ',', '.') }} dari Rp {{ number_format($slip['payment']['approved'], 0, ',', '.') }}@if ($slip['payment']['planned_pay_on']) · rencana bayar {{ \Carbon\Carbon::parse($slip['payment']['planned_pay_on'])->format('d/m/Y') }}@endif</p>
        @foreach ($slip['payment']['items'] as $p)<p>{{ \Carbon\Carbon::parse($p['paid_on'])->format('d/m/Y') }} · Rp {{ number_format($p['amount'], 0, ',', '.') }} · {{ $p['method_label'] }}</p>@endforeach

        <div class="mt-4 space-y-2 print:hidden">
            <button type="button" onclick="window.print()" class="btn btn-secondary min-h-12 w-full">Cetak / simpan PDF</button>
            <a href="/api/v1/tentor/payroll-slips/{{ $slip['id'] }}/download" class="btn btn-secondary min-h-12 w-full justify-center">Unduh CSV</a>
            @if ($slip['is_current'])
                @if ($slip['receipt_confirmed_at'])
                    <p class="rounded-card border border-line bg-white p-3">Penerimaan sudah Anda konfirmasi.</p>
                @elseif ($slip['payment']['paid'] > 0)
                    <div id="notice" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-3 text-danger"></div>
                    <button type="button" id="confirm" class="btn btn-primary min-h-12 w-full">Saya sudah menerima pembayaran</button>
                @endif
            @endif
        </div>

        @if (count($slip['versions']) > 1)
            <h2 class="mt-5 font-semibold">Versi slip</h2>
            <ul class="space-y-2">
                @foreach ($slip['versions'] as $v)
                    <li><a href="{{ route('tentor.honorarium.show', $v['id']) }}" class="block min-h-12 rounded-card border border-line bg-white p-3">v{{ $v['version'] }}@if ($v['is_current']) (terbaru)@endif · Rp {{ number_format($v['total'], 0, ',', '.') }}@if ($v['revision_reason']) · {{ $v['revision_reason'] }}@endif</a></li>
                @endforeach
            </ul>
        @endif
    </div>
    <script>
    (() => {
        const b = document.getElementById('confirm'); if (!b) return;
        const root = document.getElementById('slip');
        b.addEventListener('click', async () => {
            b.disabled = true;
            const r = await fetch('/api/v1/tentor/payroll-slips/' + root.dataset.id + '/confirm-receipt', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' } });
            if (r.ok) { location.reload(); return; }
            const j = await r.json().catch(() => ({})), n = document.getElementById('notice');
            n.textContent = j.message || 'Konfirmasi belum berhasil.'; n.classList.remove('hidden'); b.disabled = false;
        });
    })();
    </script>
</x-layouts.tentor>
