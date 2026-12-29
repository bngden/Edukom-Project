@php
    $tz = 'Asia/Jakarta';
    $scanned = $units->where('status', \App\Enums\DistributionUnitStatus::Scanned)->count();
    $pending = $units->where('status', \App\Enums\DistributionUnitStatus::Pending);
@endphp
<x-layouts.lapangan title="Serah Terima" active="tugas" heading="Serah terima">
    <div class="flex flex-col gap-4" data-handover data-scan-url="{{ route('kurir.serah-terima.pindai', $a) }}" data-send-url="{{ route('kurir.serah-terima.kirim', $a) }}" data-done-url="{{ route('kurir.tugas.show', $a) }}" data-key="hov-{{ $a->id }}" data-csrf="{{ csrf_token() }}">
        <a href="{{ route('kurir.tugas.show', $a) }}" class="inline-flex items-center gap-1 self-start text-[13px] font-medium text-royal hover:underline"><x-icon name="chevron_left" class="size-4" />Rincian tugas</a>

        <article class="pixel-grid relative overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
            <p class="text-[11px] leading-[14px] font-medium tracking-widest uppercase opacity-80 tabular-nums">{{ $a->number }} · {{ $a->kind->label() }}</p>
            <h2 class="mt-1 text-[20px] leading-7 font-extrabold tracking-tight">{{ $a->school->name }}</h2>
            <p class="mt-2 text-[14px]"><span data-progress class="font-extrabold tabular-nums" data-base="{{ $scanned }}" data-total="{{ $units->count() }}">{{ $scanned }} dari {{ $units->count() }}</span> unit diserahkan</p>
        </article>

        <x-geo-map :lat="$a->school->latitude" :lng="$a->school->longitude" :radius="$a->school->geofence_radius_m" :label="$a->school->name" />

        <section aria-labelledby="unit" class="flex flex-col gap-3">
            <h2 id="unit" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Daftar unit</h2>
            <ul class="divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
                @foreach ($units as $u)
                    <li class="flex items-center justify-between gap-2 px-4 py-2.5" data-unit data-code="{{ $u->device->asset_code }}" data-status="{{ $u->status->value }}">
                        <span class="min-w-0"><span class="block font-semibold tabular-nums">{{ $u->device->asset_code }}</span><span class="block truncate text-caption text-muted">{{ $u->device->type?->name }} · {{ trim($u->device->brand.' '.$u->device->model_name) }}</span></span>
                        <span data-chip>
                            <x-chip :tone="$u->status === \App\Enums\DistributionUnitStatus::Scanned ? 'success' : ($u->status === \App\Enums\DistributionUnitStatus::Pending ? 'neutral' : 'danger')">{{ $u->status === \App\Enums\DistributionUnitStatus::Pending ? 'Belum' : ($u->status === \App\Enums\DistributionUnitStatus::Scanned ? 'Sudah' : $u->status->label()) }}</x-chip>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($pending->isNotEmpty())
            <section aria-labelledby="pindai" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4">
                <h2 id="pindai" class="text-[14px] leading-5 font-extrabold">1. Pindai unit satu per satu</h2>
                <div data-camera-box hidden class="overflow-hidden rounded-card bg-black"><video data-video playsinline muted class="aspect-square w-full object-cover"></video></div>
                <button type="button" data-camera-start hidden class="btn btn-secondary min-h-12 w-full justify-center"><x-icon name="qr_code_scanner" class="size-5" />Buka kamera pemindai</button>
                <p data-camera-note class="text-caption text-muted"></p>
                <div class="flex gap-2">
                    <input data-code type="text" maxlength="300" autocomplete="off" autocapitalize="characters" placeholder="Kode aset bila label rusak" class="field min-h-12 min-w-0 flex-1 text-base" aria-label="Kode aset">
                    <button type="button" data-add class="btn btn-primary min-h-12 shrink-0">Periksa</button>
                </div>
                <p data-msg role="status" aria-live="polite" class="hidden rounded-control px-3.5 py-3 text-body font-medium"></p>
            </section>

            <form data-form class="flex flex-col gap-3 rounded-card border border-line bg-white p-4" novalidate>
                <h2 class="text-[14px] leading-5 font-extrabold">2. Foto hasil pemasangan dan penerima</h2>
                <p class="text-caption text-muted">Unit terpindai: <strong data-staged-count class="tabular-nums">0</strong>. Foto harus diambil langsung dengan kamera di dalam area sekolah. Lokasi hanya dibaca saat Anda menekan Kirim.</p>
                <ul data-staged class="flex flex-col gap-1"></ul>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Foto (kamera)</span>
                    <input data-photo type="file" accept="image/*" capture="environment" class="field min-h-12 text-base"></label>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Nama penerima di sekolah</span>
                    <input data-recipient type="text" maxlength="120" autocomplete="off" class="field min-h-12 text-base"></label>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Jabatan penerima <span class="text-muted">(opsional)</span></span>
                    <input data-recipient-role type="text" maxlength="120" autocomplete="off" class="field min-h-12 text-base"></label>
                <p data-error role="alert" class="hidden rounded-control bg-danger-bg px-3.5 py-3 text-body font-medium text-danger"></p>
                <div data-help hidden class="rounded-control bg-warning-bg px-3.5 py-3 text-[14px] leading-5 text-warning">
                    <strong>Izinkan lokasi dan kamera.</strong>
                    <ul class="mt-1 list-disc pl-5">
                        <li>Chrome Android: ketuk ikon gembok di bilah alamat → Izin → izinkan Lokasi dan Kamera, lalu muat ulang.</li>
                        <li>Safari iPhone: Pengaturan → Safari → Lokasi dan Kamera → Izinkan; atau ketuk "aA" di bilah alamat → Pengaturan Situs web.</li>
                    </ul>
                </div>
                <button type="submit" data-send class="btn btn-primary min-h-12 w-full justify-center">Kirim serah terima</button>
            </form>
        @else
            <p class="rounded-card border border-line bg-white px-4 py-4 text-muted">Tidak ada unit yang menunggu diserahkan.</p>
        @endif
    </div>
    <script>
        (function () {
            var root = document.querySelector('[data-handover]');
            if (!root || !root.querySelector('[data-form]')) return;
            var $ = function (s) { return root.querySelector(s); };
            var csrf = root.dataset.csrf;
            var key = root.dataset.key, staged = [];
            try { staged = JSON.parse(sessionStorage.getItem(key) || '[]'); } catch (e) { staged = []; }
            var token = sessionStorage.getItem(key + '-t') || (window.crypto && crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2));
            sessionStorage.setItem(key + '-t', token);
            var msg = $('[data-msg]'), err = $('[data-error]'), help = $('[data-help]');

            function say(el, text, ok) {
                el.textContent = text; el.classList.remove('hidden');
                if (el === msg) { el.className = 'rounded-control px-3.5 py-3 text-body font-medium ' + (ok ? 'bg-success-bg text-success' : 'bg-danger-bg text-danger'); }
            }
            function render() {
                sessionStorage.setItem(key, JSON.stringify(staged));
                $('[data-staged-count]').textContent = staged.length;
                var ul = $('[data-staged]'); ul.innerHTML = '';
                staged.forEach(function (s, i) {
                    var li = document.createElement('li');
                    li.className = 'flex items-center justify-between gap-2 rounded-control bg-quiet px-3 py-2';
                    var t = document.createElement('span'); t.className = 'font-semibold tabular-nums'; t.textContent = s.label + (s.method === 'manual' ? ' (manual)' : '');
                    var b = document.createElement('button'); b.type = 'button'; b.className = 'min-h-11 px-2 text-royal font-medium'; b.textContent = 'Batalkan';
                    b.addEventListener('click', function () { staged.splice(i, 1); render(); });
                    li.appendChild(t); li.appendChild(b); ul.appendChild(li);
                });
                root.querySelectorAll('[data-unit]').forEach(function (li) {
                    var on = staged.some(function (s) { return s.label === li.dataset.code; });
                    var chip = li.querySelector('[data-chip]');
                    if (li.dataset.status === 'pending') { chip.dataset.staged = on ? '1' : '0'; var span = chip.querySelector('span'); if (span) span.textContent = on ? 'Terpindai' : 'Belum'; }
                });
                var p = $('[data-progress]'); p.textContent = (parseInt(p.dataset.base, 10) + 0) + ' dari ' + p.dataset.total;
            }
            async function check(code, method) {
                var btn = $('[data-add]');
                if (btn) { btn.disabled = true; btn.textContent = 'Memeriksa…'; }
                say(msg, 'Memeriksa kode ' + code + '…', true);
                var okResult = false;
                try {
                    var res = await fetch(root.dataset.scanUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ code: code, method: method }), credentials: 'same-origin' });
                    var j = await res.json().catch(function () { return {}; });
                    if (res.status === 419 || res.status === 401) { say(msg, 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.', false); }
                    else if (!res.ok) {
                        var reason = j.message || (j.errors && j.errors.code && j.errors.code[0]) || 'Pemeriksaan gagal.';
                        say(msg, 'Kode ' + code + ' tidak dapat diserahkan: ' + reason, false);
                    }
                    else if (!j.data || !j.data.code) { say(msg, 'Jawaban server tidak dikenali. Muat ulang halaman lalu coba lagi.', false); }
                    else if (staged.some(function (s) { return s.label === j.data.code; })) { say(msg, 'Unit ' + j.data.code + ' sudah terpindai.', false); }
                    else {
                        staged.push({ code: code, label: j.data.code, method: method });
                        say(msg, 'Berhasil: unit ' + j.data.code + ' cocok dengan daftar tugas.', true); render();
                        okResult = true;
                    }
                } catch (e) {
                    say(msg, 'Tidak ada sambungan. Periksa sinyal lalu coba lagi.', false);
                }
                if (btn) { btn.disabled = false; btn.textContent = 'Periksa'; }
                if (msg.scrollIntoView) { msg.scrollIntoView({ block: 'nearest' }); }
                return okResult;
            }
            $('[data-add]').addEventListener('click', function () {
                var input = $('[data-code]'), v = input.value.trim();
                if (!v) { say(msg, 'Isi kode aset terlebih dahulu.', false); input.focus(); return; }
                check(v, 'manual').then(function (ok) { if (ok) { input.value = ''; } });
            });
            $('[data-code]').addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); $('[data-add]').click(); } });

            // Kamera pemindai (hanya bila peramban mendukung; selain itu cukup ketik kode).
            var note = $('[data-camera-note]'), start = $('[data-camera-start]'), box = $('[data-camera-box]'), video = $('[data-video]');
            var supported = 'BarcodeDetector' in window && navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.isSecureContext;
            if (!supported) { note.textContent = 'Kamera pemindai tidak tersedia di sambungan ini. Ketik kode aset yang tertera pada label.'; }
            else {
                start.hidden = false;
                start.addEventListener('click', async function () {
                    var stream;
                    try { stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }); }
                    catch (e) { help.hidden = false; note.textContent = 'Izin kamera ditolak.'; return; }
                    video.srcObject = stream; box.hidden = false; start.hidden = true; await video.play();
                    var det = new BarcodeDetector({ formats: ['qr_code'] }), busy = false, last = '';
                    (async function loop() {
                        if (!video.srcObject) return;
                        try {
                            var found = await det.detect(video);
                            if (found.length && !busy && found[0].rawValue !== last) { busy = true; last = found[0].rawValue; await check(last, 'qr'); setTimeout(function () { busy = false; last = ''; }, 2500); }
                        } catch (e) { /* lanjut */ }
                        setTimeout(loop, 300);
                    })();
                });
            }

            $('[data-form]').addEventListener('submit', function (ev) {
                ev.preventDefault(); err.classList.add('hidden'); help.hidden = true;
                var photo = $('[data-photo]').files[0], name = $('[data-recipient]').value.trim();
                if (!staged.length) return say(err, 'Pindai minimal satu unit sebelum mengirim.');
                if (!photo) return say(err, 'Foto hasil pemasangan wajib diambil dengan kamera.');
                if (!name) return say(err, 'Nama penerima di sekolah wajib diisi.');
                if (!navigator.geolocation) { help.hidden = false; return say(err, 'Peramban ini tidak dapat membaca lokasi.'); }
                var btn = $('[data-send]'); btn.disabled = true; btn.textContent = 'Membaca lokasi…';
                navigator.geolocation.getCurrentPosition(async function (pos) {
                    btn.textContent = 'Mengirim…';
                    var fd = new FormData();
                    fd.append('photo', photo); fd.append('latitude', pos.coords.latitude); fd.append('longitude', pos.coords.longitude); fd.append('accuracy', pos.coords.accuracy);
                    fd.append('recipient_name', name); fd.append('recipient_role', $('[data-recipient-role]').value.trim()); fd.append('client_token', token);
                    staged.forEach(function (s, i) { fd.append('scans[' + i + '][code]', s.code); fd.append('scans[' + i + '][method]', s.method); });
                    try {
                        var res = await fetch(root.dataset.sendUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd, credentials: 'same-origin' });
                        var j = await res.json().catch(function () { return {}; });
                        if (!res.ok) { say(err, j.message || 'Pengiriman gagal. Coba lagi.'); btn.disabled = false; btn.textContent = 'Kirim serah terima'; return; }
                        sessionStorage.removeItem(key); sessionStorage.removeItem(key + '-t');
                        window.location = root.dataset.doneUrl;
                    } catch (e) { say(err, 'Tidak ada sambungan. Periksa sinyal lalu kirim lagi; kiriman yang sama tidak akan tercatat dua kali.'); btn.disabled = false; btn.textContent = 'Kirim serah terima'; }
                }, function () {
                    help.hidden = false; say(err, 'Lokasi tidak dapat dibaca. Izinkan akses lokasi lalu coba lagi.'); btn.disabled = false; btn.textContent = 'Kirim serah terima';
                }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
            });
            render();
        })();
    </script>
</x-layouts.lapangan>
