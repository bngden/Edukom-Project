<x-layouts.tentor title="Koreksi presensi" active="presensi" heading="Koreksi Presensi" :eyebrow="now()->translatedFormat('l, j M Y')">
    <a href="{{ route('tentor.presensi') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Presensi</a>
    <div id="koreksi" data-csrf="{{ csrf_token() }}" class="flex flex-col gap-4">
        <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        @if ($clarifications->isNotEmpty())
            <section class="flex flex-col gap-3">
                @foreach ($clarifications as $c)
                    <form class="clarify flex flex-col gap-3 rounded-card border border-jingga bg-jingga-50 p-3 md:p-4" data-id="{{ $c['attendance_id'] }}">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h2 class="flex items-center gap-1.5 text-[14px] leading-5 font-semibold"><span class="size-2 shrink-0 rounded-[2px] bg-jingga" aria-hidden="true"></span>Sesi perlu klarifikasi</h2>
                            <span class="rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] leading-[14px] font-medium text-white tabular-nums">Isi sebelum {{ \Carbon\Carbon::parse($c['cutoff_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="flex flex-col gap-0.5 rounded-[12px] border border-line bg-white px-3 py-2">
                            <span class="text-[14px] leading-5 font-semibold">{{ $c['school'] }}</span>
                            <span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ \Carbon\Carbon::parse($c['date'])->translatedFormat('l, d F Y') }}</span>
                        </div>
                        @if ($c['locked'])<p class="text-danger">Periode sudah ditutup.</p>
                        @else
                            <div class="flex flex-col gap-2 md:flex-row md:items-end">
                                <label class="flex flex-1 flex-col gap-1.5"><span class="text-[12px] leading-4 font-medium">Alasan</span><textarea name="reason" rows="2" maxlength="2000" required placeholder="Jelaskan kondisi di lapangan (mis. aula luar gedung atau kendala sinyal GPS)..." class="field block text-base"></textarea></label>
                                <button class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1 rounded-full bg-jingga px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]"><x-icon name="arrow_forward" class="size-[18px]" />Kirim alasan</button>
                            </div>
                        @endif
                    </form>
                @endforeach
            </section>
        @endif

        <div role="tablist" aria-label="Koreksi presensi" class="grid grid-cols-2 gap-1 rounded-full border border-line bg-white p-1 lg:hidden">
            <button type="button" role="tab" id="tab-ajukan" aria-selected="true" class="ktab rounded-full px-2 py-1.5 text-[14px] leading-5 font-semibold">Ajukan koreksi</button>
            <button type="button" role="tab" id="tab-pengajuan" aria-selected="false" class="ktab inline-flex items-center justify-center gap-1.5 rounded-full px-2 py-1.5 text-[12px] leading-4 font-medium">Pengajuan saya @if (count($corrections))<span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-jingga px-1 text-[11px] text-white tabular-nums">{{ count($corrections) }}</span>@endif</button>
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-12 lg:gap-6">
            <section id="panel-ajukan" role="tabpanel" aria-labelledby="tab-ajukan" class="flex flex-col gap-4 rounded-card border border-line bg-white p-4 md:p-6 lg:col-span-7">
                <div class="hidden items-center justify-between border-b border-line pb-3 lg:flex">
                    <h2 class="flex items-center gap-2 text-[18px] leading-6 font-extrabold tracking-tight"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Ajukan koreksi</h2>
                    <span class="text-[11px] font-medium text-muted">Batas {{ $deadline_days }} hari setelah sesi</span>
                </div>
                <p class="flex items-start gap-2 rounded-[12px] border border-line bg-surface px-3 py-2 text-[12px] leading-4 text-pretty"><x-icon name="error" class="mt-0.5 size-[18px] shrink-0 text-royal" />Dapat diajukan sampai {{ $deadline_days }} hari setelah sesi dan selama periode penggajian belum ditutup. Pilih satu atau beberapa sesi pada hari yang sama.</p>
                <form id="form" class="flex flex-col gap-4" enctype="multipart/form-data">
                    <fieldset class="flex flex-col gap-2">
                        <legend class="mb-1 flex w-full items-center justify-between"><span class="text-[16px] leading-[22px] font-semibold">Pilih sesi</span><span id="picked" class="text-[11px] font-medium text-royal tabular-nums"></span></legend>
                        @forelse ($meetings as $m)
                            <label class="choice flex cursor-pointer items-start gap-3 rounded-[12px] border border-line bg-white p-3 transition-colors duration-150 has-[:checked]:border-royal has-[:checked]:bg-royal-50 has-[:disabled]:cursor-not-allowed has-[:disabled]:bg-surface has-[:disabled]:opacity-60">
                                <input type="checkbox" name="meeting" value="{{ $m->id }}" data-date="{{ $m->date->toDateString() }}" class="mt-0.5 size-5 accent-royal">
                                <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                    <span class="flex items-center justify-between gap-2"><span class="truncate text-[14px] leading-5 font-semibold">{{ $m->school->name }}</span><span class="shrink-0 text-[11px] leading-[14px] font-medium text-royal tabular-nums">{{ $m->date->translatedFormat('d M') }}</span></span>
                                    <span class="text-[12px] leading-4 text-muted tabular-nums">{{ $m->date->translatedFormat('D, d M Y') }} · {{ str_replace(':', '.', substr($m->starts_at, 0, 5)) }} – {{ str_replace(':', '.', substr($m->ends_at, 0, 5)) }}</span>
                                </span>
                            </label>
                        @empty
                            <p class="text-muted">Belum ada sesi yang dapat dikoreksi.</p>
                        @endforelse
                    </fieldset>
                    <div class="flex flex-col gap-1"><label for="kind" class="text-[14px] leading-5 font-semibold">Jenis koreksi</label>
                        <select id="kind" class="field block min-h-11 text-base">@foreach ($kinds as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="flex flex-col gap-1"><label for="reason" class="text-[14px] leading-5 font-semibold">Alasan</label>
                        <textarea id="reason" rows="3" maxlength="2000" placeholder="Tuliskan kronologi singkat pengajuan koreksi..." class="field block text-base"></textarea></div>
                    <div class="flex flex-col gap-1"><span class="text-[14px] leading-5 font-semibold">Bukti pendukung (opsional)</span>
                        <label for="evidence" class="dropzone flex cursor-pointer flex-col items-center justify-center gap-1 rounded-[12px] border border-dashed border-line bg-surface px-3 py-5 text-center transition-colors duration-150 hover:border-royal/40">
                            <x-icon name="upload_file" class="size-6 text-royal" />
                            <span class="text-[14px] leading-5 font-semibold">Pilih atau seret berkas ke sini</span>
                            <span id="evidence-name" class="text-[11px] leading-[14px] font-medium text-muted">Format: .jpg, .png, .pdf (maks. 5 MB)</span>
                            <input id="evidence" type="file" accept=".jpg,.jpeg,.png,.pdf" class="sr-only">
                        </label></div>
                    <label class="choice flex cursor-pointer items-center gap-3 rounded-[12px] border border-line bg-surface px-3 py-2.5"><input id="sheet" type="checkbox" class="size-5 accent-royal"><span class="text-[14px] leading-5 font-semibold">Lembar presensi sekolah dilampirkan</span></label>
                    <button class="btn btn-primary min-h-12 w-full rounded-full">Kirim pengajuan</button>
                </form>
            </section>

            <section id="panel-pengajuan" role="tabpanel" aria-labelledby="tab-pengajuan" class="overflow-hidden rounded-card border border-line bg-white max-lg:hidden lg:col-span-5">
                <div class="flex items-center justify-between border-b border-line px-4 py-3">
                    <h2 class="text-[16px] leading-[22px] font-semibold">Pengajuan saya</h2>
                    <span class="text-[11px] font-medium text-muted tabular-nums">{{ count($corrections) }} pengajuan</span>
                </div>
                <ul class="stagger divide-y divide-line">
                    @forelse ($corrections as $c)
                        @php
                            $sl = strtolower($c['status_label']);
                            $tone = str_contains($sl, 'info') ? 'bg-jingga text-white' : (str_contains($sl, 'setuju') ? 'bg-[#e8f7f0] text-[#156e44]' : (str_contains($sl, 'tolak') ? 'bg-[#fee2e2]' : 'bg-royal-50 text-royal'));
                        @endphp
                        <li class="flex flex-col gap-2 p-4" data-id="{{ $c['id'] }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex min-w-0 flex-col gap-0.5">
                                    <p class="text-[14px] leading-5 font-semibold tabular-nums">{{ \Carbon\Carbon::parse($c['date'])->format('d/m/Y') }} · {{ $c['school'] }}</p>
                                    <p class="text-[12px] leading-4 text-muted">{{ $c['kind_label'] }}</p>
                                </div>
                                <strong class="shrink-0 rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium {{ $tone }}">{{ $c['status_label'] }}</strong>
                            </div>
                            @if ($c['decision_note'])<p class="rounded-[12px] border border-line bg-surface px-3 py-2 text-[12px] leading-4 whitespace-pre-line">Catatan Admin: {{ $c['decision_note'] }}</p>@endif
                            @if ($c['needs_info'])
                                <form class="info flex flex-col gap-2 rounded-[12px] border border-line bg-white p-2"><label class="block"><span class="sr-only">Informasi tambahan</span><textarea name="info" rows="2" required maxlength="2000" placeholder="Tulis informasi tambahan untuk Admin..." class="field block text-base"></textarea></label>
                                    <div class="flex items-center justify-between gap-2"><label class="inline-flex cursor-pointer items-center gap-1 text-[11px] leading-[14px] font-medium text-royal"><x-icon name="upload_file" class="size-4" />Lampirkan berkas<input type="file" name="evidence" accept=".jpg,.jpeg,.png,.pdf" class="dropzone sr-only"></label>
                                    <button class="rounded-full bg-jingga px-4 py-1.5 text-[11px] leading-[14px] font-medium text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Kirim informasi</button></div></form>
                            @endif
                            @if ($c['can_withdraw'])<div class="flex justify-end"><button type="button" class="withdraw rounded-full border border-line bg-white px-4 py-1 text-[11px] leading-[14px] font-medium text-muted transition-all duration-150 hover:bg-surface active:scale-[0.97]">Tarik pengajuan</button></div>@endif
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-muted">Belum ada pengajuan.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>

    <style>
        .ktab { color: var(--color-muted); transition: background-color 120ms ease-out, color 120ms ease-out; }
        .ktab[aria-selected="true"] { background: var(--color-royal); color: #fff; font-size: 14px; line-height: 20px; font-weight: 600; }
    </style>
    <script>
    (() => {
        const root = document.getElementById('koreksi'), csrf = root.dataset.csrf, $ = (i) => document.getElementById(i);
        const hdr = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const show = (el, msg) => { el.textContent = msg; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        const err = (j) => Object.values(j.errors || {}).flat()[0] || j.message || 'Permintaan belum dapat diproses.';
        async function call(url, opts, okMsg, btn, busyText) {
            $('errors').classList.add('hidden');
            const restore = window.edukomBusy(btn, busyText || 'Mengirim…');
            try {
                const r = await fetch(url, { credentials: 'same-origin', headers: hdr, ...opts }); const j = await r.json().catch(() => ({}));
                if (!r.ok) { restore(); show($('errors'), err(j)); return; }
                show($('notice'), okMsg); setTimeout(() => location.reload(), 900);
            } catch (e) { restore(); show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); }
        }
        const tA = $('tab-ajukan'), tP = $('tab-pengajuan'), pA = $('panel-ajukan'), pP = $('panel-pengajuan');
        const pick = (a) => { tA.setAttribute('aria-selected', a); tP.setAttribute('aria-selected', !a); pA.classList.toggle('max-lg:hidden', !a); pP.classList.toggle('max-lg:hidden', a); };
        tA.addEventListener('click', () => pick(true)); tP.addEventListener('click', () => pick(false));
        $('evidence').addEventListener('change', (e) => { $('evidence-name').textContent = e.target.files[0] ? e.target.files[0].name : 'Format: .jpg, .png, .pdf (maks. 5 MB)'; });
        const boxes = [...document.querySelectorAll('input[name=meeting]')];
        boxes.forEach(b => b.addEventListener('change', () => {
            const on = boxes.filter(x => x.checked); const d = on[0]?.dataset.date;
            boxes.forEach(x => { x.disabled = d && x.dataset.date !== d; });
            const n = on.length; $('picked').textContent = n ? n + ' sesi dipilih' : '';
        }));
        $('form').addEventListener('submit', (e) => {
            e.preventDefault(); const fd = new FormData();
            boxes.filter(b => b.checked).forEach(b => fd.append('meeting_ids[]', b.value));
            fd.append('kind', $('kind').value); fd.append('reason', $('reason').value); fd.append('school_sheet_attached', $('sheet').checked ? 1 : 0);
            if ($('evidence').files[0]) fd.append('evidence', $('evidence').files[0]);
            call('/api/v1/tentor/attendance-corrections', { method: 'POST', body: fd }, 'Pengajuan terkirim.', e.submitter || $('form').querySelector('button'), 'Mengirim…');
        });
        document.querySelectorAll('.withdraw').forEach(b => b.addEventListener('click', () => { if (confirm('Tarik pengajuan ini?')) call('/api/v1/tentor/attendance-corrections/' + b.closest('li').dataset.id + '/withdraw', { method: 'POST' }, 'Pengajuan ditarik.', b, 'Memproses…'); }));
        document.querySelectorAll('form.info').forEach(f => f.addEventListener('submit', (e) => { e.preventDefault(); call('/api/v1/tentor/attendance-corrections/' + f.closest('li').dataset.id + '/info', { method: 'POST', body: new FormData(f) }, 'Informasi terkirim.', e.submitter || f.querySelector('button'), 'Mengirim…'); }));
        document.querySelectorAll('form.clarify').forEach(f => f.addEventListener('submit', (e) => { e.preventDefault(); call('/api/v1/tentor/attendances/' + f.dataset.id + '/clarification', { method: 'POST', body: new FormData(f) }, 'Alasan terkirim.', e.submitter || f.querySelector('button'), 'Mengirim…'); }));
    })();
    </script>
</x-layouts.tentor>
