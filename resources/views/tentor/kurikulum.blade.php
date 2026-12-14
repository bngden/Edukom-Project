<x-layouts.tentor title="Kurikulum sekolah" active="akun" heading="Lampiran Kurikulum Sekolah" :eyebrow="now()->translatedFormat('l, j M Y')">
    <span class="sr-only">Lampiran kurikulum sekolah</span>
    <a href="{{ route('tentor.akun') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Akun</a>
    <div id="cur" data-csrf="{{ csrf_token() }}" class="flex flex-col gap-3">
        <section class="flex items-start gap-2 rounded-card bg-royal-50 p-3"><x-icon name="info" class="mt-0.5 size-5 shrink-0 text-royal" /><p class="text-[12px] leading-4 text-pretty">Acuan pembelajaran per sekolah dan program. Bukan kewajiban dokumen dan tidak memengaruhi kelengkapan administrasi.</p></section>
        <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>
        <ul class="stagger grid gap-3 md:grid-cols-2 md:items-start">
            @forelse ($items as $i)
                <li class="flex flex-col gap-3 rounded-card border border-line bg-white p-4" data-school="{{ $i['school_id'] }}" data-program="{{ $i['program_id'] }}" data-year="{{ $i['academic_year'] }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex min-w-0 items-start gap-2">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="menu_book" class="size-5" /></span>
                            <div class="flex min-w-0 flex-col gap-0.5"><h2 class="text-[16px] leading-[22px] font-semibold">{{ $i['school'] }} · {{ $i['program'] }}</h2><span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">TA {{ $i['academic_year'] }}</span></div>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium tabular-nums {{ $i['latest_version'] ? 'bg-royal-50 text-royal' : 'bg-jingga-50 text-[#b45309]' }}">{{ $i['latest_version'] ? 'Versi terbaru v'.$i['latest_version'] : 'Belum ada lampiran' }}</span>
                    </div>
                    <label class="dropzone flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-[12px] border border-dashed border-line bg-surface p-3" for="f{{ $loop->index }}"><x-icon name="upload_file" class="size-5 shrink-0 text-muted" /><span class="file-name truncate text-[12px] leading-4 font-medium">{{ $i['latest_version'] ? 'Unggah Versi Baru' : 'Unggah Kurikulum' }}</span>
                        <input id="f{{ $loop->index }}" type="file" class="file sr-only"></label>
                    <button type="button" class="send inline-flex min-h-11 w-full items-center justify-center rounded-full bg-royal px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Kirim Kurikulum</button>
                    <div class="wait-bar hidden" data-wait aria-hidden="true"></div>
                    @if (count($i['versions']) > 0)
                        <details class="group border-t border-line pt-3"><summary class="flex cursor-pointer list-none items-center justify-between text-[12px] leading-4 font-medium text-royal">Riwayat Versi ({{ count($i['versions']) }})<x-icon name="chevron_right" class="size-4 transition-transform duration-200 group-open:rotate-90" /></summary>
                            <ul class="flex flex-col gap-1 pt-2">@foreach ($i['versions'] as $v)<li class="flex items-center justify-between gap-2 text-[12px] leading-4 text-muted"><span class="truncate">v{{ $v['version'] }} · {{ $v['file_name'] }}</span><span class="shrink-0 text-[11px] font-medium tabular-nums">{{ \Carbon\Carbon::parse($v['uploaded_at'])->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}</span></li>@endforeach</ul>
                        </details>
                    @endif
                </li>
            @empty
                <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted md:col-span-2">Belum ada program yang Anda ampu.</li>
            @endforelse
        </ul>
    </div>

    <script>
    (() => {
        const root = document.getElementById('cur'), $ = (i) => document.getElementById(i);
        const show = (el, m) => { el.textContent = m; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        document.querySelectorAll('.send').forEach(b => b.addEventListener('click', async () => {
            const li = b.closest('li'), f = li.querySelector('.file').files[0];
            $('errors').classList.add('hidden');
            if (!f) { show($('errors'), 'Pilih berkas terlebih dahulu.'); return; }
            const fd = new FormData(); fd.append('file', f); fd.append('school_id', li.dataset.school); fd.append('program_id', li.dataset.program); fd.append('academic_year', li.dataset.year); const restore = window.edukomBusy(b, 'Mengirim…'), w = li.querySelector('[data-wait]'); w.classList.remove('hidden');
            try {
                const r = await fetch('/api/v1/tentor/curriculum-attachments', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) { show($('errors'), Object.values(j.errors || {}).flat()[0] || j.message || 'Berkas belum dapat dikirim.'); restore(); w.classList.add('hidden'); return; }
                show($('notice'), 'Kurikulum tersimpan sebagai versi baru.'); setTimeout(() => location.reload(), 900);
            } catch (e) { show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); restore(); w.classList.add('hidden'); }
        }));
        document.querySelectorAll('.file').forEach(f => f.addEventListener('change', () => { if (f.files[0]) f.closest('label').querySelector('.file-name').textContent = f.files[0].name; }));
    })();
    </script>
</x-layouts.tentor>
