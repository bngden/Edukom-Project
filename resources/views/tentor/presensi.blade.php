@php($hm = fn ($v) => str_replace(':', '.', $v))
<x-layouts.tentor title="Presensi" active="presensi" heading="Presensi" :eyebrow="now()->translatedFormat('l, j M Y')">
    <x-slot:action><a href="{{ route('tentor.koreksi') }}" class="inline-flex items-center gap-1 rounded-full border border-royal bg-white px-3 py-2 text-[12px] leading-4 font-medium text-royal transition-all duration-150 hover:bg-royal-50 active:scale-[0.97]"><x-icon name="edit_note" class="size-4" />Koreksi Presensi</a></x-slot:action>
    <div id="presensi" data-base="{{ url('/api/v1/tentor') }}" data-csrf="{{ csrf_token() }}" class="grid items-start gap-5 lg:grid-cols-12 lg:gap-6">
        <div class="flex min-w-0 flex-col gap-4 lg:col-span-7">
            <aside class="divide-y divide-line rounded-card border border-line bg-white" aria-label="Status GPS dan antrean">
                <div class="flex items-center gap-1.5 px-3 py-2">
                    <x-icon name="pin_drop" id="gps-icon" class="size-[18px] shrink-0 text-muted" />
                    <span id="gps-title" class="shrink-0 text-[14px] leading-5 font-semibold">Lokasi</span>
                    <span id="gps-hint" class="truncate text-[12px] leading-4 text-muted">· memeriksa izin lokasi</span>
                </div>
                <div id="queue" class="hidden">
                    <div class="flex items-center justify-between gap-3 px-3 py-2">
                        <div class="flex min-w-0 items-center gap-1.5"><x-icon name="warning" class="size-[18px] shrink-0 text-[#b45309]" /><span class="text-[14px] leading-5 font-semibold tabular-nums"><span id="queue-count">0</span> antrean offline</span></div>
                        <button type="button" id="queue-send" class="shrink-0 rounded-full bg-jingga px-4 py-1 text-[11px] leading-[14px] font-medium text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Kirim sekarang</button>
                    </div>
                </div>
            </aside>
            <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-line bg-white p-4"></div>
            <div id="gps-wait" class="wait-bar hidden" aria-hidden="true"></div>

            <section aria-label="Sesi hari ini" class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-[18px] leading-6 font-extrabold tracking-tight"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Sesi hari ini</h2>
                    <span class="text-[11px] font-medium text-muted tabular-nums md:text-[12px]">{{ count($sessions) }} Sesi</span>
                </div>
                @forelse ($sessions as $s)
                    @php($live = $s['check_in_at'] && ! $s['check_out_at'] && ! $s['cancelled'])
                    @if ($live)
                        <section class="pixel-grid relative flex flex-col gap-3 overflow-hidden rounded-card bg-royal p-4 text-white md:gap-4 md:p-6" data-meeting="{{ $s['meeting_id'] }}" data-school="{{ $s['school'] }}">
                            <div class="absolute top-3.5 right-3.5 grid grid-cols-2 gap-1 opacity-80" aria-hidden="true"><span class="size-1.5 rounded-[2px] bg-jingga"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="size-1.5 rounded-[2px] bg-jingga/70"></span></div>
                            <div class="flex items-center gap-2 pr-6">
                                <span class="rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] leading-[14px] font-medium tracking-wider text-white uppercase">Sedang mengajar</span>
                                <span class="text-[12px] leading-4 font-medium tabular-nums opacity-90">{{ $hm($s['starts_at']) }} → {{ $hm($s['ends_at']) }}</span>
                            </div>
                            <div class="flex flex-col gap-0.5">
                                <h3 class="text-[22px] leading-7 font-extrabold tracking-tight">{{ $s['school'] }}</h3>
                                <p class="text-[12px] leading-4 opacity-90 md:text-[14px] md:leading-5">{{ $s['group'] }} · {{ $s['program'] }}</p>
                            </div>
                            @if (in_array('late', $s['flags']) || in_array('late_over_tolerance', $s['flags']) || in_array('offline', $s['flags']))
                                <p class="flex flex-wrap gap-1.5 text-[11px] font-medium">
                                    @if (in_array('late', $s['flags']) || in_array('late_over_tolerance', $s['flags']))<span class="rounded-full bg-white/15 px-2 py-0.5">Terlambat {{ $s['late_minutes'] }} menit</span>@endif
                                    @if (in_array('offline', $s['flags']))<span class="rounded-full bg-white/15 px-2 py-0.5">Dikirim terlambat</span>@endif
                                </p>
                            @endif
                            @if (! $s['cancelled'] && isset($sites[$s['meeting_id']]))<div class="rounded-card bg-white p-2"><x-geo-map :lat="$sites[$s['meeting_id']]['lat']" :lng="$sites[$s['meeting_id']]['lng']" :radius="$sites[$s['meeting_id']]['radius']" :label="$s['school']" /></div>@endif
                            <div class="grid grid-cols-2 gap-2 pt-1 md:ml-auto md:w-96">
                                <button type="button" data-act="check-in" class="inline-flex min-h-11 items-center justify-center gap-1 rounded-full bg-white/15 px-3 text-[12px] font-medium opacity-80" disabled><x-icon name="check" class="size-4" /><span class="sr-only">Presensi masuk</span>Masuk {{ \Carbon\Carbon::parse($s['check_in_at'])->timezone('Asia/Jakarta')->format('H:i') }}</button>
                                <button type="button" data-act="check-out" class="ring-pulse inline-flex min-h-11 items-center justify-center gap-1 rounded-full bg-jingga px-3 text-[14px] font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97] disabled:opacity-50" @disabled(! $s['can_check_out'])><x-icon name="logout" class="size-[18px]" />Presensi pulang</button>
                            </div>
                        </section>
                    @else
                        <section class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 md:p-5" data-meeting="{{ $s['meeting_id'] }}" data-school="{{ $s['school'] }}">
                            <div class="flex items-center justify-between gap-3">
                                <span class="shrink-0 rounded-[12px] border border-line bg-surface px-2 py-1 text-[14px] leading-5 font-semibold tabular-nums">{{ $hm($s['starts_at']) }} – {{ $hm($s['ends_at']) }}</span>
                                <span class="shrink-0 rounded-full border border-line bg-surface px-2 py-0.5 text-[11px] leading-[14px] font-medium text-muted">{{ $s['cancelled'] ? 'Sesi dibatalkan' : $s['status_label'] }}</span>
                            </div>
                            <div class="flex flex-col gap-0.5">
                                <h3 class="text-[16px] leading-[22px] font-semibold">{{ $s['school'] }}</h3>
                                <p class="text-[12px] leading-4 text-muted">{{ $s['group'] }} · {{ $s['program'] }}@if (! $s['check_in_at']) · Dibuka {{ $s['check_in_opens_at'] }}@endif</p>
                            </div>
                            @if (in_array('late', $s['flags']) || in_array('late_over_tolerance', $s['flags']) || in_array('offline', $s['flags']))
                                <p class="flex flex-wrap gap-1.5">
                                    @if (in_array('late', $s['flags']) || in_array('late_over_tolerance', $s['flags']))<x-chip tone="warning">Terlambat {{ $s['late_minutes'] }} menit</x-chip>@endif
                                    @if (in_array('offline', $s['flags']))<x-chip tone="info">Dikirim terlambat</x-chip>@endif
                                </p>
                            @endif
                            @if ($s['check_in_at'])<p class="text-[12px] leading-4 text-muted tabular-nums">Masuk {{ \Carbon\Carbon::parse($s['check_in_at'])->timezone('Asia/Jakarta')->format('H:i') }}@if ($s['check_out_at']) · Pulang {{ \Carbon\Carbon::parse($s['check_out_at'])->timezone('Asia/Jakarta')->format('H:i') }}@endif</p>@endif
                            @if (! $s['cancelled'] && isset($sites[$s['meeting_id']]))<x-geo-map :lat="$sites[$s['meeting_id']]['lat']" :lng="$sites[$s['meeting_id']]['lng']" :radius="$sites[$s['meeting_id']]['radius']" :label="$s['school']" />@endif
                            @unless ($s['cancelled'])
                                <div class="grid gap-2 {{ $s['check_in_at'] ? 'grid-cols-2' : 'grid-cols-1 md:grid-cols-2' }}">
                                    <button type="button" data-act="check-in" class="inline-flex min-h-11 items-center justify-center gap-1 rounded-full bg-royal px-4 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97] disabled:opacity-40 {{ $s['can_check_in'] ? 'ring-pulse' : '' }}" @disabled(! $s['can_check_in'])><x-icon name="pin_drop" class="size-[18px]" />Presensi masuk</button>
                                    <button type="button" data-act="check-out" class="inline-flex min-h-11 items-center justify-center gap-1 rounded-full bg-jingga px-4 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97] disabled:opacity-40 {{ $s['can_check_out'] ? 'ring-pulse' : '' }} {{ $s['check_in_at'] ? '' : 'max-md:hidden' }}" @disabled(! $s['can_check_out'])><x-icon name="logout" class="size-[18px]" />Presensi pulang</button>
                                </div>
                            @endunless
                        </section>
                    @endif
                @empty
                    <p class="rounded-card border border-line bg-white px-4 py-8 text-center text-muted">Tidak ada sesi hari ini.</p>
                @endforelse
                <p id="perm-help" class="anim-down hidden rounded-card border border-line bg-warning-bg p-4 text-muted">Izin lokasi ditolak. Buka pengaturan situs di peramban (ikon gembok di bilah alamat), ubah Lokasi menjadi Izinkan, lalu muat ulang halaman.</p>
                <p class="flex items-center gap-1.5 text-[12px] leading-4 text-muted"><x-icon name="lock" class="size-4 shrink-0" />Lokasi hanya dibaca saat Anda menekan tombol presensi.</p>
            </section>
        </div>

        <div class="flex min-w-0 flex-col gap-4 lg:col-span-5">
            <section aria-label="Riwayat presensi" class="overflow-hidden rounded-card border border-line bg-white">
                <div class="flex items-center justify-between border-b border-line px-4 py-3">
                    <h2 class="flex items-center gap-2 text-[16px] leading-[22px] font-semibold"><span class="size-1.5 shrink-0 rounded-[2px] bg-jingga" aria-hidden="true"></span>Riwayat presensi</h2>
                    <span class="text-[11px] font-medium text-muted tabular-nums">{{ count($history) }} terakhir</span>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($history as $h)
                        <li class="flex flex-col gap-1 px-4 py-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 flex-col gap-0.5">
                                    <p class="flex items-center gap-1 text-[14px] leading-5 font-semibold"><span class="text-[11px] font-medium tracking-wide uppercase {{ str_contains(strtolower($h['type_label']), 'masuk') ? 'text-royal' : 'text-muted' }}">{{ $h['type_label'] }}</span><span class="text-muted" aria-hidden="true">·</span><span class="truncate">{{ $h['school'] }}</span></p>
                                    <p class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ \Carbon\Carbon::parse($h['at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}@if ($h['distance_meters'] !== null) · {{ $h['distance_meters'] }} m @endif</p>
                                </div>
                                @if (! $h['accepted'])
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-[2px] bg-[#fee2e2] px-2 py-0.5 text-[11px] font-medium"><x-icon name="close" class="size-3.5 text-[#dc2626]" />Ditolak</span>
                                @elseif ($h['offline'])
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-[2px] bg-[#fef3c7] px-2 py-0.5 text-[11px] font-medium"><x-icon name="schedule" class="size-3.5 text-[#b45309]" />Antrean offline</span>
                                @else
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-[2px] bg-[#e8f7f0] px-2 py-0.5 text-[11px] font-medium text-[#156e44]"><x-icon name="check" class="size-3.5" />Diterima</span>
                                @endif
                            </div>
                            @if (! $h['accepted'])<p class="text-[12px] leading-4 text-[#dc2626]">{{ $h['reject_reason'] }}</p>@endif
                            @if ($h['offline'])<p class="text-[11px] leading-[14px] text-muted">Dikirim terlambat dari antrean HP; menunggu verifikasi Admin.</p>@endif
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-muted">Belum ada presensi.</li>
                    @endforelse
                </ul>
            </section>
            <aside aria-label="Bantuan koreksi presensi" class="flex items-center justify-between gap-3 rounded-card border border-line bg-white px-4 py-3">
                <div class="flex min-w-0 flex-col gap-0.5"><h2 class="text-[14px] leading-5 font-semibold">Kendala GPS atau lupa pulang?</h2><p class="text-[12px] leading-4 text-muted">Ajukan koreksi untuk verifikasi Admin.</p></div>
                <a href="{{ route('tentor.koreksi') }}" class="inline-flex shrink-0 items-center gap-1 text-[12px] font-medium text-royal hover:underline">Ajukan koreksi presensi<x-icon name="arrow_forward" class="size-4" /></a>
            </aside>
        </div>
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

    <script>
    (() => {
        const ic = document.getElementById('gps-icon'), ti = document.getElementById('gps-title'), hi = document.getElementById('gps-hint');
        const set = (state) => {
            const on = state === 'granted', off = state === 'denied';
            ti.textContent = on ? 'GPS Aktif' : off ? 'GPS Nonaktif' : 'Lokasi';
            hi.textContent = on ? '· siap dipakai untuk presensi' : off ? '· Aktifkan izin lokasi' : '· izin diminta saat presensi';
            ic.classList.toggle('text-[#dc2626]', off); ic.classList.toggle('text-[#1f9d63]', on); ic.classList.toggle('text-muted', !on && !off);
        };
        if (navigator.permissions && navigator.permissions.query) {
            navigator.permissions.query({ name: 'geolocation' }).then((p) => { set(p.state); p.onchange = () => set(p.state); }).catch(() => set('prompt'));
        } else { set('prompt'); }
    })();
    </script>
</x-layouts.tentor>
