@php
    $hm = fn ($v) => str_replace(':', '.', $v);
    $missingTotal = (int) collect($f['missing_required'] ?? [])->sum('missing_students');
    $pill = 'rounded-full border border-line bg-surface px-1 py-1.5 text-center text-[11px] leading-[14px] font-medium text-muted transition-all duration-150 has-[:checked]:border-royal has-[:checked]:bg-royal has-[:checked]:text-white';
@endphp
<x-layouts.tentor title="Laporan Pertemuan" active="jadwal" heading="Laporan Pertemuan" :eyebrow="$m->date->translatedFormat('l, j M Y')">
    <a href="{{ route('tentor.jadwal.show', $m->id) }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Pertemuan</a>

    <article class="flex flex-col gap-2 rounded-card border border-line bg-white p-3 md:px-4">
        <div class="flex flex-col gap-0.5">
            <span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ $m->date->translatedFormat('l, d M Y') }} · {{ $hm($f['starts_at']) }}–{{ $hm($f['ends_at']) }}</span>
            <h2 class="text-[14px] leading-5 font-semibold">{{ $m->school->name }} · {{ $m->group->label() }} · {{ $m->program->name }}</h2>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="flex flex-wrap gap-2">
                @if ($f['tutor_attendance'])<span class="inline-flex items-center gap-1 rounded-full bg-[#e8f7f0] px-2.5 py-0.5 text-[11px] leading-[14px] font-medium text-[#156e44]"><x-icon name="check_circle" class="size-3.5" />Presensi: {{ $f['tutor_attendance']['status_label'] }}</span>@endif
                @if ($f['no_attendance'])<x-chip tone="warning">Tanpa Presensi</x-chip>@endif
                @if ($f['late'])<x-chip tone="warning">Lewat tenggat (Terlambat)</x-chip>@endif
            </span>
            <span class="inline-flex items-center gap-1.5 text-[11px] leading-[14px] font-medium text-muted"><x-icon name="cloud_done" class="size-4 text-[#1f9d63]" /><span id="draft-state" aria-live="polite">Draf belum ada</span></span>
        </div>
    </article>

    @if ($f['latest'] && $f['latest']['note'])
        <aside class="mt-3 flex items-center gap-3 rounded-card border border-jingga bg-white p-3" role="alert">
            <span class="relative flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-jingga-50 text-jingga"><x-icon name="error" class="size-5 animate-pulse" /><span class="absolute -top-1 -right-1 size-2.5 animate-pulse rounded-[2px] bg-jingga ring-2 ring-white"></span></span>
            <div class="flex min-w-0 flex-col gap-0.5">
                <div class="flex items-center gap-2"><span class="text-[14px] leading-5 font-semibold">Perlu perbaikan</span><span class="rounded-[2px] bg-jingga px-1.5 py-0.5 text-[11px] leading-[14px] font-medium text-white tabular-nums">v{{ $f['latest']['version'] }}</span></div>
                <p class="text-[12px] leading-4 whitespace-pre-line text-muted">Catatan Admin: {{ $f['latest']['note'] }}</p>
            </div>
        </aside>
    @endif

    <div id="report" data-base="{{ url('/api/v1/tentor/meetings/'.$m->id) }}" data-csrf="{{ csrf_token() }}" data-key="tentor-laporan-{{ $m->id }}"
         data-draft='@json($f['draft'] ?? ($f['latest']['snapshot'] ?? null))' data-editable="{{ $f['editable'] ? 1 : 0 }}" class="mt-3 flex flex-col gap-3">
        <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        @if (! $f['editable'])
            <p class="rounded-card border border-line bg-surface p-4">Laporan versi {{ $f['latest']['version'] }} sudah dikirim ({{ $f['latest']['status_label'] }}) dan tidak dapat diubah.</p>
        @endif

        <div role="tablist" aria-label="Bagian laporan" class="grid grid-cols-3 gap-1 rounded-card border border-line bg-white p-1 lg:hidden">
            <button type="button" role="tab" id="tab-laporan" aria-selected="true" class="ktab rounded-[12px] px-1 py-2 text-center text-[12px] leading-4 font-medium">Laporan &amp; Absensi</button>
            <button type="button" role="tab" id="tab-nilai" aria-selected="false" class="ktab inline-flex items-center justify-center gap-1 rounded-[12px] px-1 py-2 text-[12px] leading-4 font-medium">Nilai <span id="nilai-badge" class="@if ($missingTotal <= 0) hidden @endif inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-jingga px-1 text-[11px] text-white tabular-nums">{{ $missingTotal }}</span></button>
            <button type="button" role="tab" id="tab-riwayat" aria-selected="false" class="ktab rounded-[12px] px-1 py-2 text-center text-[12px] leading-4 font-medium">Riwayat</button>
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-12 lg:gap-6">
            <div class="flex min-w-0 flex-col gap-4 lg:col-span-7">
                <section id="panel-laporan" role="tabpanel" aria-labelledby="tab-laporan" class="rounded-card border border-line bg-white p-4 md:p-6">
                    <div class="mb-4 hidden items-center justify-between lg:flex"><h2 class="text-[18px] leading-6 font-extrabold tracking-tight">Laporan &amp; Absensi</h2><span class="size-1.5 rounded-[2px] bg-jingga" aria-hidden="true"></span></div>
                    <form id="form" class="flex flex-col gap-5" @if(! $f['editable']) inert @endif>
                        <fieldset class="flex flex-col gap-2">
                            <legend class="mb-1 text-[14px] leading-5 font-semibold">Hasil Pelaksanaan</legend>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex min-h-12 cursor-pointer items-center justify-center gap-1.5 rounded-[12px] border border-line bg-surface text-[12px] font-medium text-muted transition-all duration-150 has-[:checked]:border-2 has-[:checked]:border-royal has-[:checked]:bg-royal-50 has-[:checked]:text-[14px] has-[:checked]:font-semibold has-[:checked]:text-royal"><input type="radio" name="result" value="held" class="sr-only"><x-icon name="check_circle" class="size-[18px]" />Terlaksana</label>
                                <label class="flex min-h-12 cursor-pointer items-center justify-center gap-1.5 rounded-[12px] border border-line bg-surface text-[12px] font-medium text-muted transition-all duration-150 has-[:checked]:border-2 has-[:checked]:border-royal has-[:checked]:bg-royal-50 has-[:checked]:text-[14px] has-[:checked]:font-semibold has-[:checked]:text-royal"><input type="radio" name="result" value="not_held" class="sr-only"><x-icon name="cancel" class="size-[18px]" />Tidak Terlaksana</label>
                            </div>
                        </fieldset>

                        <div id="held" class="flex flex-col gap-5">
                            <div class="flex flex-col gap-2">
                                <div class="flex items-center justify-between"><h3 class="text-[14px] leading-5 font-semibold">Kehadiran Siswa</h3><span class="text-[11px] font-medium text-muted tabular-nums">{{ count($f['students']) }} Siswa</span></div>
                                <ul class="divide-y divide-line rounded-[12px] border border-line" aria-label="Kehadiran siswa">
                                    @forelse ($f['students'] as $s)
                                        <li class="flex flex-col gap-2 p-3 lg:flex-row lg:items-center lg:justify-between lg:px-4">
                                            <span class="text-[14px] leading-5 font-semibold">{{ $s['name'] }}</span>
                                            <div class="grid grid-cols-4 gap-1 lg:flex lg:gap-1.5">
                                                @foreach ($f['attendance_options'] as $val => $label)
                                                    <label class="{{ $pill }} cursor-pointer lg:px-4"><input type="radio" name="att-{{ $s['id'] }}" value="{{ $val }}" data-student="{{ $s['id'] }}" class="sr-only">{{ $label }}</label>
                                                @endforeach
                                            </div>
                                        </li>
                                    @empty
                                        <li class="p-3 text-muted">Kelompok belum memiliki anggota aktif pada tanggal ini.</li>
                                    @endforelse
                                </ul>
                            </div>
                            <div class="grid gap-4 lg:grid-cols-2">
                                <div class="flex flex-col gap-1"><label for="material" class="text-[14px] leading-5 font-semibold">Materi yang Disampaikan</label>
                                    <textarea id="material" rows="3" maxlength="5000" class="field block text-base"></textarea></div>
                                <div class="flex flex-col gap-1"><label for="journal" class="text-[14px] leading-5 font-semibold">Jurnal Kegiatan</label>
                                    <textarea id="journal" rows="3" maxlength="5000" class="field block text-base"></textarea></div>
                            </div>
                            <div id="missing-box" class="@if (! $f['missing_required']) hidden @endif flex items-start gap-2 rounded-[12px] bg-jingga-50 px-3 py-2 text-[12px] leading-4"><x-icon name="info" class="mt-0.5 size-[18px] shrink-0 text-jingga" />
                                <div><p id="missing-total" class="font-semibold">Penilaian wajib belum lengkap ({{ $missingTotal }} siswa hadir belum dinilai).</p>
                                    <div id="missing-list">@foreach ($f['missing_required'] as $a)<p>{{ $a['name'] }}: {{ $a['missing_students'] }} siswa belum dinilai</p>@endforeach</div>
                                    <p class="text-muted">Siswa izin, sakit, atau alpa tidak perlu dinilai.</p>
                                    <button type="button" class="goto-nilai mt-1 font-semibold text-royal underline lg:hidden">Isi nilai →</button></div></div>
                        </div>

                        <div id="notheld" class="hidden flex-col gap-5">
                            <div class="flex flex-col gap-1"><label for="cat" class="text-[14px] leading-5 font-semibold">Kategori Penyebab</label>
                                <select id="cat" class="field block min-h-12 text-base"><option value="">Pilih kategori</option>
                                    @foreach ($f['not_held_categories'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                            <div class="flex flex-col gap-1"><label for="reason" class="text-[14px] leading-5 font-semibold">Uraian Penyebab</label>
                                <textarea id="reason" rows="3" maxlength="2000" placeholder="Tuliskan kronologi atau alasan pertemuan tidak terlaksana..." class="field block text-base"></textarea></div>
                        </div>

                        <button type="submit" aria-label="Kirim laporan" class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-jingga px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Kirim Laporan</button>
                        <div id="send-wait" class="wait-bar hidden" aria-hidden="true"></div>
                    </form>
                </section>

                <section id="panel-riwayat" role="tabpanel" aria-labelledby="tab-riwayat" class="rounded-card border border-line bg-white p-4 max-lg:hidden md:p-6">
                    <h2 class="text-[16px] leading-[22px] font-semibold">Riwayat Versi</h2>
                    <ul class="mt-2 divide-y divide-line">
                        @forelse ($f['history'] as $h)
                            <li class="flex flex-col gap-1 py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-2"><span class="text-[14px] leading-5 font-semibold tabular-nums">v{{ $h['version'] }}</span><span class="rounded-full border border-line bg-surface px-2.5 py-0.5 text-[11px] leading-[14px] font-medium">{{ $h['status_label'] }}</span></span>
                                    <span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ \Carbon\Carbon::parse($h['submitted_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}@if ($h['late']) · Terlambat @endif @if ($h['no_attendance']) · Tanpa Presensi @endif</span>
                                </div>
                                @if ($h['note'])<p class="text-[12px] leading-4 whitespace-pre-line text-muted">{{ $h['note'] }}</p>@endif
                            </li>
                        @empty
                            <li class="py-3 text-muted">Belum ada versi yang dikirim.</li>
                        @endforelse
                    </ul>
                </section>
            </div>

            <div id="panel-nilai" role="tabpanel" aria-labelledby="tab-nilai" class="flex min-w-0 flex-col gap-4 max-lg:hidden lg:col-span-5">
                @if ($as['activities'])
                    <section id="assess" class="flex flex-col gap-4" data-reason="{{ $as['reason_required'] ? 1 : 0 }}" aria-label="Nilai dan portofolio">
                        <h2 class="sr-only">Nilai dan portofolio</h2>
                        @if ($as['locked'])<p class="rounded-card border border-line bg-surface p-3">Laporan sudah terverifikasi. Nilai hanya dapat diubah setelah Owner membuka kembali laporan.</p>@endif
                        @foreach ($as['activities'] as $a)
                            <article class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 md:p-5" data-activity="{{ $a['id'] }}" data-required="{{ $a['is_required'] ? 1 : 0 }}" data-name="{{ $a['name'] }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="flex items-center gap-2"><h3 class="text-[16px] leading-[22px] font-semibold">{{ $a['name'] }}</h3>@if ($a['is_required'])<span class="rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] leading-[14px] font-medium text-white">Wajib</span>@endif</span>
                                    <span class="text-[11px] font-medium text-muted">Nilai bulat {{ $as['range']['min'] }}–{{ $as['range']['max'] }}</span>
                                </div>
                                <p class="-mt-1 text-[11px] leading-[14px] text-muted">Kosong berarti belum dinilai; 0 adalah nilai.</p>
                                <ul class="divide-y divide-line rounded-[12px] border border-line">
                                    @foreach ($a['students'] as $s)
                                        <li class="score-row flex items-center justify-between gap-3 p-3" data-student="{{ $s['student_id'] }}" data-has-portfolio="{{ $s['has_portfolio'] ? 1 : 0 }}">
                                            <div class="flex min-w-0 flex-col items-start gap-1.5">
                                                <span class="text-[14px] leading-5 font-semibold">{{ $s['name'] }}</span>
                                                @if ($s['portfolio_name'])<span class="inline-flex max-w-full items-center gap-1 rounded-full bg-royal-50 px-2.5 py-0.5 text-[11px] leading-[14px] font-medium text-royal"><x-icon name="attach_file" class="size-3.5 shrink-0" /><span class="truncate">{{ $s['portfolio_name'] }}</span></span>@endif
                                                <label class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-line bg-surface px-2.5 py-0.5 text-[11px] leading-[14px] font-medium transition-all duration-150 hover:border-royal/40 active:scale-[0.97]"><x-icon name="upload_file" class="size-3.5" /><span class="file-label">{{ $s['portfolio_name'] ? 'Ganti Portofolio' : 'Unggah Portofolio' }}</span>
                                                    <input type="file" class="file sr-only" @disabled($as['locked'])></label>
                                            </div>
                                            <div class="flex shrink-0 flex-col items-end gap-1"><input type="number" inputmode="numeric" min="{{ $as['range']['min'] }}" max="{{ $as['range']['max'] }}" step="1" value="{{ $s['score'] }}" data-saved="{{ $s['score'] }}" placeholder="Belum dinilai" aria-label="Nilai {{ $s['name'] }}" class="score h-12 w-[84px] shrink-0 rounded-[12px] border {{ ($as['activities'] && $a['is_required'] && $s['score'] === null) ? 'border-2 border-jingga' : 'border-line' }} bg-surface px-1 text-center text-[14px] font-semibold tabular-nums placeholder:text-[10px] placeholder:font-medium lg:w-24 lg:text-[18px]" @disabled($as['locked'])>
                                            <p class="score-err hidden max-w-[140px] text-right text-[11px] leading-[14px] font-medium text-danger" role="alert"></p></div>
                                        </li>
                                    @endforeach
                                </ul>
                                @unless ($as['locked'])
                                    @if ($as['reason_required'])<label class="flex flex-col gap-1"><span class="text-[11px] leading-[14px] font-medium tracking-wide text-muted uppercase">Alasan Perubahan</span><input type="text" maxlength="500" placeholder="Contoh: Penyesuaian skor perbaikan" class="reason field block min-h-12 text-base"></label>@endif
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="assess-msg text-[11px] leading-[14px] font-medium text-muted" role="status"></p>
                                        <button type="button" class="save-assess inline-flex shrink-0 items-center justify-center rounded-full bg-royal px-6 py-2.5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Simpan Nilai</button>
                                    </div>
                                    <div class="assess-wait wait-bar hidden" aria-hidden="true"></div>
                                @endunless
                            </article>
                        @endforeach
                    </section>
                @else
                    <p class="rounded-card border border-line bg-white p-4 text-muted">Belum ada kegiatan penilaian untuk Pertemuan ini.</p>
                @endif

                @if ($f['peers'])
                    <section class="flex flex-col gap-2 rounded-card border border-line bg-white p-4"><h2 class="text-[16px] leading-[22px] font-semibold">Laporan rekan mengajar <span class="text-[11px] font-medium text-muted">(baca saja)</span></h2>
                        @foreach ($f['peers'] as $p)
                            <div class="rounded-[12px] border border-line bg-surface p-3"><p class="text-[14px] leading-5 font-semibold">{{ $p['tutor'] }} · {{ $p['status_label'] }}</p>
                                <p class="text-[12px] leading-4 whitespace-pre-line text-muted">{{ $p['material'] }}</p></div>
                        @endforeach
                    </section>
                @endif
            </div>
        </div>
    </div>

    <style>
        .ktab { color: var(--color-muted); transition: background-color 120ms ease-out, color 120ms ease-out; }
        .ktab[aria-selected="true"] { background: var(--color-royal); color: #fff; }
        #notheld:not(.hidden) { display: flex; }
        #held.hidden { display: none; }
    </style>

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
        const rows = () => [...document.querySelectorAll('#assess .score-row')];
        const absentIds = () => new Set([...form.querySelectorAll('input[data-student]:checked')].filter(i => i.value !== 'present').map(i => i.dataset.student));
        // Siswa tidak hadir tidak dinilai: baris disembunyikan dan isian dinonaktifkan; hitungan hanya untuk siswa hadir.
        const recount = () => {
            const abs = absentIds(); let total = 0; const lines = [];
            rows().forEach(r => { const off = abs.has(r.dataset.student); r.classList.toggle('hidden', off); r.querySelector('.score').toggleAttribute('data-absent', off); });
            document.querySelectorAll('#assess [data-activity][data-required="1"]').forEach(a => {
                const n = [...a.querySelectorAll('.score-row')].filter(r => !abs.has(r.dataset.student) && r.querySelector('.score').dataset.saved === '' && r.dataset.hasPortfolio !== '1').length;
                a.querySelectorAll('.score-row').forEach(r => { const sc = r.querySelector('.score'); const need = !abs.has(r.dataset.student) && sc.dataset.saved === '' && r.dataset.hasPortfolio !== '1'; sc.classList.toggle('border-jingga', need); sc.classList.toggle('border-line', !need); });
                if (n > 0) { total += n; lines.push(a.dataset.name + ': ' + n + ' siswa belum dinilai'); }
            });
            $('missing-box').classList.toggle('hidden', total === 0);
            $('missing-total').textContent = 'Penilaian wajib belum lengkap (' + total + ' siswa hadir belum dinilai).';
            const list = $('missing-list'); list.innerHTML = ''; lines.forEach(t => { const p = document.createElement('p'); p.textContent = t; list.append(p); });
            $('nilai-badge').textContent = total; $('nilai-badge').classList.toggle('hidden', total === 0);
        };
        window.edukomRecount = recount; recount();
        form.addEventListener('change', recount);

        const tabs = { laporan: ['tab-laporan', ['panel-laporan']], nilai: ['tab-nilai', ['panel-nilai']], riwayat: ['tab-riwayat', ['panel-riwayat']] };
        const pick = (k) => Object.entries(tabs).forEach(([n, [tid, pids]]) => { $(tid).setAttribute('aria-selected', n === k); pids.forEach(id => $(id).classList.toggle('max-lg:hidden', n !== k)); });
        Object.keys(tabs).forEach(k => $(tabs[k][0]).addEventListener('click', () => pick(k)));
        document.querySelectorAll('.goto-nilai').forEach(b => b.addEventListener('click', () => { pick('nilai'); window.scrollTo({ top: 0, behavior: 'smooth' }); }));
        document.querySelectorAll('#panel-nilai .file').forEach(f => f.addEventListener('change', () => { const l = f.parentElement.querySelector('.file-label'); if (f.files[0]) l.textContent = f.files[0].name; }));
        pick('laporan');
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
        const rowEls = [...box.querySelectorAll('.score-row')].filter(r => !r.querySelector('.score').hasAttribute('data-absent'));
        const clearErr = () => box.querySelectorAll('.score-row').forEach(r => { const sc = r.querySelector('.score'); sc.classList.remove('border-danger', 'border-2'); sc.removeAttribute('aria-invalid'); const e = r.querySelector('.score-err'); e.textContent = ''; e.classList.add('hidden'); });
        clearErr();
        const entries = rowEls.map(r => { const v = r.querySelector('.score').value.trim(); return { student_id: +r.dataset.student, score: v === '' ? null : (/^-?\d+$/.test(v) ? parseInt(v, 10) : v) }; });
        if (!entries.length) { msg.textContent = 'Tidak ada siswa hadir yang perlu dinilai.'; return; }
        const h = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        msg.textContent = 'Menyimpan…';
        const wait = box.querySelector('.assess-wait'), restore = window.edukomBusy(btn, 'Menyimpan…'); wait.classList.remove('hidden');
        try {
            const r = await fetch(base + '/assessments', { method: 'PUT', credentials: 'same-origin', headers: { ...h, 'Content-Type': 'application/json' }, body: JSON.stringify({ activity_id: +box.dataset.activity, entries, reason }) });
            const j = await r.json().catch(() => ({}));
            if (!r.ok) {
                let marked = 0;
                Object.entries(j.errors || {}).forEach(([k, v]) => { const m = k.match(/^entries\.(\d+)\.(score|student_id)$/); if (!m || !rowEls[+m[1]]) return; const row = rowEls[+m[1]], sc = row.querySelector('.score'), e = row.querySelector('.score-err'); sc.classList.remove('border-line', 'border-jingga'); sc.classList.add('border-2', 'border-danger'); sc.setAttribute('aria-invalid', 'true'); e.textContent = [].concat(v)[0]; e.classList.remove('hidden'); if (!marked++) sc.focus(); });
                msg.textContent = marked ? 'Nilai belum disimpan: periksa ' + marked + ' isian yang ditandai merah. Isian lain tetap tidak berubah.' : ((Object.values(j.errors || {}).flat()[0]) || j.message || 'Nilai belum dapat disimpan.');
                return;
            }
            for (const row of box.querySelectorAll('[data-student]')) {
                const f = row.querySelector('.file').files[0]; if (!f) continue;
                const fd = new FormData(); fd.append('file', f); if (reason) fd.append('reason', reason);
                const u = await fetch(base + '/assessments/' + box.dataset.activity + '/students/' + row.dataset.student + '/portfolio', { method: 'POST', credentials: 'same-origin', headers: h, body: fd });
                if (!u.ok) { const uj = await u.json().catch(() => ({})); msg.textContent = (Object.values(uj.errors || {}).flat()[0]) || 'Portofolio belum dapat diunggah.'; return; }
            }
            rowEls.forEach(row => { const sc = row.querySelector('.score'); sc.dataset.saved = sc.value.trim(); if (row.querySelector('.file').files[0]) row.dataset.hasPortfolio = '1'; });
            window.edukomRecount(); msg.textContent = 'Nilai tersimpan.';
        } catch (e) { msg.textContent = 'Tidak ada sinyal. Coba lagi saat tersambung.'; } finally { restore(); wait.classList.add('hidden'); }
    }));
    </script>
</x-layouts.tentor>
