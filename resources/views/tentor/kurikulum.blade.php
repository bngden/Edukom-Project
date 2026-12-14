<x-layouts.tentor title="Kurikulum sekolah" active="akun" heading="Lampiran kurikulum sekolah">
    <a href="{{ route('tentor.akun') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Akun</a>
    <p class="text-muted">Acuan pembelajaran per sekolah dan program. Bukan kewajiban dokumen dan tidak memengaruhi kelengkapan administrasi.</p>
    <div id="cur" data-csrf="{{ csrf_token() }}">
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>
        <ul class="stagger mt-4 space-y-3 md:grid md:grid-cols-2 md:gap-3 md:space-y-0">
            @forelse ($items as $i)
                <li class="rounded-card border border-line bg-white p-4" data-school="{{ $i['school_id'] }}" data-program="{{ $i['program_id'] }}" data-year="{{ $i['academic_year'] }}">
                    <p class="font-semibold">{{ $i['school'] }} · {{ $i['program'] }}</p>
                    <p class="text-muted">TA {{ $i['academic_year'] }} · {{ $i['latest_version'] ? 'Versi terbaru v'.$i['latest_version'] : 'Belum ada lampiran' }}</p>
                    <label class="mt-3 block text-[12px] font-medium text-muted" for="f{{ $loop->index }}">{{ $i['latest_version'] ? 'Unggah versi baru' : 'Unggah kurikulum' }}</label>
                    <input id="f{{ $loop->index }}" type="file" class="file dropzone block min-h-12 w-full rounded-card border border-dashed border-line bg-white p-2 text-[12px]">
                    <button type="button" class="send btn btn-primary mt-2 min-h-12 w-full">Kirim</button>
                    <div class="wait-bar mt-2 hidden" data-wait aria-hidden="true"></div>
                    @if (count($i['versions']) > 0)
                        <details class="mt-3"><summary class="flex min-h-12 cursor-pointer items-center justify-between py-3 font-medium">Riwayat versi</summary>
                            @foreach ($i['versions'] as $v)<p>v{{ $v['version'] }} · {{ $v['file_name'] }} · {{ \Carbon\Carbon::parse($v['uploaded_at'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</p>@endforeach
                        </details>
                    @endif
                </li>
            @empty
                <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum ada program yang Anda ampu.</li>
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
    })();
    </script>
</x-layouts.tentor>
