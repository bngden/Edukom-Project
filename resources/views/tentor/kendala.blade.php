<x-layouts.tentor title="Kendala perangkat" active="akun">
    <a href="{{ route('tentor.akun') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Akun</a>
    <p class="text-muted">Pindai label QR perangkat atau ketik kode aset. Laporan kerusakan langsung menandai perangkat Rusak sampai Admin memverifikasi.</p>
    <div id="dev" data-csrf="{{ csrf_token() }}">
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>
        <div id="queued" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>

        <section class="mt-4 rounded-card border border-line bg-white p-4">
            <label class="block text-[12px] font-medium text-muted" for="code">Kode aset</label>
            <input id="code" autocomplete="off" autocapitalize="characters" class="field block min-h-12">
            <button type="button" id="find" class="btn btn-primary mt-2 min-h-12 w-full">Cari perangkat</button>
            <button type="button" id="scan" class="btn btn-secondary mt-2 hidden min-h-12 w-full">Pindai QR dengan kamera</button>
            <div class="scan-frame mt-2 rounded-card"><video id="video" class="hidden w-full rounded-card" playsinline muted></video></div>
            <div id="find-skeleton" class="mt-3 hidden space-y-2" aria-hidden="true"><div class="skeleton-shimmer h-5 w-2/3"></div><div class="skeleton-shimmer h-4 w-full"></div><div class="skeleton-shimmer h-12 w-full"></div></div>
        </section>

        <section id="form" class="mt-4 hidden rounded-card border border-line bg-white p-4">
            <p class="font-semibold" id="d-title"></p>
            <p class="text-muted" id="d-sub"></p>
            <p id="d-warn" class="mt-1 hidden text-danger"></p>
            <div id="d-fields">
                <label class="mt-3 block text-[12px] font-medium text-muted" for="cat">Kategori kendala</label>
                <select id="cat" class="field block min-h-12"></select>
                <label class="mt-3 block text-[12px] font-medium text-muted" for="desc">Uraian</label>
                <textarea id="desc" rows="4" class="field block"></textarea>
                <label class="mt-3 block text-[12px] font-medium text-muted" for="photo">Foto perangkat</label>
                <input id="photo" type="file" accept="image/jpeg,image/png" capture="environment" class="dropzone block min-h-12 w-full rounded-card border border-dashed border-line bg-white p-2 text-[12px]">
                <button type="button" id="send" class="btn btn-primary mt-3 min-h-12 w-full">Kirim laporan</button>
                <div id="send-wait" class="wait-bar mt-2 hidden" aria-hidden="true"></div>
            </div>
        </section>

        <h2 class="mt-6 flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Laporan saya</h2>
        <ul class="stagger mt-2 space-y-3">
            @forelse ($reports as $r)
                <li class="rounded-card border border-line bg-white p-4">
                    <p class="font-semibold">{{ $r['asset_code'] }} · {{ $r['category'] }}</p>
                    <p class="text-muted">{{ $r['number'] }} · {{ $r['status_label'] }} · {{ \Carbon\Carbon::parse($r['reported_at'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</p>
                    <p>{{ $r['description'] }}</p>
                    @if ($r['decision_note'])<p>Catatan Admin: {{ $r['decision_note'] }}</p>@endif
                </li>
            @empty
                <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada laporan.</li>
            @endforelse
        </ul>
    </div>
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
