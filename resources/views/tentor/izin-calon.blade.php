<x-layouts.tentor title="Calon pengganti" active="izin" heading="Pilih Calon Pengganti" :eyebrow="now()->translatedFormat('l, j M Y')">
    <span class="sr-only">Pilih calon pengganti</span>
    <a href="{{ route('tentor.izin') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Izin</a>
    <div id="calon" data-csrf="{{ csrf_token() }}" data-leave="{{ $leave['id'] }}" class="flex flex-col gap-4">
        <section class="flex flex-col gap-2 rounded-card border border-royal bg-royal-50 p-3 md:p-4">
            <div class="flex items-center justify-between gap-2">
                <span class="rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium text-white tabular-nums {{ $leave['is_urgent'] ? 'bg-jingga' : 'bg-royal' }}">{{ $leave['kind_label'] }} · {{ count($leave['cases']) }} Pertemuan</span>
                @if (! empty($leave['cases'][0]['date']))<span class="text-[11px] leading-[14px] font-medium text-royal tabular-nums">{{ \Carbon\Carbon::parse($leave['cases'][0]['date'])->translatedFormat('j M Y') }}</span>@endif
            </div>
            <p class="text-[12px] leading-4 text-pretty">{{ $leave['is_urgent'] ? 'Izin mendesak: permintaan dapat dikirim ke beberapa calon sekaligus; calon pertama yang menerima dipakai.' : 'Izin terencana: satu calon pada satu waktu.' }} Admin yang akan mengesahkan.</p>
        </section>
        <div id="notice" role="status" aria-live="polite" class="hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        @if ($requests)
            <section class="overflow-hidden rounded-card border border-line bg-white">
                <div class="flex items-center justify-between border-b border-line px-4 py-3"><h2 class="flex items-center gap-2 text-[16px] leading-[22px] font-semibold"><span class="size-1.5 rounded-[2px] bg-jingga" aria-hidden="true"></span>Permintaan Terkirim</h2><span class="text-[11px] font-medium text-muted tabular-nums">{{ count($requests) }} calon</span></div>
                <ul class="divide-y divide-line">
                    @foreach ($requests as $r)
                        @php($rs = strtolower($r['status_label']))
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="flex min-w-0 flex-col gap-0.5"><span class="truncate text-[14px] leading-5 font-semibold">{{ $r['candidate'] }}</span><span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ \Carbon\Carbon::parse($r['date'])->format('d/m/Y') }}</span></div>
                            <strong class="shrink-0 rounded-[2px] px-2 py-0.5 text-[11px] leading-[14px] font-medium {{ str_contains($rs, 'tolak') ? 'bg-[#fee2e2]' : (str_contains($rs, 'terima') || str_contains($rs, 'sah') || str_contains($rs, 'setuju') ? 'bg-[#e8f7f0] text-[#156e44]' : 'bg-jingga-50 text-[#b45309]') }}">{{ $r['status_label'] }}</strong>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="flex flex-col gap-3">
            <div class="flex items-center justify-between"><h2 class="flex items-center gap-2 text-[18px] leading-6 font-extrabold tracking-tight"><span class="size-2 shrink-0 rounded-[2px] bg-royal" aria-hidden="true"></span>Daftar Calon Pengganti</h2><span class="text-[11px] font-medium text-muted tabular-nums">{{ count($candidates) }} tentor</span></div>
            <ul class="stagger grid gap-3 md:grid-cols-2">
                @forelse ($candidates as $c)
                    <li class="flex flex-col gap-3 rounded-card border border-line bg-white p-4">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-royal text-[14px] font-semibold text-white" aria-hidden="true">{{ collect(preg_split('/\s+/', trim(preg_replace('/^Kak\s+/i', '', $c['name']))))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
                                <div class="flex min-w-0 flex-col gap-0.5"><h3 class="truncate text-[16px] leading-[22px] font-semibold">{{ $c['name'] }}</h3><span class="text-[11px] leading-[14px] font-medium text-[#156e44]">{{ $c['availability'] }}</span></div>
                            </div>
                            @if ($c['distance_km'] !== null)<span class="inline-flex shrink-0 items-center gap-1 rounded-full border border-line bg-surface px-2.5 py-0.5 text-[11px] leading-[14px] font-medium text-muted tabular-nums"><x-icon name="pin_drop" class="size-3.5 text-royal" />± {{ number_format($c['distance_km'], 1, ',', '.') }} km</span>@endif
                        </div>
                        @foreach ($c['warnings'] as $w)<p class="flex items-start gap-1.5 rounded-[12px] bg-jingga-50 px-3 py-1.5 text-[12px] leading-4 text-warning"><x-icon name="warning" class="mt-0.5 size-4 shrink-0 text-[#b45309]" />{{ $w }}</p>@endforeach
                        @if ($c['already_requested'])<button type="button" disabled class="inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center gap-1 rounded-full border border-line bg-surface text-[12px] leading-4 font-medium text-muted"><x-icon name="check" class="size-4" />Sudah Diminta</button>
                        @elseif ($c['selectable'])<button type="button" class="ask inline-flex min-h-11 w-full items-center justify-center rounded-full bg-royal px-4 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]" data-id="{{ $c['id'] }}">Minta Kesediaan</button>@endif
                    </li>
                @empty
                    <li class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted md:col-span-2">Belum ada calon yang cocok.</li>
                @endforelse
            </ul>
        </section>

        <section class="flex flex-col gap-3 rounded-card border border-dashed border-line bg-white p-4">
            <div class="flex flex-col gap-1"><h2 class="text-[16px] leading-[22px] font-semibold">Tidak Menemukan Pengganti?</h2>
                <p class="text-[12px] leading-4 text-muted text-pretty">Tandai bila tidak ada calon yang cocok agar Admin menindaklanjuti.</p></div>
            <textarea id="note" rows="2" maxlength="1000" placeholder="Catatan tambahan untuk Admin (opsional)..." class="field block text-base" aria-label="Catatan"></textarea>
            <button type="button" id="none" class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-jingga bg-white px-4 text-[14px] leading-5 font-semibold text-[#b45309] transition-all duration-150 hover:bg-jingga-50 active:scale-[0.97]">Tandai Tanpa Pengganti</button>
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
