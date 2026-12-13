<x-layouts.tentor title="Permintaan pengganti" active="izin">
    <a href="{{ route('tentor.izin') }}" class="inline-flex min-h-12 items-center underline">← Izin</a>
    <h1 class="text-[20px] leading-7 font-semibold">Permintaan menjadi pengganti</h1>
    <div id="inbox" data-csrf="{{ csrf_token() }}">
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>
        <ul class="mt-4 space-y-3">
            @forelse ($items as $i)
                <li class="rounded-card border border-line bg-white p-4" data-id="{{ $i['id'] }}">
                    <p class="font-semibold">{{ $i['school'] }}@if ($i['group']) · {{ $i['group'] }}@endif</p>
                    <p>{{ \Carbon\Carbon::parse($i['date'])->translatedFormat('D, d M Y') }} · {{ $i['time'] }}</p>
                    <p class="text-muted">Menggantikan {{ $i['original_tutor'] }}@if ($i['is_urgent']) · <strong>Mendadak</strong>@endif</p>
                    <p class="text-muted">Perkiraan transport: {{ $i['transport_estimate'] === null ? '—' : 'Rp'.number_format($i['transport_estimate'], 0, ',', '.') }}</p>
                    <p class="mt-1"><strong>{{ $i['approved'] ? 'Disahkan' : $i['status_label'] }}</strong>@if ($i['can_respond']) · jawab sebelum {{ \Carbon\Carbon::parse($i['expires_at'])->timezone('Asia/Jakarta')->format('d/m H.i') }}@endif</p>
                    @if ($i['can_respond'])
                        <div class="mt-3 grid gap-2">
                            <button type="button" class="accept btn btn-primary min-h-12 w-full">Terima</button>
                            <select class="reason block min-h-12 w-full rounded-card border border-line bg-white px-3 text-[16px]" aria-label="Alasan menolak"><option value="">Alasan menolak…</option>@foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
                            <button type="button" class="decline btn min-h-12 w-full border border-line">Tolak</button>
                        </div>
                    @endif
                    @if ($i['can_withdraw'])<button type="button" class="withdraw btn mt-3 min-h-12 w-full border border-line">Batalkan kesediaan</button>@endif
                </li>
            @empty
                <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada permintaan.</li>
            @endforelse
        </ul>
    </div>
    <script>
    (() => {
        const root = document.getElementById('inbox'), $ = (i) => document.getElementById(i);
        const hdr = { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const show = (el, m) => { el.textContent = m; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        async function post(li, path, body, ok) {
            $('errors').classList.add('hidden');
            try {
                const r = await fetch('/api/v1/tentor/substitute-requests/items/' + li.dataset.id + path, { method: 'POST', credentials: 'same-origin', headers: hdr, body: JSON.stringify(body) }); const j = await r.json().catch(() => ({}));
                if (!r.ok) { show($('errors'), Object.values(j.errors || {}).flat()[0] || j.message || 'Permintaan belum dapat diproses.'); return; }
                show($('notice'), ok); setTimeout(() => location.reload(), 900);
            } catch (e) { show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); }
        }
        document.querySelectorAll('.accept').forEach(b => b.addEventListener('click', () => post(b.closest('li'), '/respond', { accept: true }, 'Kesediaan dikirim. Menunggu pengesahan Admin.')));
        document.querySelectorAll('.decline').forEach(b => b.addEventListener('click', () => { const li = b.closest('li'), v = li.querySelector('.reason').value; if (!v) { show($('errors'), 'Pilih alasan menolak.'); return; } post(li, '/respond', { accept: false, rejection_reason_id: Number(v) }, 'Permintaan ditolak.'); }));
        document.querySelectorAll('.withdraw').forEach(b => b.addEventListener('click', () => { if (confirm('Batalkan kesediaan?')) post(b.closest('li'), '/withdraw', {}, 'Kesediaan dibatalkan.'); }));
    })();
    </script>
</x-layouts.tentor>
