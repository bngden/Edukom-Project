<x-layouts.tentor title="Slip honorarium" active="akun" :heading="'Slip honorarium '.\Carbon\Carbon::createFromFormat('Y-m', $slip['period'])->format('m/Y')">
    @php
        $c = $slip['content'];
        $rpc = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
        $dicetak = 'Dicetak oleh '.($c['tutor']['name'] ?? '').', '.now()->translatedFormat('j F Y').' pukul '.now()->format('H.i');
    @endphp
    <section id="cetak" aria-hidden="true">
        <x-cetak.kop title="Slip Honorarium" :dicetak="$dicetak" />
        <dl class="meta">
            <dt>Nama tentor</dt><dd>{{ $c['tutor']['name'] ?? '' }}</dd>
            <dt>Periode</dt><dd>{{ \Carbon\Carbon::createFromFormat('Y-m', $slip['period'])->translatedFormat('F Y') }}</dd>
            <dt>Versi slip</dt><dd>{{ $slip['version'] }}@if ($slip['is_revision']) (revisi)@endif</dd>
            <dt>Status pembayaran</dt><dd>{{ $slip['payment']['status_label'] }}</dd>
        </dl>
        <table>
            <thead><tr><th>Tanggal</th><th>Komponen</th><th>Sekolah</th><th>Jumlah</th></tr></thead>
            <tbody>
                @foreach ($c['lines'] as $l)
                    <tr><td>{{ \Carbon\Carbon::parse($l['date'])->translatedFormat('j F Y') }}</td><td>{{ $l['component'] }}</td><td>{{ $l['school'] ?: '-' }}</td><td>{{ $rpc($l['amount']) }}</td></tr>
                @endforeach
                @foreach ($c['adjustments'] as $a)
                    <tr><td></td><td>Penyesuaian: {{ $a['reason'] }}</td><td></td><td>{{ $rpc($a['amount']) }}</td></tr>
                @endforeach
                <tr class="jumlah"><td colspan="3">Jumlah</td><td>{{ $rpc($slip['total']) }}</td></tr>
            </tbody>
        </table>
        <div class="ttd">
            <div><p>&nbsp;</p><p>Penerima</p><div class="ruang"></div><p class="nama">{{ $c['tutor']['name'] ?? '' }}</p></div>
            <div><p>Yogyakarta, {{ now()->translatedFormat('j F Y') }}</p><p>Pimpinan Edukom</p><div class="ruang"></div><p class="nama">&nbsp;</p></div>
        </div>
    </section>
    <a href="{{ route('tentor.honorarium') }}" class="group inline-flex print:hidden min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Slip honorarium</a>
    <article class="pixel-grid relative overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
        <div class="absolute top-3 right-3 grid grid-cols-2 gap-1" aria-hidden="true"><span class="pixel-float size-1.5 rounded-[2px] bg-jingga"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="pixel-pulse size-1.5 rounded-[2px] bg-jingga"></span></div>
        <p class="relative pr-10 text-[12px] text-white/90">{{ $c['tutor']['name'] ?? '' }} · Versi {{ $slip['version'] }}@if ($slip['is_revision']) (revisi: {{ $slip['revision_reason'] }})@endif @unless ($slip['is_current'])· <b>bukan versi terbaru</b>@endunless</p>
        <p class="relative mt-2 text-[12px] text-white/90">Total honorarium</p>
        <p class="relative text-[24px] leading-8 font-extrabold tracking-tight tabular-nums">Rp {{ number_format($slip['total'], 0, ',', '.') }}</p>
        <p class="relative mt-1"><span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold">{{ $slip['payment']['status_label'] }}</span></p>
    </article>
    <div id="slip" data-csrf="{{ csrf_token() }}" data-id="{{ $slip['id'] }}">
        <section class="mt-3 overflow-hidden rounded-card border border-line bg-white">
            <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3"><h2 class="text-[16px] leading-[22px] font-semibold">Rincian Komponen &amp; Penyesuaian</h2><span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ count($c['lines']) + count($c['adjustments']) }} item</span></div>
            <ul class="divide-y divide-line">
                @foreach ($c['lines'] as $l)
                    <li class="flex items-start justify-between gap-2 px-4 py-3"><div class="flex min-w-0 flex-col gap-0.5"><span class="text-[14px] leading-5 font-semibold">{{ $l['component'] }}@if ($l['school']) · {{ $l['school'] }}@endif</span><span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ \Carbon\Carbon::parse($l['date'])->format('d/m/Y') }}</span></div><span class="shrink-0 text-[14px] leading-5 font-semibold tabular-nums">Rp {{ number_format($l['amount'], 0, ',', '.') }}</span></li>
                @endforeach
                @foreach ($c['adjustments'] as $a)
                    <li class="flex items-start justify-between gap-2 bg-surface px-4 py-3"><div class="flex min-w-0 flex-col gap-0.5"><span class="text-[14px] leading-5 font-semibold">Penyesuaian: {{ $a['reason'] }}</span></div><span class="shrink-0 text-[14px] leading-5 font-semibold text-royal tabular-nums">Rp {{ number_format($a['amount'], 0, ',', '.') }}</span></li>
                @endforeach
            </ul>
            <div class="flex items-center justify-between border-t border-line px-4 py-3"><span class="text-[14px] font-semibold">Total</span><span class="text-[18px] leading-6 font-extrabold text-royal tabular-nums">Rp {{ number_format($slip['total'], 0, ',', '.') }}</span></div>
        </section>

         <h2 class="mt-5 font-extrabold tracking-tight">Status pembayaran: {{ $slip['payment']['status_label'] }}</h2>
        <p class="text-muted">Dibayar Rp {{ number_format($slip['payment']['paid'], 0, ',', '.') }} dari Rp {{ number_format($slip['payment']['approved'], 0, ',', '.') }}@if ($slip['payment']['planned_pay_on']) · rencana bayar {{ \Carbon\Carbon::parse($slip['payment']['planned_pay_on'])->format('d/m/Y') }}@endif</p>
        @foreach ($slip['payment']['items'] as $p)<p>{{ \Carbon\Carbon::parse($p['paid_on'])->format('d/m/Y') }} · Rp {{ number_format($p['amount'], 0, ',', '.') }} · {{ $p['method_label'] }}</p>@endforeach

        <div class="mt-4 space-y-2 print:hidden">
            <button type="button" onclick="window.print()" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-full border border-royal bg-white px-4 text-[14px] leading-5 font-semibold text-royal transition-all duration-150 active:scale-[0.97]"><x-icon name="print" class="size-4" />Cetak / simpan PDF</button>
            <a href="/api/v1/tentor/payroll-slips/{{ $slip['id'] }}/download" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-full border border-line bg-white px-4 text-[14px] leading-5 font-semibold transition-all duration-150 active:scale-[0.97]"><x-icon name="download" class="size-4" />Unduh CSV</a>
            @if ($slip['is_current'])
                @if ($slip['receipt_confirmed_at'])
                    <p class="rounded-card border border-line bg-white p-3">Penerimaan sudah Anda konfirmasi.</p>
                @elseif ($slip['payment']['paid'] > 0)
                    <div id="notice" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-3 text-danger"></div>
                    <div id="confirm-wait" class="wait-bar hidden" aria-hidden="true"></div>
                    <button type="button" id="confirm" class="inline-flex min-h-12 w-full items-center justify-center gap-1.5 rounded-full bg-jingga px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]"><x-icon name="check_circle" class="size-5" />Saya sudah menerima pembayaran</button>
                @endif
            @endif
        </div>

        <section class="mt-6 print:hidden" id="objections">
            <h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Sanggahan</h2>
            @foreach ($slip['objections'] as $o)
                <div class="mt-2 rounded-card border border-line bg-white p-3" data-objection="{{ $o['id'] }}">
                    <p><b>{{ $o['subject_label'] }}</b> · {{ $o['status_label'] }}</p>
                    <p class="text-muted">{{ $o['reason'] }}</p>
                    @if ($o['admin_note'])<p>Tanggapan Admin: {{ $o['admin_note'] }}</p>@endif
                    @if ($o['owner_note'])<p>Keputusan Owner: {{ $o['owner_note'] }}</p>@endif
                    @if ($o['proposed_amount'] !== null)<p>Penyesuaian disetujui Rp {{ number_format($o['proposed_amount'], 0, ',', '.') }} dan tampil pada slip periode berjalan.</p>@endif
                    @if ($o['needs_info'])
                        <label class="mt-2 block font-medium" for="info{{ $o['id'] }}">Lengkapi informasi yang diminta</label>
                        <textarea id="info{{ $o['id'] }}" rows="3" class="field block"></textarea>
                        <button type="button" class="act-info btn btn-primary mt-2 min-h-12 w-full" data-id="{{ $o['id'] }}">Kirim informasi</button>
                    @endif
                    @if ($o['can_withdraw'])
                        <button type="button" class="act-withdraw btn btn-secondary mt-2 min-h-12 w-full" data-id="{{ $o['id'] }}">Tarik sanggahan</button>
                    @endif
                </div>
            @endforeach
            <div id="obj-error" role="alert" class="mt-2 hidden rounded-card border border-line bg-danger-bg p-3 text-danger"></div>
            @if ($slip['can_object'])
                <div class="mt-3 rounded-card border border-line bg-white p-3">
                    <p class="font-medium">Ajukan sanggahan (batas {{ \Carbon\Carbon::parse($slip['objection_deadline'])->timezone('Asia/Jakarta')->format('d/m/Y') }})</p>
                    <label class="mt-2 block" for="obj-subject">Hal yang disanggah</label>
                    <select id="obj-subject" class="field block min-h-12">
                        @foreach (\App\Enums\ObjectionSubject::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                    </select>
                    <label class="mt-2 block" for="obj-reason">Alasan</label>
                    <textarea id="obj-reason" rows="3" class="field block"></textarea>
                    <label class="mt-2 block" for="obj-evidence">Bukti pendukung (keterangan)</label>
                    <input id="obj-evidence" maxlength="255" class="field block min-h-12">
                    <button type="button" id="obj-send" class="btn btn-primary mt-3 min-h-12 w-full">Kirim sanggahan</button>
                    <div id="obj-wait" class="wait-bar mt-2 hidden" aria-hidden="true"></div>
                </div>
            @elseif ($slip['is_current'])
                <p class="mt-2 text-muted">Sanggahan baru tidak dapat diajukan (batas waktu lewat atau masih ada sanggahan diproses).</p>
            @endif
        </section>

        @if (count($slip['versions']) > 1)
            <h2 class="mt-5 flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Versi slip</h2>
            <ul class="space-y-2">
                @foreach ($slip['versions'] as $v)
                    <li><a href="{{ route('tentor.honorarium.show', $v['id']) }}" class="card-lift block min-h-12 rounded-card border border-line bg-white p-3">v{{ $v['version'] }}@if ($v['is_current']) (terbaru)@endif · Rp {{ number_format($v['total'], 0, ',', '.') }}@if ($v['revision_reason']) · {{ $v['revision_reason'] }}@endif</a></li>
                @endforeach
            </ul>
        @endif
    </div>
    <script>
    (() => {
        const b = document.getElementById('confirm'); if (!b) return;
        const root = document.getElementById('slip');
        b.addEventListener('click', async () => {
            const restore = window.edukomBusy(b, 'Memproses…'), cw = document.getElementById('confirm-wait'); cw.classList.remove('hidden');
            const r = await fetch('/api/v1/tentor/payroll-slips/' + root.dataset.id + '/confirm-receipt', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' } });
            if (r.ok) { location.reload(); return; }
            const j = await r.json().catch(() => ({})), n = document.getElementById('notice');
            n.textContent = j.message || 'Konfirmasi belum berhasil.'; n.classList.remove('hidden'); restore(); cw.classList.add('hidden');
        });
    })();
    </script>
    <script>
    (() => {
        const root = document.getElementById('slip'), err = document.getElementById('obj-error');
        const call = async (url, body, btn, text) => {
            err.classList.add('hidden');
            const restore = window.edukomBusy(btn, text || 'Mengirim…'), ow = document.getElementById('obj-wait'); if (ow) ow.classList.remove('hidden');
            const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body || {}) });
            if (r.ok) { location.reload(); return; }
            restore(); if (ow) ow.classList.add('hidden');
            const j = await r.json().catch(() => ({}));
            err.textContent = Object.values(j.errors || {}).flat()[0] || j.message || 'Permintaan belum berhasil.'; err.classList.remove('hidden');
        };
        document.getElementById('obj-send')?.addEventListener('click', () => call('/api/v1/tentor/payroll-slips/' + root.dataset.id + '/objections', { subject: document.getElementById('obj-subject').value, reason: document.getElementById('obj-reason').value, evidence_note: document.getElementById('obj-evidence').value }, document.getElementById('obj-send'), 'Mengirim…'));
        document.querySelectorAll('.act-withdraw').forEach(b => b.addEventListener('click', () => confirm('Tarik sanggahan ini?') && call('/api/v1/tentor/objections/' + b.dataset.id + '/withdraw', {}, b, 'Memproses…')));
        document.querySelectorAll('.act-info').forEach(b => b.addEventListener('click', () => call('/api/v1/tentor/objections/' + b.dataset.id + '/info', { info: document.getElementById('info' + b.dataset.id).value }, b, 'Mengirim…')));
    })();
    </script>
</x-layouts.tentor>
