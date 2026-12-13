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

        <section class="mt-6 print:hidden" id="objections">
            <h2 class="font-semibold">Sanggahan</h2>
            @foreach ($slip['objections'] as $o)
                <div class="mt-2 rounded-card border border-line bg-white p-3" data-objection="{{ $o['id'] }}">
                    <p><b>{{ $o['subject_label'] }}</b> · {{ $o['status_label'] }}</p>
                    <p class="text-muted">{{ $o['reason'] }}</p>
                    @if ($o['admin_note'])<p>Tanggapan Admin: {{ $o['admin_note'] }}</p>@endif
                    @if ($o['owner_note'])<p>Keputusan Owner: {{ $o['owner_note'] }}</p>@endif
                    @if ($o['proposed_amount'] !== null)<p>Penyesuaian disetujui Rp {{ number_format($o['proposed_amount'], 0, ',', '.') }} dan tampil pada slip periode berjalan.</p>@endif
                    @if ($o['needs_info'])
                        <label class="mt-2 block font-medium" for="info{{ $o['id'] }}">Lengkapi informasi yang diminta</label>
                        <textarea id="info{{ $o['id'] }}" rows="3" class="block w-full rounded-card border border-line p-3"></textarea>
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
                    <select id="obj-subject" class="block min-h-12 w-full rounded-card border border-line px-3">
                        @foreach (\App\Enums\ObjectionSubject::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                    </select>
                    <label class="mt-2 block" for="obj-reason">Alasan</label>
                    <textarea id="obj-reason" rows="3" class="block w-full rounded-card border border-line p-3"></textarea>
                    <label class="mt-2 block" for="obj-evidence">Bukti pendukung (keterangan)</label>
                    <input id="obj-evidence" maxlength="255" class="block min-h-12 w-full rounded-card border border-line px-3">
                    <button type="button" id="obj-send" class="btn btn-primary mt-3 min-h-12 w-full">Kirim sanggahan</button>
                </div>
            @elseif ($slip['is_current'])
                <p class="mt-2 text-muted">Sanggahan baru tidak dapat diajukan (batas waktu lewat atau masih ada sanggahan diproses).</p>
            @endif
        </section>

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
    <script>
    (() => {
        const root = document.getElementById('slip'), err = document.getElementById('obj-error');
        const call = async (url, body) => {
            err.classList.add('hidden');
            const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body || {}) });
            if (r.ok) { location.reload(); return; }
            const j = await r.json().catch(() => ({}));
            err.textContent = Object.values(j.errors || {}).flat()[0] || j.message || 'Permintaan belum berhasil.'; err.classList.remove('hidden');
        };
        document.getElementById('obj-send')?.addEventListener('click', () => call('/api/v1/tentor/payroll-slips/' + root.dataset.id + '/objections', { subject: document.getElementById('obj-subject').value, reason: document.getElementById('obj-reason').value, evidence_note: document.getElementById('obj-evidence').value }));
        document.querySelectorAll('.act-withdraw').forEach(b => b.addEventListener('click', () => confirm('Tarik sanggahan ini?') && call('/api/v1/tentor/objections/' + b.dataset.id + '/withdraw')));
        document.querySelectorAll('.act-info').forEach(b => b.addEventListener('click', () => call('/api/v1/tentor/objections/' + b.dataset.id + '/info', { info: document.getElementById('info' + b.dataset.id).value })));
    })();
    </script>
</x-layouts.tentor>
