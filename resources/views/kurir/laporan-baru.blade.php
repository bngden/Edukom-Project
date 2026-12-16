<x-layouts.lapangan title="Laporan Kendala Baru" active="beranda" heading="Laporan kendala baru">
    <div class="flex flex-col gap-4">
        <a href="{{ route('kurir.laporan') }}" class="inline-flex items-center gap-1 self-start text-[13px] font-medium text-royal hover:underline"><x-icon name="chevron_left" class="size-4" />Laporan saya</a>

        @if (! $device)
            <form method="GET" action="{{ route('kurir.laporan.baru') }}" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4">
                <h2 class="text-[14px] leading-5 font-extrabold">1. Pilih perangkat</h2>
                @if ($raw !== '')<p role="alert" class="rounded-control bg-danger-bg px-3.5 py-3 text-body font-medium text-danger">Perangkat dengan kode "{{ $raw }}" tidak ditemukan.</p>@endif
                <label class="flex flex-col gap-1.5"><span class="font-medium">Kode aset</span>
                    <input type="text" name="kode" value="{{ $raw }}" maxlength="300" autocomplete="off" autocapitalize="characters" class="field min-h-12 text-base"></label>
                <button class="btn btn-primary min-h-12 justify-center">Lanjut</button>
                <a href="{{ route('kurir.pindai') }}" class="btn btn-secondary min-h-12 justify-center"><x-icon name="qr_code_scanner" class="size-5" />Pindai QR dengan kamera</a>
            </form>
        @else
            <article class="rounded-card border border-line bg-white p-4">
                <p class="text-[11px] leading-[14px] font-medium tracking-widest text-muted uppercase">Perangkat</p>
                <p class="mt-1 text-[18px] font-extrabold tabular-nums">{{ $device->asset_code }}</p>
                <p class="text-[14px] text-muted">{{ $device->type?->name }} · {{ trim($device->brand.' '.$device->model_name) }}</p>
                <p class="mt-1 text-[14px]">{{ $device->status->label() }}{{ $device->school ? ' · '.$device->school->name : '' }}</p>
            </article>

            @if (! $reportable)
                <p role="alert" class="rounded-control bg-warning-bg px-3.5 py-3 text-body font-medium text-warning">Perangkat berstatus {{ $device->status->label() }} sehingga tidak dapat dilaporkan lagi.</p>
            @else
                <form data-issue-form class="flex flex-col gap-3 rounded-card border border-line bg-white p-4" novalidate data-device="{{ $device->id }}" data-label="{{ $device->asset_code }}" data-unit="{{ $unitId }}" data-list-url="{{ route('kurir.laporan') }}" data-send-url="{{ route('kurir.laporan.kirim') }}">
                    <h2 class="text-[14px] leading-5 font-extrabold">2. Isi laporan</h2>
                    <p class="text-caption text-muted">Perangkat, pelapor, sekolah, dan waktu terisi otomatis.</p>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Kategori kendala</span>
                        <select data-category class="field min-h-12 text-base">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $c)<option value="{{ $c->id }}" data-damage="{{ $c->is_damage ? 1 : 0 }}">{{ $c->name }}</option>@endforeach
                        </select>
                        <span data-err-category class="hidden text-caption text-danger"></span></label>
                    <p data-damage-note hidden class="rounded-control bg-warning-bg px-3.5 py-3 text-[14px] text-warning">Kategori ini menandai perangkat sebagai Rusak sampai Admin memverifikasi.</p>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Uraian</span>
                        <textarea data-description rows="4" maxlength="2000" class="field text-base"></textarea>
                        <span data-err-description class="hidden text-caption text-danger"></span></label>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Foto perangkat (kamera)</span>
                        <input data-photo type="file" accept="image/*" capture="environment" class="field min-h-12 text-base">
                        <span data-err-photo class="hidden text-caption text-danger"></span></label>
                    <p data-error role="alert" class="hidden rounded-control bg-danger-bg px-3.5 py-3 text-body font-medium text-danger"></p>
                    <p data-info role="status" class="hidden rounded-control bg-warning-bg px-3.5 py-3 text-body font-medium text-warning"></p>
                    <button type="submit" data-send class="btn btn-primary min-h-12 w-full justify-center">Kirim laporan</button>
                </form>
            @endif
        @endif
    </div>
    @include('kurir.partials.antrean-laporan', ['csrf' => csrf_token(), 'sendUrl' => route('kurir.laporan.kirim')])
    <script>
        (function () {
            var f = document.querySelector('[data-issue-form]'); if (!f) return;
            var $ = function (s) { return f.querySelector(s); };
            var token = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now().toString(16) + Math.random().toString(16).slice(2)), created = new Date().toISOString();
            var err = $('[data-error]'), info = $('[data-info]');
            $('[data-category]').addEventListener('change', function (e) { $('[data-damage-note]').hidden = !(e.target.selectedOptions[0] && e.target.selectedOptions[0].dataset.damage === '1'); });
            function show(el, t) { el.textContent = t; el.classList.remove('hidden'); }
            function field(n, t) { var e = $('[data-err-' + n + ']'); if (t) show(e, t); else e.classList.add('hidden'); }
            // Kompres foto agar muat dalam antrean dan hemat kuota.
            function compress(file) {
                return new Promise(function (ok) {
                    var img = new Image(), url = URL.createObjectURL(file);
                    img.onload = function () {
                        var max = 1600, s = Math.min(1, max / Math.max(img.width, img.height)), c = document.createElement('canvas');
                        c.width = Math.round(img.width * s); c.height = Math.round(img.height * s); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                        c.toBlob(function (b) { URL.revokeObjectURL(url); ok(b || file); }, 'image/jpeg', 0.8);
                    };
                    img.onerror = function () { URL.revokeObjectURL(url); ok(file); };
                    img.src = url;
                });
            }
            f.addEventListener('submit', async function (ev) {
                ev.preventDefault(); err.classList.add('hidden'); info.classList.add('hidden'); ['category', 'description', 'photo'].forEach(function (n) { field(n, ''); });
                var cat = $('[data-category]').value, desc = $('[data-description]').value.trim(), file = $('[data-photo]').files[0], bad = false;
                if (!cat) { field('category', 'Pilih kategori kendala.'); bad = true; }
                if (!desc) { field('description', 'Uraian wajib diisi.'); bad = true; }
                if (!file) { field('photo', 'Foto perangkat wajib diambil.'); bad = true; }
                if (bad) return;
                var btn = $('[data-send]'); btn.disabled = true; btn.textContent = 'Mengirim…';
                var item = { device_id: f.dataset.device, category_id: cat, description: desc, client_token: token, client_created_at: created, assignment_unit_id: f.dataset.unit || '', label: f.dataset.label, photo: await compress(file) };
                try {
                    var r = await window.__issueQueue.send(item);
                    if (r.ok) { window.location = f.dataset.listUrl; return; }
                    if (r.status === 419 || r.status === 401) { show(err, 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.'); }
                    else {
                        var es = r.json.errors || {}; var any = false;
                        ['category_id:category', 'description:description', 'photo:photo'].forEach(function (p) { var a = p.split(':'); if (es[a[0]]) { field(a[1], es[a[0]][0]); any = true; } });
                        if (!any) show(err, r.json.message || 'Laporan gagal dikirim.');
                    }
                } catch (e) {
                    await window.__issueQueue.add(item);
                    show(info, 'Tidak ada sambungan. Laporan disimpan di ponsel (Menunggu dikirim) dan dikirim otomatis saat sinyal kembali.');
                    setTimeout(function () { window.location = f.dataset.listUrl; }, 2500); return;
                }
                btn.disabled = false; btn.textContent = 'Kirim laporan';
            });
        })();
    </script>
</x-layouts.lapangan>
