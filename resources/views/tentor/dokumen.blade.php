<x-layouts.tentor title="Dokumen administrasi" active="akun">
    <a href="{{ route('tentor.akun') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Akun</a>
    <div id="docs" data-csrf="{{ csrf_token() }}">
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>
        <ul class="stagger mt-4 space-y-3 md:grid md:grid-cols-2 md:gap-3 md:space-y-0">
            @forelse ($items as $o)
                <li class="rounded-card border border-line bg-white p-4" id="o{{ $o['id'] }}" data-id="{{ $o['id'] }}">
                    <p class="font-semibold">{{ $o['type'] }}</p>
                    <p class="text-muted">{{ $o['school'] ?? 'Semua sekolah' }}@if ($o['program']) · {{ $o['program'] }}@endif · TA {{ $o['academic_year'] }}@if ($o['semester']) · {{ ucfirst($o['semester']) }}@endif</p>
                    <p>Tenggat {{ \Carbon\Carbon::parse($o['due_date'])->translatedFormat('d M Y') }}@if ($o['overdue']) · <strong class="text-danger">Lewat tenggat</strong>@endif</p>
                    <p class="mt-1"><strong>{{ $o['status_label'] }}</strong>@if ($o['latest_version']) · v{{ $o['latest_version'] }}@endif</p>
                    @if ($o['note'])<p class="mt-1 rounded-card bg-danger-bg p-3 whitespace-pre-line">Catatan Admin: {{ $o['note'] }}</p>@endif
                    @if ($o['can_submit'])
                        <label class="mt-3 block text-[12px] font-medium text-muted" for="f{{ $o['id'] }}">{{ $o['status'] === 'rejected' ? 'Kirim perbaikan' : 'Unggah berkas' }}</label>
                        <input id="f{{ $o['id'] }}" type="file" class="file dropzone block min-h-12 w-full rounded-card border border-dashed border-line bg-white p-2 text-[12px]" accept="{{ collect($o['accepted_extensions'])->map(fn ($e) => '.'.$e)->implode(',') }}">
                        <p class="text-muted">Jenis: {{ implode(', ', $o['accepted_extensions']) }} · maks {{ $o['max_size_mb'] }} MB</p>
                        <button type="button" class="send btn btn-primary mt-2 min-h-12 w-full">Kirim</button>
                        <div class="wait-bar mt-2 hidden" data-wait aria-hidden="true"></div>
                    @endif
                    @if (count($o['versions']) > 1)
                        <details class="mt-3"><summary class="flex min-h-12 cursor-pointer items-center justify-between py-3 font-medium">Riwayat versi</summary>
                            @foreach ($o['versions'] as $v)<p>v{{ $v['version'] }} · {{ $v['file_name'] }} · {{ $v['status_label'] }}@if ($v['note']) — {{ $v['note'] }}@endif</p>@endforeach
                        </details>
                    @endif
                </li>
            @empty
                <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada kewajiban dokumen.</li>
            @endforelse
        </ul>
    </div>
    <script>
    (() => {
        const root = document.getElementById('docs'), $ = (i) => document.getElementById(i);
        const show = (el, m) => { el.textContent = m; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        document.querySelectorAll('.send').forEach(b => b.addEventListener('click', async () => {
            const li = b.closest('li'), f = li.querySelector('.file').files[0];
            $('errors').classList.add('hidden');
            if (!f) { show($('errors'), 'Pilih berkas terlebih dahulu.'); return; }
            const fd = new FormData(); fd.append('file', f); const restore = window.edukomBusy(b, 'Mengirim…'), w = li.querySelector('[data-wait]'); w.classList.remove('hidden');
            try {
                const r = await fetch('/api/v1/tentor/document-obligations/' + li.dataset.id + '/submissions', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) { show($('errors'), Object.values(j.errors || {}).flat()[0] || j.message || 'Berkas belum dapat dikirim.'); restore(); w.classList.add('hidden'); return; }
                show($('notice'), 'Berkas terkirim. Menunggu pemeriksaan Admin.'); setTimeout(() => location.reload(), 900);
            } catch (e) { show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); restore(); w.classList.add('hidden'); }
        }));
    })();
    </script>
</x-layouts.tentor>
