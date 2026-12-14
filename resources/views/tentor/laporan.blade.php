<x-layouts.tentor title="Laporan Pertemuan" active="jadwal">
    <a href="{{ route('tentor.jadwal.show', $m->id) }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Pertemuan</a>
    <div class="pixel-grid relative mt-2 overflow-hidden rounded-card bg-royal p-4 text-white">
        <div class="absolute top-3 right-3 grid grid-cols-2 gap-1" aria-hidden="true"><span class="pixel-float size-1.5 rounded-[2px] bg-jingga"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="pixel-pulse size-1.5 rounded-[2px] bg-jingga"></span></div>
        <p class="relative pr-10 text-[12px] text-white/90">{{ $m->date->translatedFormat('l, d F Y') }} · <span class="tabular-nums">{{ $f['starts_at'] }}–{{ $f['ends_at'] }}</span></p>
        <p class="relative mt-1 text-[18px] leading-6 font-extrabold tracking-tight">{{ $m->school->name }}</p>
        <p class="relative text-[12px] text-white/90">{{ $m->group->name }} · {{ $m->program->name }}</p>
        <p class="relative mt-2 flex flex-wrap gap-2">
            @if ($f['tutor_attendance'])<x-chip tone="neutral">Presensi: {{ $f['tutor_attendance']['status_label'] }}</x-chip>@endif
            @if ($f['no_attendance'])<x-chip tone="warning">Tanpa Presensi</x-chip>@endif
            @if ($f['late'])<x-chip tone="warning">Lewat tenggat (Terlambat)</x-chip>@endif
        </p>
    </div>

    @if ($f['latest'] && $f['latest']['note'])
        <div class="mt-3 rounded-card border border-line bg-warning-bg p-4" role="alert"><p class="font-semibold">Perlu perbaikan (versi {{ $f['latest']['version'] }})</p><p class="whitespace-pre-line">{{ $f['latest']['note'] }}</p></div>
    @endif

    <div id="report" data-base="{{ url('/api/v1/tentor/meetings/'.$m->id) }}" data-csrf="{{ csrf_token() }}" data-key="tentor-laporan-{{ $m->id }}"
         data-draft='@json($f['draft'] ?? ($f['latest']['snapshot'] ?? null))' data-editable="{{ $f['editable'] ? 1 : 0 }}">
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        @if (! $f['editable'])
            <p class="mt-3 rounded-card border border-line bg-surface p-4">Laporan versi {{ $f['latest']['version'] }} sudah dikirim ({{ $f['latest']['status_label'] }}) dan tidak dapat diubah.</p>
        @endif

        <form id="form" class="mt-3 space-y-5" @if(! $f['editable']) inert @endif>
            <fieldset>
                <legend class="font-semibold">Hasil pelaksanaan</legend>
                <label class="choice mt-1 flex min-h-12 items-center gap-3 rounded-card border border-line bg-white px-3"><input type="radio" name="result" value="held" class="size-5 accent-royal"> Terlaksana</label>
                <label class="choice mt-2 flex min-h-12 items-center gap-3 rounded-card border border-line bg-white px-3"><input type="radio" name="result" value="not_held" class="size-5 accent-royal"> Tidak Terlaksana</label>
            </fieldset>

            <div id="held" class="space-y-5">
                <fieldset>
                    <legend class="font-semibold">Kehadiran siswa</legend>
                    @forelse ($f['students'] as $s)
                        <div class="mt-2 rounded-card border border-line bg-white p-3">
                            <p class="font-medium">{{ $s['name'] }}</p>
                            <div class="mt-1 grid grid-cols-4 gap-2">
                                @foreach ($f['attendance_options'] as $val => $label)
                                    <label class="choice flex min-h-12 cursor-pointer items-center justify-center rounded-card border border-line text-[14px] font-medium"><input type="radio" name="att-{{ $s['id'] }}" value="{{ $val }}" data-student="{{ $s['id'] }}" class="sr-only">{{ $label }}</label>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="mt-2 text-muted">Kelompok belum memiliki anggota aktif pada tanggal ini.</p>
                    @endforelse
                </fieldset>
                <div><label for="material" class="font-semibold">Materi yang disampaikan</label>
                    <textarea id="material" rows="4" maxlength="5000" class="field mt-1 block text-base"></textarea></div>
                <div><label for="journal" class="font-semibold">Jurnal kegiatan</label>
                    <textarea id="journal" rows="4" maxlength="5000" class="field mt-1 block text-base"></textarea></div>
                @if ($f['missing_required'])
                    <div class="rounded-card border border-line bg-warning-bg p-4"><p class="font-semibold">Penilaian wajib belum lengkap</p>
                        @foreach ($f['missing_required'] as $a)<p>{{ $a['name'] }}: {{ $a['missing_students'] }} siswa belum dinilai</p>@endforeach</div>
                @endif
            </div>

            <div id="notheld" class="hidden space-y-5">
                <div><label for="cat" class="font-semibold">Kategori penyebab</label>
                    <select id="cat" class="field mt-1 block min-h-12 text-base"><option value="">Pilih kategori</option>
                        @foreach ($f['not_held_categories'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                <div><label for="reason" class="font-semibold">Uraian penyebab</label>
                    <textarea id="reason" rows="4" maxlength="2000" class="field mt-1 block text-base"></textarea></div>
            </div>

            <p id="draft-state" class="text-caption text-muted"></p>
            <button type="submit" class="btn btn-primary min-h-12 w-full">Kirim laporan</button>
            <div id="send-wait" class="wait-bar hidden" aria-hidden="true"></div>
        </form>


        @if ($as['activities'])
            <section id="assess" class="mt-6" data-reason="{{ $as['reason_required'] ? 1 : 0 }}">
                <h2 class="font-semibold">Nilai dan portofolio</h2>
                <p class="text-muted">Nilai bulat {{ $as['range']['min'] }}–{{ $as['range']['max'] }}. Kosong berarti belum dinilai; 0 adalah nilai.</p>
                @if ($as['locked'])<p class="mt-2 rounded-card border border-line bg-surface p-3">Laporan sudah terverifikasi. Nilai hanya dapat diubah setelah Owner membuka kembali laporan.</p>@endif
                @foreach ($as['activities'] as $a)
                    <div class="mt-3 rounded-card border border-line bg-white p-3" data-activity="{{ $a['id'] }}">
                        <p class="font-medium">{{ $a['name'] }} @if ($a['is_required'])<x-chip tone="warning">Wajib</x-chip>@endif</p>
                        @foreach ($a['students'] as $s)
                            <div class="mt-2 border-t border-line pt-2" data-student="{{ $s['student_id'] }}">
                                <label class="block">{{ $s['name'] }}
                                    <input type="number" inputmode="numeric" min="{{ $as['range']['min'] }}" max="{{ $as['range']['max'] }}" step="1" value="{{ $s['score'] }}" placeholder="Belum dinilai" class="score field mt-1 block min-h-12 text-base" @disabled($as['locked'])></label>
                                <label class="mt-1 block text-caption">Portofolio {{ $s['portfolio_name'] ? '('.$s['portfolio_name'].')' : '' }}
                                    <input type="file" class="file dropzone mt-1 block min-h-12 w-full rounded-card border border-dashed border-line bg-white p-2 text-[12px]" @disabled($as['locked'])></label>
                            </div>
                        @endforeach
                        @unless ($as['locked'])
                            @if ($as['reason_required'])<label class="mt-3 block">Alasan perubahan<input type="text" maxlength="500" class="reason field mt-1 block min-h-12 text-base"></label>@endif
                            <button type="button" class="save-assess btn btn-primary mt-3 min-h-12 w-full">Simpan nilai</button>
                            <div class="assess-wait wait-bar mt-2 hidden" aria-hidden="true"></div>
                            <p class="assess-msg mt-2 text-caption" role="status"></p>
                        @endunless
                    </div>
                @endforeach
            </section>
        @endif

        @if ($f['peers'])
            <h2 class="mt-6 font-semibold">Laporan rekan mengajar (baca saja)</h2>
            @foreach ($f['peers'] as $p)
                <div class="mt-2 rounded-card border border-line bg-surface p-3"><p class="font-medium">{{ $p['tutor'] }} · {{ $p['status_label'] }}</p>
                    <p class="text-muted whitespace-pre-line">{{ $p['material'] }}</p></div>
            @endforeach
        @endif

        @if (count($f['history']) > 0)
            <h2 class="mt-6 font-semibold">Riwayat versi</h2>
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($f['history'] as $h)<li class="px-4 py-3"><p class="font-medium">Versi {{ $h['version'] }} · {{ $h['status_label'] }}</p>
                    <p class="text-muted">{{ \Carbon\Carbon::parse($h['submitted_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}@if ($h['late']) · Terlambat @endif @if ($h['no_attendance']) · Tanpa Presensi @endif</p>
                    @if ($h['note'])<p class="whitespace-pre-line">{{ $h['note'] }}</p>@endif</li>@endforeach
            </ul>
        @endif
    </div>

    <script>
    (() => {
        const root = document.getElementById('report'), form = document.getElementById('form');
        const base = root.dataset.base, csrf = root.dataset.csrf, KEY = root.dataset.key;
        const $ = (id) => document.getElementById(id);
        const say = (t) => { $('notice').textContent = t; $('notice').classList.remove('hidden'); };
        const hdr = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const collect = () => {
            const att = {}; form.querySelectorAll('input[data-student]:checked').forEach(i => att[i.dataset.student] = i.value);
            return { result: (form.querySelector('input[name=result]:checked') || {}).value || null, attendance: att, material: $('material').value, journal: $('journal').value, not_held_category: $('cat').value || null, not_held_reason: $('reason').value };
        };
        const fill = (d) => {
            if (!d) return;
            if (d.result) { const r = form.querySelector('input[name=result][value=' + d.result + ']'); if (r) r.checked = true; }
            Object.entries(d.attendance || {}).forEach(([s, v]) => { const i = form.querySelector('input[data-student="' + s + '"][value="' + v + '"]'); if (i) i.checked = true; });
            $('material').value = d.material || ''; $('journal').value = d.journal || ''; $('cat').value = d.not_held_category || ''; $('reason').value = d.not_held_reason || '';
        };
        const toggle = () => { const r = collect().result; $('held').classList.toggle('hidden', r === 'not_held'); $('notheld').classList.toggle('hidden', r !== 'not_held'); };

        let server = null; try { server = JSON.parse(root.dataset.draft); } catch (e) {}
        let local = null; try { local = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
        // Salinan di HP yang lebih baru dari server dipakai bila ada (hasil simpan saat offline).
        fill(local && local.pending ? local.data : server); toggle();

        let timer = null;
        const stateText = (t) => $('draft-state').textContent = t;
        async function push() {
            const data = collect();
            localStorage.setItem(KEY, JSON.stringify({ data, pending: true }));
            if (!navigator.onLine) { stateText('Tersimpan di HP. Dikirim otomatis saat sinyal kembali.'); return; }
            try {
                const r = await fetch(base + '/report-draft', { method: 'PUT', credentials: 'same-origin', headers: hdr, body: JSON.stringify(data) });
                if (r.ok) { localStorage.setItem(KEY, JSON.stringify({ data, pending: false })); stateText('Draf tersimpan.'); }
                else if (r.status >= 500 || r.status === 419) stateText('Tersimpan di HP. Akan dikirim ulang.');
                else stateText('Draf belum dapat disimpan.');
            } catch (e) { stateText('Tersimpan di HP. Dikirim otomatis saat sinyal kembali.'); }
        }
        const later = () => { toggle(); clearTimeout(timer); timer = setTimeout(push, 800); };
        form.addEventListener('input', later); form.addEventListener('change', later);
        window.addEventListener('online', () => { const l = JSON.parse(localStorage.getItem(KEY) || 'null'); if (l && l.pending) push(); });

        form.addEventListener('submit', async (e) => {
            e.preventDefault(); $('errors').classList.add('hidden');
            const sendBtn = form.querySelector('button[type=submit]'), sendWait = $('send-wait');
            const restore = window.edukomBusy(sendBtn, 'Mengirim…'); sendWait.classList.remove('hidden');
            const done = () => { restore(); sendWait.classList.add('hidden'); };
            const body = collect(); const send = async (confirm) => fetch(base + '/report', { method: 'POST', credentials: 'same-origin', headers: hdr, body: JSON.stringify({ ...body, confirm_all_absent: confirm }) });
            let r; try { r = await send(false); } catch (err) { done(); say('Tidak ada sinyal. Isian tersimpan di HP; tekan Kirim lagi saat sinyal kembali.'); push(); return; }
            let j = await r.json().catch(() => ({}));
            if (r.status === 409 && j.code === 'ALL_ABSENT_CONFIRM') {
                if (!confirm(j.message + '\n\nKirim sebagai Terlaksana?')) { done(); return; }
                r = await send(true); j = await r.json().catch(() => ({}));
            }
            if (r.ok) { localStorage.removeItem(KEY); say('Laporan terkirim.'); setTimeout(() => location.reload(), 900); return; }
            done();
            const list = Object.values(j.errors || {}).flat();
            $('errors').innerHTML = ''; const p = document.createElement('p'); p.className = 'font-semibold'; p.textContent = j.message || 'Laporan belum dapat dikirim.'; $('errors').append(p);
            list.forEach(t => { const q = document.createElement('p'); q.textContent = '• ' + t; $('errors').append(q); });
            $('errors').classList.remove('hidden'); $('errors').scrollIntoView({ block: 'center' });
        });
    })();
    document.querySelectorAll('.save-assess').forEach((btn) => btn.addEventListener('click', async () => {
        const box = btn.closest('[data-activity]'), msg = box.querySelector('.assess-msg'), base = document.getElementById('report').dataset.base, csrf = document.getElementById('report').dataset.csrf;
        const reason = (box.querySelector('.reason') || {}).value || null;
        const entries = [...box.querySelectorAll('[data-student]')].map(r => { const v = r.querySelector('.score').value; return { student_id: +r.dataset.student, score: v === '' ? null : parseInt(v, 10) }; });
        const h = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        msg.textContent = 'Menyimpan…';
        const wait = box.querySelector('.assess-wait'), restore = window.edukomBusy(btn, 'Menyimpan…'); wait.classList.remove('hidden');
        try {
            const r = await fetch(base + '/assessments', { method: 'PUT', credentials: 'same-origin', headers: { ...h, 'Content-Type': 'application/json' }, body: JSON.stringify({ activity_id: +box.dataset.activity, entries, reason }) });
            const j = await r.json().catch(() => ({}));
            if (!r.ok) { msg.textContent = (Object.values(j.errors || {}).flat()[0]) || j.message || 'Nilai belum dapat disimpan.'; return; }
            for (const row of box.querySelectorAll('[data-student]')) {
                const f = row.querySelector('.file').files[0]; if (!f) continue;
                const fd = new FormData(); fd.append('file', f); if (reason) fd.append('reason', reason);
                const u = await fetch(base + '/assessments/' + box.dataset.activity + '/students/' + row.dataset.student + '/portfolio', { method: 'POST', credentials: 'same-origin', headers: h, body: fd });
                if (!u.ok) { const uj = await u.json().catch(() => ({})); msg.textContent = (Object.values(uj.errors || {}).flat()[0]) || 'Portofolio belum dapat diunggah.'; return; }
            }
            msg.textContent = 'Nilai tersimpan.';
        } catch (e) { msg.textContent = 'Tidak ada sinyal. Coba lagi saat tersambung.'; } finally { restore(); wait.classList.add('hidden'); }
    }));
    </script>
</x-layouts.tentor>
