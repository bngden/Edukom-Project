<x-layouts.tentor title="Koreksi presensi" active="presensi">
    <a href="{{ route('tentor.presensi') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Presensi</a>
    <div id="koreksi" data-csrf="{{ csrf_token() }}">
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        @if ($clarifications->isNotEmpty())
            <section class="mt-4">
                <h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Sesi perlu klarifikasi</h2>
                @foreach ($clarifications as $c)
                    <form class="clarify mt-2 rounded-card border border-line bg-white p-4" data-id="{{ $c['attendance_id'] }}">
                        <p class="font-medium">{{ \Carbon\Carbon::parse($c['date'])->translatedFormat('l, d F Y') }} · {{ $c['school'] }}</p>
                        <p class="text-caption text-muted">Isi sebelum {{ \Carbon\Carbon::parse($c['cutoff_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p>
                        @if ($c['locked'])<p class="mt-2 text-danger">Periode sudah ditutup.</p>
                        @else
                            <label class="mt-2 block">Alasan<textarea name="reason" rows="3" maxlength="2000" required class="field mt-1 block text-base"></textarea></label>
                            <button class="btn btn-primary mt-3 min-h-12 w-full">Kirim alasan</button>
                        @endif
                    </form>
                @endforeach
            </section>
        @endif

        <section class="mt-6">
            <h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Ajukan koreksi</h2>
            <p class="text-muted">Dapat diajukan sampai {{ $deadline_days }} hari setelah sesi dan selama periode penggajian belum ditutup. Pilih satu atau beberapa sesi pada hari yang sama.</p>
            <form id="form" class="mt-3 space-y-4" enctype="multipart/form-data">
                <fieldset>
                    <legend class="font-semibold">Sesi</legend>
                    @forelse ($meetings as $m)
                        <label class="choice mt-2 flex min-h-12 cursor-pointer items-start gap-3 rounded-card border border-line bg-white p-3">
                            <input type="checkbox" name="meeting" value="{{ $m->id }}" data-date="{{ $m->date->toDateString() }}" class="mt-1 size-5 accent-royal">
                            <span><span class="block font-medium">{{ $m->date->translatedFormat('D, d M Y') }} · {{ substr($m->starts_at, 0, 5) }}–{{ substr($m->ends_at, 0, 5) }}</span><span class="text-muted">{{ $m->school->name }}</span></span>
                        </label>
                    @empty
                        <p class="mt-2 text-muted">Belum ada sesi yang dapat dikoreksi.</p>
                    @endforelse
                </fieldset>
                <div><label for="kind" class="font-semibold">Jenis koreksi</label>
                    <select id="kind" class="field mt-1 block min-h-12 text-base">@foreach ($kinds as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                <div><label for="reason" class="font-semibold">Alasan</label>
                    <textarea id="reason" rows="4" maxlength="2000" class="field mt-1 block text-base"></textarea></div>
                <div><label for="evidence" class="font-semibold">Bukti pendukung (opsional)</label>
                    <input id="evidence" type="file" accept=".jpg,.jpeg,.png,.pdf" class="dropzone mt-1 block min-h-12 w-full rounded-card border border-dashed border-line bg-white p-2 text-[12px]"></div>
                <label class="choice flex min-h-12 cursor-pointer items-center gap-3 rounded-card border border-line bg-white px-3"><input id="sheet" type="checkbox" class="size-5 accent-royal"> Lembar presensi sekolah dilampirkan</label>
                <button class="btn btn-primary min-h-12 w-full">Kirim pengajuan</button>
            </form>
        </section>

        <section class="mt-8">
            <h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Pengajuan saya</h2>
            <ul class="stagger mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @forelse ($corrections as $c)
                    <li class="px-4 py-3" data-id="{{ $c['id'] }}">
                        <p class="font-semibold">{{ \Carbon\Carbon::parse($c['date'])->format('d/m/Y') }} · {{ $c['school'] }}</p>
                        <p class="text-muted">{{ $c['kind_label'] }} · <strong>{{ $c['status_label'] }}</strong></p>
                        @if ($c['decision_note'])<p class="whitespace-pre-line">Catatan Admin: {{ $c['decision_note'] }}</p>@endif
                        @if ($c['needs_info'])
                            <form class="info mt-2"><label class="block">Informasi tambahan<textarea name="info" rows="3" required maxlength="2000" class="field mt-1 block text-base"></textarea></label>
                                <input type="file" name="evidence" accept=".jpg,.jpeg,.png,.pdf" class="dropzone mt-2 block min-h-12 w-full rounded-card border border-dashed border-line bg-white p-2 text-[12px]"><button class="btn btn-primary mt-2 min-h-12 w-full">Kirim informasi</button></form>
                        @endif
                        @if ($c['can_withdraw'])<button type="button" class="withdraw btn mt-2 min-h-12 w-full border border-line">Tarik pengajuan</button>@endif
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-muted">Belum ada pengajuan.</li>
                @endforelse
            </ul>
        </section>
    </div>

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
        const boxes = [...document.querySelectorAll('input[name=meeting]')];
        boxes.forEach(b => b.addEventListener('change', () => {
            const on = boxes.filter(x => x.checked); const d = on[0]?.dataset.date;
            boxes.forEach(x => { x.disabled = d && x.dataset.date !== d; });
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
