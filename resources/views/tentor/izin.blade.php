<x-layouts.tentor title="Izin" active="izin">
    <h1 class="text-[20px] leading-7 font-semibold">Izin tidak mengajar</h1>
    <div id="izin" data-csrf="{{ csrf_token() }}" data-now="{{ $serverNow }}" data-deadlines='@json($deadlines)'>
        <div id="notice" role="status" aria-live="polite" class="mt-3 hidden rounded-card border border-line bg-white p-4"></div>
        <div id="errors" role="alert" class="mt-3 hidden rounded-card border border-line bg-danger-bg p-4 text-danger"></div>

        <a href="{{ route('tentor.permintaan-pengganti') }}" class="mt-4 flex min-h-12 items-center justify-center rounded-card border border-line bg-white font-medium">Permintaan menjadi pengganti</a>

        <a href="{{ route('tentor.izin.riwayat') }}" class="mt-2 flex min-h-12 items-center justify-center rounded-card border border-line bg-white font-medium">Riwayat izin dan penggantian</a>

        <section class="mt-4">
            <h2 class="font-semibold">Ajukan izin</h2>
            <p class="text-muted">Pilih Pertemuan yang belum dimulai. Penugasan Anda tidak berubah sampai Admin menyetujui.</p>
            <form id="form" class="mt-3 space-y-4" enctype="multipart/form-data">
                <fieldset>
                    <legend class="font-semibold">Pertemuan</legend>
                    @forelse ($meetings as $m)
                        <label class="mt-2 flex min-h-12 items-start gap-3 rounded-card border border-line bg-white p-3">
                            <input type="checkbox" name="meeting" value="{{ $m->id }}" class="mt-1 size-5">
                            <span><span class="block font-medium">{{ $m->date->translatedFormat('D, d M Y') }} · {{ substr($m->starts_at, 0, 5) }}–{{ substr($m->ends_at, 0, 5) }}</span><span class="text-muted">{{ $m->school->name }}</span></span>
                        </label>
                    @empty
                        <p class="mt-2 text-muted">Tidak ada Pertemuan yang dapat diajukan izin.</p>
                    @endforelse
                </fieldset>
                <p id="urgent-note" class="hidden rounded-card border border-line bg-warning-bg p-3">Batas izin terencana sudah lewat. Pengajuan ini akan diteruskan sebagai <strong>izin mendesak (Mendadak)</strong>.</p>
                <div><label for="type" class="font-semibold">Alasan</label>
                    <select id="type" class="mt-1 block min-h-12 w-full rounded-card border border-line bg-white px-3 text-[16px]"><option value="other">Lainnya</option><option value="sick">Sakit</option></select></div>
                <div><label for="reason" class="font-semibold">Keterangan</label>
                    <textarea id="reason" rows="4" maxlength="2000" class="mt-1 block w-full rounded-card border border-line p-3 text-[16px]"></textarea></div>
                <div><label for="attachment" id="att-label" class="font-semibold">Bukti (opsional)</label>
                    <input id="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block min-h-12 w-full">
                    <p id="att-hint" class="hidden text-caption text-muted">Surat keterangan dokter wajib untuk izin sakit mendesak. Hanya Admin dan Owner yang dapat melihatnya.</p></div>
                <button class="btn btn-primary min-h-12 w-full">Kirim pengajuan</button>
            </form>
        </section>

        <section class="mt-8">
            <h2 class="font-semibold">Pengajuan saya</h2>
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @forelse ($leaves as $l)
                    <li class="px-4 py-3" data-id="{{ $l['id'] }}">
                        <p class="font-medium">{{ $l['kind_label'] }} · <strong>{{ $l['status_label'] }}</strong></p>
                        <p class="text-muted">{{ $l['reason'] }}</p>
                        <ul class="mt-1">
                            @foreach ($l['cases'] as $c)<li>{{ \Carbon\Carbon::parse($c['date'])->format('d/m/Y') }} {{ $c['time'] }} · {{ $c['school'] }} — {{ $c['status_label'] }}</li>@endforeach
                        </ul>
                        @if ($l['decision_note'])<p class="whitespace-pre-line">Catatan Admin: {{ $l['decision_note'] }}</p>@endif
                        @if ($l['status'] === 'pending')<a href="{{ route('tentor.izin.calon', $l['id']) }}" class="mt-2 inline-flex min-h-12 w-full items-center justify-center rounded-card border border-line font-medium">Pilih calon pengganti</a>@endif
                        @if ($l['can_withdraw'])<button type="button" class="withdraw btn mt-2 min-h-12 w-full border border-line">Tarik pengajuan</button>@endif
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-muted">Belum ada pengajuan izin.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <script>
    (() => {
        const root = document.getElementById('izin'), csrf = root.dataset.csrf, $ = (i) => document.getElementById(i);
        const deadlines = JSON.parse(root.dataset.deadlines || '{}'), skew = new Date(root.dataset.now).getTime() - Date.now();
        const hdr = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        const show = (el, msg) => { el.textContent = msg; el.classList.remove('hidden'); el.scrollIntoView({ block: 'center' }); };
        const err = (j) => Object.values(j.errors || {}).flat()[0] || j.message || 'Permintaan belum dapat diproses.';
        const boxes = [...document.querySelectorAll('input[name=meeting]')];
        // Hanya petunjuk tampilan; jenis izin ditetapkan server dengan jam server.
        function refresh() {
            const now = Date.now() + skew;
            const urgent = boxes.some(b => b.checked && deadlines[b.value] && now > new Date(deadlines[b.value]).getTime());
            $('urgent-note').classList.toggle('hidden', !urgent);
            const sick = $('type').value === 'sick';
            $('att-hint').classList.toggle('hidden', !(urgent && sick));
            $('att-label').textContent = urgent && sick ? 'Surat keterangan dokter (wajib)' : 'Bukti (opsional)';
        }
        boxes.forEach(b => b.addEventListener('change', refresh)); $('type').addEventListener('change', refresh);
        async function call(url, opts, okMsg) {
            $('errors').classList.add('hidden');
            try {
                const r = await fetch(url, { credentials: 'same-origin', headers: hdr, ...opts }); const j = await r.json().catch(() => ({}));
                if (!r.ok) { show($('errors'), err(j)); return; }
                show($('notice'), okMsg); setTimeout(() => location.reload(), 900);
            } catch (e) { show($('errors'), 'Tidak ada sinyal. Coba lagi saat tersambung.'); }
        }
        $('form').addEventListener('submit', (e) => {
            e.preventDefault(); const fd = new FormData();
            boxes.filter(b => b.checked).forEach(b => fd.append('meeting_ids[]', b.value));
            fd.append('reason', $('reason').value); fd.append('reason_type', $('type').value);
            if ($('attachment').files[0]) fd.append('attachment', $('attachment').files[0]);
            call('/api/v1/tentor/leave-requests', { method: 'POST', body: fd }, 'Pengajuan terkirim.');
        });
        document.querySelectorAll('.withdraw').forEach(b => b.addEventListener('click', () => { if (confirm('Tarik pengajuan ini? Calon pengganti yang sudah diminta akan diberi tahu.')) call('/api/v1/tentor/leave-requests/' + b.closest('li').dataset.id + '/withdraw', { method: 'POST' }, 'Pengajuan ditarik.'); }));
    })();
    </script>
</x-layouts.tentor>
