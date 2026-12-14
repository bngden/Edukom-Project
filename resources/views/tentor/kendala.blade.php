<x-layouts.tentor title="Kendala perangkat" active="akun" heading="Kendala Perangkat" :eyebrow="now()->translatedFormat('l, j M Y')">
    <a href="{{ route('tentor.akun') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Akun</a>
    <div id="dev" data-csrf="{{ csrf_token() }}" class="flex flex-col gap-4">
        <section class="flex flex-col gap-2">
            <div class="flex items-start gap-2 rounded-card bg-jingga-50 p-3"><x-icon name="warning" class="mt-0.5 size-5 shrink-0 text-[#b45309]" /><p class="text-[12px] leading-4 text-pretty">Pindai label QR perangkat atau ketik kode aset. Laporan kerusakan langsung menandai perangkat Rusak sampai Admin memverifikasi.</p></div>
            <div id="queued" class="hidden rounded-card bg-jingga-50 p-3 text-[12px] leading-4 font-medium text-[#b45309]"></div>
            <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-line bg-white p-4"></div>
            <div id="errors" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>
        </section>

        <div class="grid items-start gap-4 lg:grid-cols-12 lg:gap-6">
            <div class="flex min-w-0 flex-col gap-4 lg:col-span-7">
                <section class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 md:p-5">
                    <button type="button" id="scan" class="hidden min-h-12 w-full items-center justify-center gap-2 rounded-full bg-jingga px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]"><x-icon name="center_focus_strong" class="size-5" />Pindai QR dengan Kamera</button>
                    <div class="scan-frame rounded-card"><video id="video" class="hidden w-full rounded-card" playsinline muted></video></div>
                    <div class="flex items-center gap-2"><span class="h-px flex-1 bg-line"></span><span class="text-[11px] leading-[14px] font-medium text-muted">atau ketik kode aset</span><span class="h-px flex-1 bg-line"></span></div>
                    <div class="flex items-stretch gap-2">
                        <label for="code" class="sr-only">Kode aset</label>
                        <input id="code" autocomplete="off" autocapitalize="characters" placeholder="EDK-PC-042" class="field block min-h-11 min-w-0 flex-1 text-[14px] font-semibold tracking-wider uppercase tabular-nums">
                        <button type="button" id="find" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-full bg-royal px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Cari perangkat</button>
                    </div>
                    <div id="find-skeleton" class="hidden space-y-2" aria-hidden="true"><div class="skeleton-shimmer h-5 w-2/3"></div><div class="skeleton-shimmer h-4 w-full"></div><div class="skeleton-shimmer h-12 w-full"></div></div>
                </section>

                <section id="form" class="hidden rounded-card border border-line bg-white p-4 md:p-5">
                    <div class="rounded-[12px] bg-surface p-3"><h2 class="text-[16px] leading-[22px] font-semibold tabular-nums" id="d-title"></h2>
                        <p class="text-[12px] leading-4 text-muted" id="d-sub"></p>
                        <p id="d-warn" class="mt-1 hidden text-danger"></p></div>
                    <div id="d-fields" class="mt-4 flex flex-col gap-4">
                        <div class="flex flex-col gap-1"><label class="text-[14px] leading-5 font-semibold" for="cat">Kategori Kendala</label><select id="cat" class="field block min-h-11"></select></div>
                        <div class="flex flex-col gap-1"><label class="text-[14px] leading-5 font-semibold" for="desc">Uraian Kendala</label><textarea id="desc" rows="3" placeholder="Jelaskan kondisi kerusakan atau gejala yang muncul saat digunakan..." class="field block"></textarea></div>
                        <div class="flex flex-col gap-1"><label class="text-[14px] leading-5 font-semibold" for="photo">Foto Perangkat</label>
                            <input id="photo" type="file" accept="image/jpeg,image/png" capture="environment" class="dropzone block min-h-12 w-full rounded-[12px] border border-dashed border-line bg-surface p-3 text-[12px]"></div>
                        <button type="button" id="send" class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-royal px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Kirim laporan</button>
                        <div id="send-wait" class="wait-bar hidden" aria-hidden="true"></div>
                    </div>
                </section>
            </div>

            <section class="flex min-w-0 flex-col gap-3 lg:col-span-5">
                <div class="flex items-center justify-between"><h2 class="flex items-center gap-2 text-[18px] leading-6 font-extrabold tracking-tight"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Laporan Saya</h2><span class="text-[11px] font-medium text-muted tabular-nums">{{ count($reports) }} laporan</span></div>
                <ul class="stagger flex flex-col gap-3">
                    @forelse ($reports as $r)
                        @php($rs = strtolower($r['status_label']))
                        <li class="flex flex-col gap-1.5 rounded-card border border-line bg-white p-4">
                            <div class="flex items-start justify-between gap-2"><p class="text-[14px] leading-5 font-semibold tabular-nums">{{ $r['asset_code'] }} · {{ $r['category'] }}</p>
                                <strong class="inline-flex shrink-0 items-center rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium {{ str_contains($rs, 'tolak') ? 'bg-[#fee2e2]' : (str_contains($rs, 'verifikasi') || str_contains($rs, 'selesai') || str_contains($rs, 'setuju') ? 'bg-[#e8f7f0] text-[#156e44]' : 'bg-jingga-50 text-[#b45309]') }}">{{ $r['status_label'] }}</strong></div>
                            <p class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ $r['number'] }} · {{ \Carbon\Carbon::parse($r['reported_at'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</p>
                            <p class="text-[14px] leading-5 text-pretty">{{ $r['description'] }}</p>
                            @if ($r['decision_note'])<p class="rounded-[12px] border border-line bg-surface px-3 py-2 text-[12px] leading-4">Catatan Admin: {{ $r['decision_note'] }}</p>@endif
                        </li>
                    @empty
                        <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada laporan.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
    <style>#scan:not(.hidden) { display: flex; }</style>

    <script>
    (() => {
        const root = document.getElementById('dev'), $ = (i) => document.getElementById(i);
        const show = (el, m) => { el.textContent = m; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        const hdr = { 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const KEY = 'kendala-queue';
        let device = null;
        const queue = () => JSON.parse(localStorage.getItem(KEY) || '[]');
        const save = (q) => localStorage.setItem(KEY, JSON.stringify(q));
        const toBlob = (s) => fetch(s).then(r => r.blob());
        const toData = (f) => new Promise(res => { const r = new FileReader(); r.onload = () => res(r.result); r.readAsDataURL(f); });
        const paintQueue = () => { const n = queue().length; if (n) show($('queued'), n + ' laporan menunggu sinyal dan akan dikirim otomatis.'); else $('queued').classList.add('hidden'); };

        async function findInner(code) {
            $('errors').classList.add('hidden'); $('form').classList.add('hidden');
            const r = await fetch('/api/v1/tentor/devices/lookup?code=' + encodeURIComponent(code.trim()), { credentials: 'same-origin', headers: hdr });
            if (r.status === 404) { show($('errors'), 'Perangkat tidak ditemukan di sekolah tempat Anda bertugas.'); return; }
            if (!r.ok) { show($('errors'), 'Pencarian belum berhasil.'); return; }
            device = (await r.json()).data;
            $('d-title').textContent = device.asset_code + ' · ' + (device.type || '');
            $('d-sub').textContent = [device.brand, device.model, device.school, 'Status: ' + device.status_label].filter(Boolean).join(' · ');
            $('cat').innerHTML = ''; device.categories.forEach(c => { const o = document.createElement('option'); o.value = c.id; o.textContent = c.name + (c.is_damage ? ' (kerusakan)' : ''); $('cat').appendChild(o); });
            $('d-warn').classList.toggle('hidden', device.reportable); $('d-warn').textContent = device.reportable ? '' : 'Perangkat berstatus ' + device.status_label + ' sehingga tidak dapat dilaporkan lagi.';
            $('d-fields').classList.toggle('hidden', !device.reportable);
            $('form').classList.remove('hidden');
        }
        async function find(code) {
            const restore = window.edukomBusy($('find'), 'Mencari…'); $('find-skeleton').classList.remove('hidden');
            try { await findInner(code); } catch (e) { show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); } finally { restore(); $('find-skeleton').classList.add('hidden'); }
        }
        $('find').addEventListener('click', () => find($('code').value));

        async function post(item) {
            const fd = new FormData(); fd.append('device_id', item.device_id); fd.append('category_id', item.category_id); fd.append('description', item.description);
            fd.append('photo', await toBlob(item.photo), 'foto.jpg');
            return fetch('/api/v1/tentor/device-issue-reports', { method: 'POST', credentials: 'same-origin', headers: hdr, body: fd });
        }
        async function flush() {
            let q = queue(); if (!q.length) return;
            const rest = [];
            for (const item of q) {
                try { const r = await post(item); if (!r.ok && r.status >= 500) rest.push(item); } catch (e) { rest.push(item); }
            }
            save(rest); if (rest.length < q.length) location.reload(); else paintQueue();
        }
        $('send').addEventListener('click', async () => {
            $('errors').classList.add('hidden');
            const f = $('photo').files[0];
            if (!$('desc').value.trim()) { show($('errors'), 'Uraian wajib diisi.'); return; }
            if (!f) { show($('errors'), 'Foto perangkat wajib dilampirkan.'); return; }
            const item = { device_id: device.id, category_id: $('cat').value, description: $('desc').value, photo: await toData(f) };
            const restore = window.edukomBusy($('send'), 'Mengirim…'); $('send-wait').classList.remove('hidden');
            try {
                const r = await post(item); const j = await r.json().catch(() => ({}));
                if (!r.ok) { show($('errors'), Object.values(j.errors || {}).flat()[0] || j.message || 'Laporan belum dapat dikirim.'); restore(); $('send-wait').classList.add('hidden'); return; }
                show($('notice'), 'Laporan terkirim.'); setTimeout(() => location.reload(), 900);
            } catch (e) {
                if (f.size > 3 * 1024 * 1024) { show($('errors'), 'Tidak ada sinyal dan foto terlalu besar untuk disimpan. Coba lagi saat tersambung.'); restore(); $('send-wait').classList.add('hidden'); return; }
                const q = queue(); q.push(item); save(q); show($('notice'), 'Tidak ada sinyal. Laporan disimpan dan dikirim otomatis saat tersambung.'); paintQueue(); restore(); $('send-wait').classList.add('hidden');
            }
        });
        window.addEventListener('online', flush); flush(); paintQueue();

        if ('BarcodeDetector' in window && navigator.mediaDevices?.getUserMedia) {
            $('scan').classList.remove('hidden');
            $('scan').addEventListener('click', async () => {
                const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).catch(() => null);
                if (!stream) { show($('errors'), 'Kamera tidak dapat dibuka. Ketik kode aset.'); return; }
                const v = $('video'); v.srcObject = stream; v.classList.remove('hidden'); await v.play();
                const det = new BarcodeDetector({ formats: ['qr_code'] });
                const tick = async () => {
                    const codes = await det.detect(v).catch(() => []);
                    if (codes.length) { stream.getTracks().forEach(t => t.stop()); v.classList.add('hidden'); $('code').value = codes[0].rawValue; find(codes[0].rawValue); return; }
                    requestAnimationFrame(tick);
                };
                tick();
            });
        }
    })();
    </script>
</x-layouts.tentor>
