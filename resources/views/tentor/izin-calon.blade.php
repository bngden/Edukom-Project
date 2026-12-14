<x-layouts.tentor title="Calon pengganti" active="izin" heading="Pilih calon pengganti">
    <a href="{{ route('tentor.izin') }}" class="group inline-flex min-h-12 items-center gap-1 font-medium text-royal"><x-icon name="chevron_left" class="size-5 transition-transform duration-200 group-hover:-translate-x-1" />Izin</a>
    <p class="rounded-card border border-line bg-royal-50 p-3 text-muted">{{ $leave['kind_label'] }} · {{ count($leave['cases']) }} Pertemuan.
        {{ $leave['is_urgent'] ? 'Izin mendesak: permintaan dapat dikirim ke beberapa calon sekaligus; calon pertama yang menerima dipakai.' : 'Izin terencana: satu calon pada satu waktu.' }}
        Admin yang akan mengesahkan.</p>
    <div id="calon" data-csrf="{{ csrf_token() }}" data-leave="{{ $leave['id'] }}">
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        @if ($requests)
            <h2 class="mt-6 flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Permintaan terkirim</h2>
            <ul class="stagger mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($requests as $r)<li class="px-4 py-3">{{ $r['candidate'] }} · {{ \Carbon\Carbon::parse($r['date'])->format('d/m/Y') }} — <strong>{{ $r['status_label'] }}</strong></li>@endforeach
            </ul>
        @endif

        <h2 class="mt-6 flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Calon</h2>
        <ul class="stagger mt-2 divide-y divide-line rounded-card border border-line bg-white">
            @forelse ($candidates as $c)
                <li class="px-4 py-3">
                    <p class="font-semibold">{{ $c['name'] }}</p>
                    <p class="text-muted">{{ $c['availability'] }}@if ($c['distance_km'] !== null) · ± {{ number_format($c['distance_km'], 1, ',', '.') }} km @endif</p>
                    @foreach ($c['warnings'] as $w)<p class="text-warning">⚠ {{ $w }}</p>@endforeach
                    @if ($c['already_requested'])<p class="text-muted">Sudah diminta.</p>
                    @elseif ($c['selectable'])<button type="button" class="ask btn btn-primary mt-2 min-h-12 w-full" data-id="{{ $c['id'] }}">Minta kesediaan</button>@endif
                </li>
            @empty
                <li class="px-4 py-6 text-center text-muted">Belum ada calon yang cocok.</li>
            @endforelse
        </ul>

        <section class="mt-8">
            <h2 class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Tidak ada pengganti</h2>
            <p class="text-muted">Tandai bila Anda tidak menemukan pengganti. Admin akan menindaklanjuti.</p>
            <textarea id="note" rows="2" maxlength="1000" class="field mt-2 block text-base" aria-label="Catatan"></textarea>
            <button type="button" id="none" class="btn btn-secondary mt-2 min-h-12 w-full">Tandai tanpa pengganti</button>
        </section>
    </div>
    <script>
    (() => {
        const root = document.getElementById('calon'), $ = (i) => document.getElementById(i), base = '/api/v1/tentor/leave-requests/' + root.dataset.leave;
        const hdr = { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const show = (el, m) => { el.textContent = m; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        async function post(path, body, ok, btn, busyText) {
            $('errors').classList.add('hidden');
            const restore = window.edukomBusy(btn, busyText || 'Mengirim…');
            try {
                const r = await fetch(base + path, { method: 'POST', credentials: 'same-origin', headers: hdr, body: JSON.stringify(body) }); const j = await r.json().catch(() => ({}));
                if (!r.ok) { restore(); show($('errors'), Object.values(j.errors || {}).flat()[0] || j.message || 'Permintaan belum dapat diproses.'); return; }
                show($('notice'), ok); setTimeout(() => location.reload(), 900);
            } catch (e) { restore(); show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); }
        }
        document.querySelectorAll('.ask').forEach(b => b.addEventListener('click', () => post('/substitute-requests', { candidate_tutor_id: Number(b.dataset.id) }, 'Permintaan terkirim.', b, 'Mengirim…')));
        $('none').addEventListener('click', () => { if (confirm('Tandai tanpa pengganti?')) post('/no-substitute', { note: $('note').value }, 'Ditandai tanpa pengganti.', $('none'), 'Memproses…'); });
    })();
    </script>
</x-layouts.tentor>
