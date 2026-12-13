<x-layouts.tentor title="Kurikulum sekolah" active="akun">
    <a href="{{ route('tentor.akun') }}" class="inline-flex min-h-12 items-center underline">← Akun</a>
    <h1 class="text-[20px] leading-7 font-semibold">Lampiran kurikulum sekolah</h1>
    <p class="text-muted">Acuan pembelajaran per sekolah dan program. Bukan kewajiban dokumen dan tidak memengaruhi kelengkapan administrasi.</p>
    <div id="cur" data-csrf="{{ csrf_token() }}">
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>
        <ul class="mt-4 space-y-3">
            @forelse ($items as $i)
                <li class="rounded-card border border-line bg-white p-4" data-school="{{ $i['school_id'] }}" data-program="{{ $i['program_id'] }}" data-year="{{ $i['academic_year'] }}">
                    <p class="font-semibold">{{ $i['school'] }} · {{ $i['program'] }}</p>
                    <p class="text-muted">TA {{ $i['academic_year'] }} · {{ $i['latest_version'] ? 'Versi terbaru v'.$i['latest_version'] : 'Belum ada lampiran' }}</p>
                    <label class="mt-3 block font-medium" for="f{{ $loop->index }}">{{ $i['latest_version'] ? 'Unggah versi baru' : 'Unggah kurikulum' }}</label>
                    <input id="f{{ $loop->index }}" type="file" class="file block min-h-12 w-full">
                    <button type="button" class="send btn btn-primary mt-2 min-h-12 w-full">Kirim</button>
                    @if (count($i['versions']) > 0)
                        <details class="mt-3"><summary class="min-h-12 cursor-pointer py-3">Riwayat versi</summary>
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
            const fd = new FormData(); fd.append('file', f); fd.append('school_id', li.dataset.school); fd.append('program_id', li.dataset.program); fd.append('academic_year', li.dataset.year); b.disabled = true;
            try {
                const r = await fetch('/api/v1/tentor/curriculum-attachments', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) { show($('errors'), Object.values(j.errors || {}).flat()[0] || j.message || 'Berkas belum dapat dikirim.'); b.disabled = false; return; }
                show($('notice'), 'Kurikulum tersimpan sebagai versi baru.'); setTimeout(() => location.reload(), 900);
            } catch (e) { show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); b.disabled = false; }
        }));
    })();
    </script>
</x-layouts.tentor>
