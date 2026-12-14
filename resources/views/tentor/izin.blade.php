<x-layouts.tentor title="Izin" active="izin" heading="Izin Tidak Mengajar" :eyebrow="now()->translatedFormat('l, j M Y')">
    <span class="sr-only">Izin tidak mengajar</span>
    <div id="izin" data-csrf="{{ csrf_token() }}" data-now="{{ $serverNow }}" data-deadlines='@json($deadlines)' class="flex flex-col gap-4">
        <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        <section class="overflow-hidden rounded-card border border-line bg-white">
            <ul class="divide-y divide-line">
                <li><a href="{{ route('tentor.permintaan-pengganti') }}" class="group flex items-center justify-between gap-3 px-4 py-3 transition-colors duration-150 hover:bg-surface">
                    <span class="flex min-w-0 items-center gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-jingga-50 text-jingga"><x-icon name="swap_horiz" class="size-5" /></span><span class="truncate text-[14px] leading-5 font-semibold">Permintaan Menjadi Pengganti</span></span>
                    <x-icon name="chevron_right" class="size-[18px] shrink-0 text-muted transition-transform duration-200 group-hover:translate-x-0.5" /></a></li>
                <li><a href="{{ route('tentor.izin.riwayat') }}" class="group flex items-center justify-between gap-3 px-4 py-3 transition-colors duration-150 hover:bg-surface">
                    <span class="flex min-w-0 items-center gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="history" class="size-5" /></span><span class="truncate text-[14px] leading-5 font-semibold">Riwayat Izin &amp; Penggantian</span></span>
                    <x-icon name="chevron_right" class="size-[18px] shrink-0 text-muted transition-transform duration-200 group-hover:translate-x-0.5" /></a></li>
            </ul>
        </section>

        <div role="tablist" aria-label="Izin" class="grid grid-cols-2 gap-1 rounded-full border border-line bg-white p-1 lg:hidden">
            <button type="button" role="tab" id="tab-ajukan" aria-selected="true" class="ktab rounded-full px-2 py-1.5 text-[14px] leading-5 font-semibold"><span aria-hidden="true">Ajukan Izin</span><span class="sr-only">Ajukan izin</span></button>
            <button type="button" role="tab" id="tab-pengajuan" aria-selected="false" class="ktab inline-flex items-center justify-center gap-1.5 rounded-full px-2 py-1.5 text-[12px] leading-4 font-medium">Pengajuan Saya @if (count($leaves))<span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-royal-50 px-1 text-[11px] text-royal tabular-nums">{{ count($leaves) }}</span>@endif</button>
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-12 lg:gap-6">
            <section id="panel-ajukan" role="tabpanel" aria-labelledby="tab-ajukan" class="flex flex-col gap-4 rounded-card border border-line bg-white p-4 md:p-6 lg:col-span-7">
                <div class="flex flex-col gap-1 border-b border-line pb-3">
                    <h2 class="flex items-center gap-2 text-[18px] leading-6 font-extrabold tracking-tight"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Ajukan Izin</h2>
                    <p class="text-[12px] leading-4 text-muted text-pretty">Pilih Pertemuan yang belum dimulai. Penugasan Anda tidak berubah sampai Admin menyetujui.</p>
                </div>
                <form id="form" class="flex flex-col gap-4" enctype="multipart/form-data">
                    <fieldset class="flex flex-col gap-2">
                        <legend class="mb-1 text-[14px] leading-5 font-semibold">Pilih Pertemuan</legend>
                        @forelse ($meetings as $m)
                            <label class="choice flex cursor-pointer items-start justify-between gap-3 rounded-[12px] border border-line bg-white p-3 transition-colors duration-150 has-[:checked]:border-royal has-[:checked]:bg-royal-50">
                                <span class="flex min-w-0 flex-1 items-start gap-3">
                                    <input type="checkbox" name="meeting" value="{{ $m->id }}" class="mt-0.5 size-5 shrink-0 accent-royal">
                                    <span class="flex min-w-0 flex-col gap-0.5"><span class="text-[14px] leading-5 font-semibold">{{ $m->school->name }}</span><span class="text-[12px] leading-4 text-muted tabular-nums">{{ $m->date->translatedFormat('D, d M Y') }} · {{ str_replace(':', '.', substr($m->starts_at, 0, 5)) }}–{{ str_replace(':', '.', substr($m->ends_at, 0, 5)) }}</span></span>
                                </span>
                            </label>
                        @empty
                            <p class="text-muted">Tidak ada Pertemuan yang dapat diajukan izin.</p>
                        @endforelse
                    </fieldset>
                    <p id="urgent-note" class="anim-down hidden items-start gap-2 rounded-[12px] border border-jingga bg-warning-bg px-3 py-2 text-[12px] leading-4 text-pretty"><x-icon name="warning" class="mt-0.5 size-[18px] shrink-0 text-[#b45309]" /><span>Batas izin terencana sudah lewat. Pengajuan ini akan diteruskan sebagai <strong>izin mendesak (Mendadak)</strong>.</span></p>
                    <div class="flex flex-col gap-1"><span class="text-[14px] leading-5 font-semibold">Jenis Alasan</span>
                        <div class="grid grid-cols-2 gap-1 rounded-[12px] border border-line bg-surface p-1" role="group" aria-label="Jenis alasan">
                            <button type="button" data-type="sick" class="rtype rounded-[8px] px-2 py-1.5 text-[14px] leading-5 font-semibold" aria-pressed="false">Sakit</button>
                            <button type="button" data-type="other" class="rtype rounded-[8px] px-2 py-1.5 text-[14px] leading-5 font-semibold" aria-pressed="true">Lainnya</button>
                        </div>
                        <label for="type" class="sr-only">Alasan</label>
                        <select id="type" class="sr-only" tabindex="-1"><option value="other">Lainnya</option><option value="sick">Sakit</option></select></div>
                    <div class="flex flex-col gap-1"><label for="reason" class="text-[14px] leading-5 font-semibold">Keterangan</label>
                        <textarea id="reason" rows="3" maxlength="2000" placeholder="Jelaskan alasan tidak dapat mengajar..." class="field block text-base"></textarea></div>
                    <div class="flex flex-col gap-1"><span id="att-label" class="text-[14px] leading-5 font-semibold">Bukti (opsional)</span>
                        <label for="attachment" class="dropzone flex cursor-pointer flex-col items-center justify-center gap-1 rounded-[12px] border border-dashed border-line bg-surface px-3 py-5 text-center transition-colors duration-150 hover:border-royal/40">
                            <x-icon name="upload_file" class="size-6 text-royal" />
                            <span class="text-[14px] leading-5 font-semibold">Unggah berkas pendukung</span>
                            <span id="att-name" class="text-[11px] leading-[14px] font-medium text-muted">Format: .jpg, .png, .pdf (maks. 5 MB)</span>
                            <input id="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf" class="sr-only">
                        </label>
                        <p id="att-hint" class="hidden text-caption text-muted">Surat keterangan dokter wajib untuk izin sakit mendesak. Hanya Admin dan Owner yang dapat melihatnya.</p></div>
                    <button class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-jingga px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Kirim Pengajuan</button>
                    <div id="send-wait" class="wait-bar hidden" aria-hidden="true"></div>
                </form>
            </section>

            <section id="panel-pengajuan" role="tabpanel" aria-labelledby="tab-pengajuan" class="flex flex-col gap-3 max-lg:hidden lg:col-span-5">
                <div class="hidden items-center justify-between lg:flex"><h2 class="flex items-center gap-2 text-[18px] leading-6 font-extrabold tracking-tight"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Pengajuan Saya</h2><span class="text-[11px] font-medium text-muted tabular-nums">{{ count($leaves) }} pengajuan</span></div>
                <ul class="stagger flex flex-col gap-3">
                    @forelse ($leaves as $l)
                        @php
                            $sl = strtolower($l['status_label']);
                            $tone = str_contains($sl, 'setuju') ? 'bg-[#e8f7f0] text-[#156e44]' : (str_contains($sl, 'tolak') ? 'bg-[#fee2e2]' : 'bg-royal-50 text-royal');
                            $urgentKind = str_contains(strtolower($l['kind_label']), 'mendesak') || str_contains(strtolower($l['kind_label']), 'mendadak');
                        @endphp
                        <li class="flex flex-col gap-3 rounded-card border border-line bg-white p-4" data-id="{{ $l['id'] }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium {{ $urgentKind ? 'bg-jingga text-white' : 'bg-royal text-white' }}">{{ $l['kind_label'] }}</span>
                                <strong class="rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium {{ $tone }}">{{ $l['status_label'] }}</strong>
                            </div>
                            <p class="text-[14px] leading-5 text-pretty">{{ $l['reason'] }}</p>
                            <div class="flex flex-col gap-1 rounded-[12px] border border-line bg-surface px-3 py-2">
                                @foreach ($l['cases'] as $c)<div class="flex flex-col gap-0.5"><span class="text-[14px] leading-5 font-semibold tabular-nums">{{ \Carbon\Carbon::parse($c['date'])->format('d/m/Y') }} {{ str_replace(':', '.', $c['time']) }} · {{ $c['school'] }}</span><span class="text-[11px] leading-[14px] font-medium text-muted">{{ $c['status_label'] }}</span></div>@endforeach
                            </div>
                            @if ($l['decision_note'])<p class="rounded-[12px] border border-line bg-surface px-3 py-2 text-[12px] leading-4 whitespace-pre-line text-muted">Catatan Admin: {{ $l['decision_note'] }}</p>@endif
                            @if ($l['status'] === 'pending')<a href="{{ route('tentor.izin.calon', $l['id']) }}" class="inline-flex min-h-11 w-full items-center justify-center gap-1 rounded-full bg-royal px-4 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]"><x-icon name="person_search" class="size-[18px]" />Pilih calon pengganti</a>@endif
                            @if ($l['can_withdraw'])<button type="button" class="withdraw inline-flex min-h-11 w-full items-center justify-center rounded-full border border-line bg-white px-4 text-[12px] leading-4 font-medium text-muted transition-all duration-150 hover:bg-surface active:scale-[0.97]">Tarik Pengajuan</button>@endif
                        </li>
                    @empty
                        <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada pengajuan izin.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>

    <style>
        .ktab { color: var(--color-muted); transition: background-color 120ms ease-out, color 120ms ease-out; }
        .ktab[aria-selected="true"] { background: var(--color-royal); color: #fff; font-size: 14px; line-height: 20px; font-weight: 600; }
        .rtype { color: var(--color-muted); transition: background-color 120ms ease-out, color 120ms ease-out; }
        .rtype[aria-pressed="true"] { background: var(--color-royal); color: #fff; }
        #urgent-note:not(.hidden) { display: flex; }
    </style>

    <script>
    (() => {
        const root = document.getElementById('izin'), csrf = root.dataset.csrf, $ = (i) => document.getElementById(i);
        const deadlines = JSON.parse(root.dataset.deadlines || '{}'), skew = new Date(root.dataset.now).getTime() - Date.now();
        const hdr = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const show = (el, msg) => { el.textContent = msg; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        const err = (j) => Object.values(j.errors || {}).flat()[0] || j.message || 'Permintaan belum dapat diproses.';
        const boxes = [...document.querySelectorAll('input[name=meeting]')];
        // Hanya petunjuk tampilan; jenis izin ditetapkan server dengan jam server.
        function refresh() {
            const now = Date.now() + skew;
            const urgent = boxes.some(b => b.checked && deadlines[b.value] && now > new Date(deadlines[b.value]).getTime());
            $('urgent-note').classList.toggle('hidden', !urgent);
            const sick = $('type').value === 'sick';
            $('att-hint').classList.toggle('hidden', !(urgent && sick));
            $('att-label').textContent = urgent && sick ? 'Surat keterangan dokter (wajib)' : 'Bukti (opsional)';
        }
        boxes.forEach(b => b.addEventListener('change', refresh)); $('type').addEventListener('change', refresh);
        const tA = $('tab-ajukan'), tP = $('tab-pengajuan'), pA = $('panel-ajukan'), pP = $('panel-pengajuan');
        const pick = (a) => { tA.setAttribute('aria-selected', a); tP.setAttribute('aria-selected', !a); pA.classList.toggle('max-lg:hidden', !a); pP.classList.toggle('max-lg:hidden', a); };
        tA.addEventListener('click', () => pick(true)); tP.addEventListener('click', () => pick(false));
        const rtypes = [...document.querySelectorAll('.rtype')];
        rtypes.forEach(b => b.addEventListener('click', () => { $('type').value = b.dataset.type; rtypes.forEach(x => x.setAttribute('aria-pressed', x === b)); refresh(); }));
        $('attachment').addEventListener('change', (e) => { $('att-name').textContent = e.target.files[0] ? e.target.files[0].name : 'Format: .jpg, .png, .pdf (maks. 5 MB)'; });

        async function call(url, opts, okMsg, btn, busyText) {
            $('errors').classList.add('hidden');
            const restore = window.edukomBusy(btn, busyText || 'Mengirim…');
            try {
                const r = await fetch(url, { credentials: 'same-origin', headers: hdr, ...opts }); const j = await r.json().catch(() => ({}));
                if (!r.ok) { restore(); show($('errors'), err(j)); return; }
                show($('notice'), okMsg); setTimeout(() => location.reload(), 900);
            } catch (e) { restore(); show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); }
        }
        $('form').addEventListener('submit', (e) => {
            e.preventDefault(); const fd = new FormData();
            boxes.filter(b => b.checked).forEach(b => fd.append('meeting_ids[]', b.value));
            fd.append('reason', $('reason').value); fd.append('reason_type', $('type').value);
            if ($('attachment').files[0]) fd.append('attachment', $('attachment').files[0]);
            const w = $('send-wait'); w.classList.remove('hidden');
            call('/api/v1/tentor/leave-requests', { method: 'POST', body: fd }, 'Pengajuan terkirim.', e.submitter || $('form').querySelector('button'), 'Mengirim…').finally(() => w.classList.add('hidden'));
        });
        document.querySelectorAll('.withdraw').forEach(b => b.addEventListener('click', () => { if (confirm('Tarik pengajuan ini? Calon pengganti yang sudah diminta akan diberi tahu.')) call('/api/v1/tentor/leave-requests/' + b.closest('li').dataset.id + '/withdraw', { method: 'POST' }, 'Pengajuan ditarik.', b, 'Memproses…'); }));
    })();
    </script>
</x-layouts.tentor>
