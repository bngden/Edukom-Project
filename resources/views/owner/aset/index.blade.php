@php use App\Support\Format; @endphp
<x-layouts.owner title="Aset & Perangkat">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-muted">Data diambil {{ Format::dateTime($s['fetched_at']) }}. {{ $s['total'] }} unit terdaftar. Owner hanya melihat dan mengekspor.</p>
        <a href="{{ route('owner.pengadaan') }}" class="link">Pengadaan aset</a>
    </div>

    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('owner.aset.find') }}" id="cari" class="mt-4 flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Kode aset</span><input type="text" name="code" id="code" class="field" autocomplete="off" placeholder="mis. EDK-0001"></label>
        <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas">Buka profil unit</button>
        <button type="button" id="scan" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas hidden"><x-icon name="center_focus_strong" class="size-4" /> Pindai QR</button>
    </form>
    <video id="video" class="mt-3 hidden w-full max-w-sm rounded-card" playsinline muted></video>

    <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($s['by_status'] as $st)
            <div class="rounded-card border border-line bg-white px-4 py-3"><dt class="text-caption text-muted">{{ $st['label'] }}</dt><dd class="text-[22px] leading-8 font-semibold">{{ $st['count'] }}</dd></div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-6 md:grid-cols-2">
        <section><h3 class="font-semibold">Per jenis</h3>
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">@forelse ($s['by_type'] as $name => $n)<li class="flex justify-between px-5 py-2.5"><span>{{ $name }}</span><span class="font-medium">{{ $n }}</span></li>@empty<li class="px-5 py-4 text-muted">Belum ada perangkat.</li>@endforelse</ul></section>
        <section><h3 class="font-semibold">Per lokasi</h3>
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">@forelse ($s['by_location'] as $name => $n)<li class="flex justify-between px-5 py-2.5"><span>{{ $name }}</span><span class="font-medium">{{ $n }}</span></li>@empty<li class="px-5 py-4 text-muted">Belum ada perangkat.</li>@endforelse</ul></section>
    </div>

    <h3 class="mt-8 font-semibold">Kendala dan perbaikan</h3>
    <p class="mt-1 text-muted">{{ $s['open_reports'] }} laporan kendala menunggu verifikasi · {{ $s['open_tickets'] }} tiket perbaikan belum selesai. Biaya perbaikan belum dicatat oleh sistem.</p>
    @if ($s['repairs']->isNotEmpty())
        <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
            @foreach ($s['repairs'] as $t)
                <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3"><a class="link" href="{{ route('owner.aset.unit', $t->device_id) }}">{{ $t->number }} · {{ $t->device?->asset_code }} · {{ $t->device?->type?->name }}</a><x-admin.status tone="warning" strong class="text-[14px]">{{ $t->status->label() }}</x-admin.status></li>
            @endforeach
        </ul>
    @endif

    <h3 class="mt-8 font-semibold">Ringkasan pengadaan</h3>
    <p class="mt-1 text-muted">{{ $s['procurement']['submitted'] }} pengajuan menunggu keputusan · {{ $s['procurement']['incomplete'] }} pengajuan disetujui belum diterima lengkap · total perkiraan anggaran disetujui {{ Format::rupiah($s['procurement']['budget']) }}</p>

    <h3 class="mt-8 font-semibold">Daftar unit</h3>
    <form method="GET" action="{{ route('owner.aset') }}" class="mt-3 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Cari</span><input type="search" name="search" value="{{ $filters['search'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Jenis</span><select name="device_type_id" class="field"><option value="">Semua</option>@foreach ($types as $t)<option value="{{ $t['id'] ?? $t->id }}" @selected((int) $filters['device_type_id'] === (int) ($t['id'] ?? $t->id))>{{ $t['name'] ?? $t->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span><select name="status" class="field"><option value="">Semua</option>@foreach ($statuses as $st)<option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Lokasi</span><select name="location" class="field"><option value="">Semua</option><option value="office" @selected($filters['location'] === 'office')>Kantor Edukom</option>@foreach ($schools as $sc)<option value="{{ $sc->id }}" @selected((string) $filters['location'] === (string) $sc->id)>{{ $sc->name }}</option>@endforeach</select></label>
        <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas">Saring</button>
        <a href="{{ route('owner.aset.export', array_filter($filters)) }}" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas">Ekspor CSV</a>
    </form>
    @if ($devices->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-5 py-8 text-center text-muted">Tidak ada unit pada penyaring ini.</p>
    @else
        <x-admin.table :heads="['Kode aset', 'Perangkat', 'Nomor seri', 'Lokasi', 'Kondisi', 'Status']" class="mt-4">
            @foreach ($devices as $d)
                <tr class="align-middle">
                    <x-admin.td label="Kode aset" strong class="tabular-nums"><a href="{{ route('owner.aset.unit', $d) }}" class="link">{{ $d->asset_code }}</a></x-admin.td>
                    <x-admin.td label="Perangkat">{{ $d->type?->name }}, {{ collect([$d->brand, $d->model_name])->filter()->implode(' ') }}</x-admin.td>
                    <x-admin.td label="Nomor seri" class="tabular-nums">SN {{ $d->serial_number }}</x-admin.td>
                    <x-admin.td label="Lokasi">{{ $d->locationLabel() }}</x-admin.td>
                    <x-admin.td label="Kondisi">{{ $d->condition->label() }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$d->status->tone()" strong>{{ $d->status->label() }}</x-admin.status></x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
    <div class="mt-3">{{ $devices->links() }}</div>

    <script>
        (() => {
            const $ = (i) => document.getElementById(i);
            if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) return;
            $('scan').classList.remove('hidden');
            $('scan').addEventListener('click', async () => {
                const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).catch(() => null);
                if (!stream) { alert('Kamera tidak dapat dibuka. Ketik kode aset.'); return; }
                const v = $('video'); v.srcObject = stream; v.classList.remove('hidden'); await v.play();
                const det = new BarcodeDetector({ formats: ['qr_code'] });
                const tick = async () => {
                    const codes = await det.detect(v).catch(() => []);
                    if (codes.length) { stream.getTracks().forEach(t => t.stop()); v.classList.add('hidden'); $('code').value = codes[0].rawValue; $('cari').submit(); return; }
                    requestAnimationFrame(tick);
                };
                tick();
            });
        })();
    </script>
</x-layouts.owner>
