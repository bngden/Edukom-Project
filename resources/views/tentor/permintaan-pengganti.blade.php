<x-layouts.tentor title="Permintaan pengganti" active="izin" heading="Permintaan Menjadi Pengganti" :eyebrow="now()->translatedFormat('l, j M Y')">
    <span class="sr-only">Permintaan menjadi pengganti</span>
    <a href="{{ route('tentor.izin') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Izin</a>
    <div id="inbox" data-csrf="{{ csrf_token() }}" class="flex flex-col gap-3">
        <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>
        <ul class="stagger grid gap-4 md:grid-cols-2 md:items-stretch">
            @forelse ($items as $i)
                <li class="group flex flex-col justify-between gap-4 rounded-card border border-line bg-white p-4 transition-all duration-200 hover:-translate-y-0.5 hover:border-royal/35 md:p-5" data-id="{{ $i['id'] }}">
                    <div class="flex flex-col gap-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5">
                                <strong class="rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium {{ $i['approved'] ? 'bg-[#e8f7f0] text-[#156e44]' : 'bg-royal-50 text-royal' }}">{{ $i['approved'] ? 'Disahkan' : $i['status_label'] }}</strong>
                                @if ($i['is_urgent'])<strong class="rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] leading-[14px] font-medium text-white">Mendadak</strong>@endif
                            </span>
                            @if ($i['can_respond'])<span class="inline-flex items-center gap-1 rounded-[2px] bg-jingga-50 px-2 py-0.5 text-[11px] leading-[14px] font-medium tabular-nums"><x-icon name="warning" class="size-3.5 text-[#b45309]" />Jawab sebelum {{ \Carbon\Carbon::parse($i['expires_at'])->timezone('Asia/Jakarta')->format('d/m · H.i') }}</span>@endif
                        </div>
                        <h2 class="text-[18px] leading-6 font-extrabold tracking-tight">{{ $i['school'] }}@if ($i['group']) · {{ $i['group'] }}@endif</h2>
                        <div class="flex items-center justify-between gap-2 rounded-[12px] border border-line bg-surface px-3 py-2 tabular-nums">
                            <span class="text-[14px] leading-5 font-semibold">{{ \Carbon\Carbon::parse($i['date'])->translatedFormat('D, d M Y') }}</span>
                            <span class="text-[14px] leading-5 font-semibold text-royal">{{ str_replace(':', '.', str_replace(['–', '-'], ' → ', $i['time'])) }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="flex flex-col gap-0.5"><span class="text-[11px] leading-[14px] font-medium text-muted">Menggantikan</span><span class="text-[14px] leading-5 font-semibold">{{ $i['original_tutor'] }}</span></div>
                            <div class="flex flex-col gap-0.5"><span class="text-[11px] leading-[14px] font-medium text-muted">Perkiraan Transport</span><span class="text-[14px] leading-5 font-semibold text-royal tabular-nums">{{ $i['transport_estimate'] === null ? '—' : 'Rp'.number_format($i['transport_estimate'], 0, ',', '.') }}</span></div>
                        </div>
                    </div>
                    @if ($i['can_respond'])
                        <div class="flex flex-col gap-2">
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" class="reject-toggle inline-flex min-h-11 items-center justify-center rounded-full border border-[#dc2626] bg-white px-3 text-[14px] leading-5 font-semibold text-[#dc2626] transition-all duration-150 active:scale-[0.97]" aria-expanded="false">Tolak</button>
                                <button type="button" class="accept inline-flex min-h-11 items-center justify-center rounded-full bg-royal px-3 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Terima Kesediaan</button>
                            </div>
                            <div class="reject-panel hidden flex-col gap-2 rounded-[12px] border border-line bg-surface p-3">
                                <label class="text-[12px] leading-4 font-medium">Alasan Menolak
                                    <select class="reason field mt-1 block min-h-11 text-base" aria-label="Alasan menolak"><option value="">Alasan menolak…</option>@foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></label>
                                <button type="button" class="decline inline-flex min-h-11 w-full items-center justify-center rounded-full bg-[#dc2626] px-4 text-[14px] leading-5 font-semibold text-white transition-all duration-150 active:scale-[0.97]">Konfirmasi Tolak</button>
                            </div>
                        </div>
                    @endif
                    @if ($i['can_withdraw'])<button type="button" class="withdraw inline-flex min-h-11 w-full items-center justify-center rounded-full border border-line bg-white px-4 text-[12px] leading-4 font-medium text-muted transition-all duration-150 hover:bg-surface active:scale-[0.97]">Batalkan Kesediaan</button>@endif
                </li>
            @empty
                <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted md:col-span-2">Belum ada permintaan.</li>
            @endforelse
        </ul>
    </div>
    <style>.reject-panel:not(.hidden) { display: flex; }</style>

    <script>
    (() => {
        const root = document.getElementById('inbox'), $ = (i) => document.getElementById(i);
        const hdr = { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const show = (el, m) => { el.textContent = m; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        async function post(li, path, body, ok, btn, busyText) {
            $('errors').classList.add('hidden');
            const restore = window.edukomBusy(btn, busyText || 'Mengirim…');
            try {
                const r = await fetch('/api/v1/tentor/substitute-requests/items/' + li.dataset.id + path, { method: 'POST', credentials: 'same-origin', headers: hdr, body: JSON.stringify(body) }); const j = await r.json().catch(() => ({}));
                if (!r.ok) { restore(); show($('errors'), Object.values(j.errors || {}).flat()[0] || j.message || 'Permintaan belum dapat diproses.'); return; }
                show($('notice'), ok); setTimeout(() => location.reload(), 900);
            } catch (e) { restore(); show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); }
        }
        document.querySelectorAll('.reject-toggle').forEach(b => b.addEventListener('click', () => { const p = b.closest('li').querySelector('.reject-panel'); const open = p.classList.toggle('hidden') === false; b.setAttribute('aria-expanded', open); }));
        document.querySelectorAll('.accept').forEach(b => b.addEventListener('click', () => post(b.closest('li'), '/respond', { accept: true }, 'Kesediaan dikirim. Menunggu pengesahan Admin.', b, 'Mengirim…')));
        document.querySelectorAll('.decline').forEach(b => b.addEventListener('click', () => { const li = b.closest('li'), v = li.querySelector('.reason').value; if (!v) { show($('errors'), 'Pilih alasan menolak.'); return; } post(li, '/respond', { accept: false, rejection_reason_id: Number(v) }, 'Permintaan ditolak.', b, 'Memproses…'); }));
        document.querySelectorAll('.withdraw').forEach(b => b.addEventListener('click', () => { if (confirm('Batalkan kesediaan?')) post(b.closest('li'), '/withdraw', {}, 'Kesediaan dibatalkan.', b, 'Memproses…'); }));
    })();
    </script>
</x-layouts.tentor>
