<x-layouts.tentor title="Presensi" active="presensi">
    <div id="presensi" data-base="{{ url('/api/v1/tentor') }}" data-csrf="{{ csrf_token() }}">
        <div id="notice" role="status" aria-live="polite" class="mb-4 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="gps-wait" class="wait-bar mb-4 hidden" aria-hidden="true"></div>
        <div id="queue" class="mb-4 hidden rounded-card border border-line bg-jingga-50 p-4">
            <p class="font-semibold"><span id="queue-count">0</span> presensi menunggu kirim</p>
            <p class="text-muted">Tersimpan di HP dan terkirim otomatis saat sinyal kembali. Waktu resmi tetap dicek server.</p>
            <button type="button" id="queue-send" class="btn btn-secondary mt-3 min-h-12 w-full">Kirim sekarang</button>
        </div>

        <h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Sesi hari ini</h2>
        @forelse ($sessions as $s)
            <section class="mt-3 rounded-card border bg-white p-4 {{ $s['can_check_out'] ? 'border-royal/40' : 'border-line' }}" data-meeting="{{ $s['meeting_id'] }}" data-school="{{ $s['school'] }}">
                <div class="flex items-center justify-between gap-3 rounded-[12px] bg-surface p-3">
                    <span class="text-[18px] font-extrabold tracking-tight tabular-nums">{{ $s['starts_at'] }}</span>
                    <span class="flex flex-1 items-center gap-2" aria-hidden="true"><span class="h-px flex-1 bg-line"></span><span class="flex size-7 items-center justify-center rounded-full bg-royal text-white"><x-icon name="chevron_right" class="size-4" /></span><span class="h-px flex-1 bg-line"></span></span>
                    <span class="text-[18px] font-extrabold tracking-tight tabular-nums">{{ $s['ends_at'] }}</span>
                </div>
                <p class="mt-3 text-[16px] leading-6 font-semibold">{{ $s['school'] }}</p>
                <p class="text-[12px] font-medium tracking-wide text-muted uppercase">{{ $s['group'] }} · {{ $s['program'] }}</p>
                <p class="mt-2"><x-chip tone="neutral">{{ $s['cancelled'] ? 'Sesi dibatalkan' : $s['status_label'] }}</x-chip>
                    @if (in_array('late', $s['flags']) || in_array('late_over_tolerance', $s['flags']))<x-chip tone="warning">Terlambat {{ $s['late_minutes'] }} menit</x-chip>@endif
                    @if (in_array('offline', $s['flags']))<x-chip tone="info">Dikirim terlambat</x-chip>@endif</p>
                @if ($s['check_in_at'])<p class="mt-1 text-muted">Masuk {{ \Carbon\Carbon::parse($s['check_in_at'])->timezone('Asia/Jakarta')->format('H:i') }}@if ($s['check_out_at']) · Pulang {{ \Carbon\Carbon::parse($s['check_out_at'])->timezone('Asia/Jakarta')->format('H:i') }}@endif</p>@endif
                @unless ($s['cancelled'])
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <button type="button" data-act="check-in" class="btn btn-primary min-h-12 {{ $s['can_check_in'] ? 'ring-pulse' : '' }}" @disabled(! $s['can_check_in'])>Presensi masuk</button>
                        <button type="button" data-act="check-out" class="btn btn-primary min-h-12 {{ $s['can_check_out'] ? 'ring-pulse' : '' }}" @disabled(! $s['can_check_out'])>Presensi pulang</button>
                    </div>
                    @if (! $s['check_in_at'])<p class="mt-2 text-caption text-muted">Presensi masuk dibuka {{ $s['check_in_opens_at'] }}.</p>@endif
                @endunless
            </section>
        @empty
            <p class="mt-3 rounded-card border border-line px-4 py-8 text-center text-muted">Tidak ada sesi hari ini.</p>
        @endforelse

        <p id="perm-help" class="anim-down mt-4 hidden rounded-card border border-line bg-warning-bg p-4 text-muted">Izin lokasi ditolak. Buka pengaturan situs di peramban (ikon gembok di bilah alamat), ubah Lokasi menjadi Izinkan, lalu muat ulang halaman.</p>
        <p class="mt-4 text-caption text-muted">Lokasi hanya dibaca saat Anda menekan tombol presensi. Kendala teknis? <a href="{{ route('tentor.koreksi') }}" class="font-medium text-royal underline">Ajukan koreksi presensi</a> setelah sesi.</p>

        <h2 class="mt-8 flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Riwayat presensi</h2>
        <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
            @forelse ($history as $h)
                <li class="px-4 py-3">
                    <p class="font-semibold">{{ $h['type_label'] }} · {{ \Carbon\Carbon::parse($h['at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p>
                    <p class="text-muted">{{ $h['school'] }} · {{ $h['accepted'] ? 'Diterima' : 'Ditolak' }}@if ($h['distance_meters'] !== null) · {{ $h['distance_meters'] }} m dari sekolah @endif</p>
                    @if (! $h['accepted'])<p class="text-danger">{{ $h['reject_reason'] }}</p>@endif
                    @if ($h['offline'])<p class="text-caption text-muted">Dikirim terlambat dari antrean HP; menunggu verifikasi Admin.</p>@endif
                </li>
            @empty
                <li class="px-4 py-6 text-center text-muted">Belum ada presensi.</li>
            @endforelse
        </ul>
    </div>

    <script>
    (() => {
        const root = document.getElementById('presensi');
        const base = root.dataset.base, csrf = root.dataset.csrf, KEY = 'tentor-presensi-queue';
        const notice = document.getElementById('notice'), qBox = document.getElementById('queue'), qCount = document.getElementById('queue-count');
        const gw = document.getElementById('gps-wait');
        const say = (msg, bad) => { notice.textContent = msg; notice.classList.remove('hidden'); notice.classList.toggle('text-danger', !!bad); };
        const load = () => { try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { return []; } };
        const save = (q) => { localStorage.setItem(KEY, JSON.stringify(q)); qBox.classList.toggle('hidden', q.length === 0); qCount.textContent = q.length; };
        const post = (url, body) => fetch(base + url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) });

        async function flush() {
            let q = load(); if (!q.length || !navigator.onLine) return;
            const rest = [];
            for (const item of q) {
                try {
                    const r = await post(item.url, item.body);
                    if (r.status >= 500 || r.status === 419) rest.push(item);
                    else if (!r.ok) { const j = await r.json().catch(() => ({})); say((j.message || 'Presensi ditolak') + ' (' + item.label + ')', true); }
                } catch (e) { rest.push(item); }
            }
            save(rest);
            if (rest.length < q.length) setTimeout(() => location.reload(), 1200);
        }

        function locate() {
            return new Promise((resolve, reject) => navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }));
        }

        root.addEventListener('click', async (e) => {
            const btn = e.target.closest('button[data-act]'); if (!btn) return;
            const sec = btn.closest('[data-meeting]');
            if (!navigator.geolocation) { say('Peramban ini tidak mendukung lokasi.', true); return; }
            const restore = window.edukomBusy(btn, 'Membaca lokasi…'); gw.classList.remove('hidden'); say('Membaca lokasi…');
            let pos;
            try { pos = await locate(); } catch (err) {
                restore(); gw.classList.add('hidden');
                if (err.code === 1) document.getElementById('perm-help').classList.remove('hidden');
                say(err.code === 1 ? 'Izin lokasi diperlukan untuk presensi.' : 'Lokasi belum terbaca. Pindah ke tempat terbuka lalu coba lagi.', true); return;
            }
            btn.textContent = 'Mengirim…';
            const body = { lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: pos.coords.accuracy, client_at: new Date().toISOString() };
            const url = '/meetings/' + sec.dataset.meeting + '/' + btn.dataset.act;
            const label = (btn.dataset.act === 'check-in' ? 'Masuk' : 'Pulang') + ' ' + sec.dataset.school;
            try {
                const r = await post(url, body); const j = await r.json().catch(() => ({}));
                if (r.ok) { gw.classList.add('hidden'); say('Presensi tercatat.'); setTimeout(() => location.reload(), 800); return; }
                restore(); gw.classList.add('hidden');
                if (r.status >= 500 || r.status === 419) throw new Error('server');
                const d = j.errors && j.errors.distance_meters != null ? ' Jarak Anda ' + j.errors.distance_meters + ' m dari sekolah.' : '';
                say((j.message || 'Presensi ditolak.') + d, true);
            } catch (err) {
                // Tanpa sinyal: simpan di HP, kirim otomatis nanti.
                restore(); gw.classList.add('hidden');
                const q = load(); q.push({ url, body, label }); save(q);
                say('Tidak ada sinyal. Presensi disimpan di HP dan dikirim otomatis saat sinyal kembali.');
            }
        });

        document.getElementById('queue-send').addEventListener('click', flush);
        window.addEventListener('online', flush);
        save(load()); flush();
    })();
    </script>
</x-layouts.tentor>
