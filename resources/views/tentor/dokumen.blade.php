<x-layouts.tentor title="Dokumen administrasi" active="akun" heading="Dokumen Administrasi" :eyebrow="now()->translatedFormat('l, j M Y')">
    <span class="sr-only">Dokumen administrasi</span>
    <a href="{{ route('tentor.akun') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Akun</a>
    @php
        $schools = collect($items)->map(fn ($o) => $o['school'] ?? 'Semua sekolah')->unique()->values();
        $belum = collect($items)->where('is_done', false)->count();
        $chip = 'inline-flex shrink-0 items-center rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium';
    @endphp
    <div id="docs" data-csrf="{{ csrf_token() }}" class="flex flex-col gap-3">
        <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-[#156e44] bg-[#e8f7f0] p-4 font-medium text-[#156e44]"></div>
        <div id="errors" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        <section class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <label for="filter-sekolah" class="sr-only">Pilih Sekolah</label>
            <select id="filter-sekolah" class="field block min-h-11 w-full text-base md:max-w-xs">
                <option value="">Semua Sekolah ({{ count($items) }})</option>
                @foreach ($schools as $s)<option value="{{ $s }}">{{ $s }} ({{ collect($items)->filter(fn ($o) => ($o['school'] ?? 'Semua sekolah') === $s)->count() }})</option>@endforeach
            </select>
            <div role="tablist" aria-label="Status dokumen" class="grid grid-cols-3 rounded-full border border-line bg-white p-1 md:w-96">
                <button type="button" role="tab" data-tab="" aria-selected="true" class="ktab rounded-full px-2 py-1.5 text-[12px] leading-4 font-medium">Semua</button>
                <button type="button" role="tab" data-tab="belum" aria-selected="false" class="ktab inline-flex items-center justify-center gap-1.5 rounded-full px-2 py-1.5 text-[12px] leading-4 font-medium">@if ($belum)<span class="size-1.5 rounded-[2px] bg-jingga"></span>@endif Belum ({{ $belum }})</button>
                <button type="button" role="tab" data-tab="sudah" aria-selected="false" class="ktab rounded-full px-2 py-1.5 text-[12px] leading-4 font-medium">Sudah ({{ count($items) - $belum }})</button>
            </div>
        </section>

        <ul class="stagger grid gap-3 md:grid-cols-2 md:items-start">
            @forelse ($items as $o)
                @php
                    $st = strtolower($o['status_label']);
                    $tone = str_contains($st, 'tolak') ? 'bg-[#fee2e2]' : (str_contains($st, 'verifikasi') || str_contains($st, 'setuju') ? 'bg-[#e8f7f0] text-[#156e44]' : (! $o['is_done'] ? 'bg-jingga-50 text-[#b45309]' : 'bg-royal-50 text-royal'));
                    $dot = $o['overdue'] ? 'bg-[#dc2626]' : (! $o['is_done'] ? 'bg-jingga' : 'bg-royal');
                @endphp
                <li class="doc flex flex-col gap-2 rounded-card border border-line bg-white p-4" id="o{{ $o['id'] }}" data-id="{{ $o['id'] }}" data-school="{{ $o['school'] ?? 'Semua sekolah' }}" data-state="{{ $o['is_done'] ? 'sudah' : 'belum' }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex min-w-0 items-center gap-1.5"><span class="size-2 shrink-0 rounded-[2px] {{ $dot }}"></span><span class="truncate text-[11px] leading-[14px] font-medium text-muted">{{ $o['school'] ?? 'Semua sekolah' }}@if ($o['program']) · {{ $o['program'] }}@endif</span></span>
                        <strong class="{{ $chip }} {{ $tone }}">{{ $o['status_label'] }}</strong>
                    </div>
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 class="text-[16px] leading-[22px] font-semibold">{{ $o['type'] }}@if ($o['latest_version']) <span class="text-[11px] font-medium text-muted tabular-nums">v{{ $o['latest_version'] }}</span>@endif</h2>
                        <span class="shrink-0 text-[11px] leading-[14px] font-medium tabular-nums {{ $o['overdue'] ? 'text-[#dc2626]' : 'text-muted' }}">{{ $o['overdue'] ? 'Lewat tenggat · ' : 'Tenggat ' }}{{ \Carbon\Carbon::parse($o['due_date'])->translatedFormat('d M') }}</span>
                    </div>
                    <p class="text-[11px] leading-[14px] text-muted">TA {{ $o['academic_year'] }}@if ($o['semester']) · {{ $o['semester_label'] }}@endif</p>
                    @if ($o['note'])<p class="flex items-start gap-1.5 text-[12px] leading-4 whitespace-pre-line text-pretty"><x-icon name="error" class="mt-0.5 size-4 shrink-0 text-[#dc2626]" /><span>Catatan Admin: {{ $o['note'] }}</span></p>@endif
                    @if ($o['can_submit'])
                        <div class="flex flex-col gap-2 pt-1 sm:flex-row sm:items-center">
                            <label class="dropzone flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-1.5 rounded-[12px] border border-dashed border-line bg-surface px-3 py-1.5" for="f{{ $o['id'] }}"><x-icon name="upload_file" class="size-4 shrink-0 text-muted" /><span class="file-name truncate text-[11px] leading-[14px] font-medium text-muted">Pilih berkas ({{ implode(', ', array_map(fn ($e) => '.'.$e, $o['accepted_extensions'])) }})</span>
                                <input id="f{{ $o['id'] }}" type="file" class="file sr-only" accept="{{ collect($o['accepted_extensions'])->map(fn ($e) => '.'.$e)->implode(',') }}"></label>
                            <button type="button" class="send inline-flex min-h-11 shrink-0 items-center justify-center rounded-full bg-jingga px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">{{ $o['status'] === 'rejected' ? 'Kirim Perbaikan' : 'Kirim' }}</button>
                        </div>
                        <p class="text-[11px] leading-[14px] text-muted">Jenis: {{ implode(', ', $o['accepted_extensions']) }} · maks {{ $o['max_size_mb'] }} MB</p>
                        <div class="wait-bar hidden" data-wait aria-hidden="true"></div>
                    @endif
                    @if (count($o['versions']) > 1)
                        <details class="group pt-1"><summary class="inline-flex cursor-pointer list-none items-center gap-1 text-[11px] leading-[14px] font-medium text-royal">Riwayat Versi ({{ count($o['versions']) }})<x-icon name="chevron_right" class="size-4 transition-transform duration-200 group-open:rotate-90" /></summary>
                            <ul class="flex flex-col gap-1 pt-2">@foreach ($o['versions'] as $v)<li class="flex items-center justify-between gap-2 text-[12px] leading-4 text-muted"><span class="truncate">v{{ $v['version'] }} · {{ $v['file_name'] }}@if ($v['note']) — {{ $v['note'] }}@endif</span><span class="shrink-0 text-[11px] font-medium">{{ $v['status_label'] }}</span></li>@endforeach</ul>
                        </details>
                    @endif
                </li>
            @empty
                <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted md:col-span-2">Belum ada kewajiban dokumen.</li>
            @endforelse
        </ul>
        <p id="doc-empty" class="hidden rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Tidak ada dokumen pada filter ini.</p>
    </div>
    <style>
        .ktab { color: var(--color-muted); transition: background-color 120ms ease-out, color 120ms ease-out; }
        .ktab[aria-selected="true"] { background: var(--color-royal); color: #fff; font-weight: 600; }
    </style>

    <script>
    (() => {
        const root = document.getElementById('docs'), $ = (i) => document.getElementById(i);
        const show = (el, m) => { el.textContent = m; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        const flash = sessionStorage.getItem('tentor-dokumen-flash');
        if (flash) { sessionStorage.removeItem('tentor-dokumen-flash'); show($('notice'), flash); }
        document.querySelectorAll('.send').forEach(b => b.addEventListener('click', async () => {
            const li = b.closest('li'), f = li.querySelector('.file').files[0];
            $('errors').classList.add('hidden');
            if (!f) { show($('errors'), 'Pilih berkas terlebih dahulu.'); return; }
            const fd = new FormData(); fd.append('file', f); const restore = window.edukomBusy(b, 'Mengirim…'), w = li.querySelector('[data-wait]'); w.classList.remove('hidden');
            try {
                const r = await fetch('/api/v1/tentor/document-obligations/' + li.dataset.id + '/submissions', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) { show($('errors'), Object.values(j.errors || {}).flat()[0] || j.message || 'Berkas belum dapat dikirim.'); restore(); w.classList.add('hidden'); return; }
                const okMsg = 'Berkas berhasil dikirim. Menunggu pemeriksaan Admin.'; sessionStorage.setItem('tentor-dokumen-flash', okMsg); show($('notice'), okMsg); setTimeout(() => location.reload(), 600);
            } catch (e) { show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); restore(); w.classList.add('hidden'); }
        }));
    })();
    </script>
    <script>
    (() => {
        const sel = document.getElementById('filter-sekolah'), tabs = [...document.querySelectorAll('[data-tab]')], rows = [...document.querySelectorAll('li.doc')];
        let tab = '';
        const apply = () => { let n = 0; rows.forEach(r => { const ok = (!sel.value || r.dataset.school === sel.value) && (!tab || r.dataset.state === tab); r.classList.toggle('hidden', !ok); if (ok) n++; }); document.getElementById('doc-empty').classList.toggle('hidden', n > 0 || !rows.length); };
        sel.addEventListener('change', apply);
        tabs.forEach(b => b.addEventListener('click', () => { tab = b.dataset.tab; tabs.forEach(x => x.setAttribute('aria-selected', x === b)); apply(); }));
        document.querySelectorAll('li.doc .file').forEach(f => f.addEventListener('change', () => { if (f.files[0]) f.closest('label').querySelector('.file-name').textContent = f.files[0].name; }));
    })();
    </script>
</x-layouts.tentor>
