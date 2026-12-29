@php use App\Support\Format; @endphp
<x-layouts.owner :title="'Unit '.$device->asset_code">
    <a href="{{ route('owner.aset') }}" class="inline-flex items-center gap-1 text-muted hover:text-ink"><x-icon name="chevron_left" class="size-4" /> Kembali ke daftar</a>
    <div class="mt-4 flex flex-wrap items-start gap-6">
        <div class="size-[120px] shrink-0 overflow-hidden [&>svg]:block [&>svg]:size-full rounded-card border border-line bg-white p-2" aria-label="Label QR {{ $device->asset_code }}">{!! $qr !!}</div>
        <div>
            <div class="flex flex-wrap items-center gap-3"><h2 class="text-[20px] leading-7 font-semibold">{{ $device->asset_code }}</h2><x-chip :tone="$device->status->tone()">{{ $device->status->label() }}</x-chip></div>
            <p class="text-muted">{{ $device->type?->name }} · {{ collect([$device->brand, $device->model_name])->filter()->implode(' ') }}</p>
            <p>Lokasi: <strong>{{ $device->locationLabel() }}</strong> · Kondisi: {{ $device->condition?->label() ?? '—' }}</p>
            <p class="text-caption text-muted">Nomor seri {{ $device->serial_number ?? '—' }}@if ($device->acquired_on) · diperoleh {{ $device->acquired_on->translatedFormat('j M Y') }}@endif</p>
        </div>
    </div>

    <h3 class="mt-8 font-semibold">Riwayat pergerakan</h3>
    <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
        @forelse ($moves as $m)
            <li class="px-5 py-3">
                <p class="font-medium">{{ $m->assignment->kind->label() }} · {{ $m->assignment->school?->name }} · {{ $m->assignment->courier?->name ?? 'Kurir belum ditetapkan' }}</p>
                <p class="text-caption text-muted">{{ $m->scanned_at ? 'Dipindai '.Format::dateTime($m->scanned_at) : 'Belum dipindai' }} · Lokasi: {{ $m->location_ok === null ? '—' : ($m->location_ok ? 'sesuai' : 'tidak sesuai') }}@if ($m->check_note) · {{ $m->check_note }}@endif</p>
            </li>
        @empty
            <li class="px-5 py-6 text-center text-muted">Belum ada pengantaran atau penjemputan.</li>
        @endforelse
    </ul>

    <h3 class="mt-8 font-semibold">Laporan kendala</h3>
    <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
        @forelse ($reports as $r)
            <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3"><span>{{ $r->number }} · {{ $r->category?->name }} · {{ Format::dateTime($r->reported_at) }}<span class="block text-caption text-muted">{{ $r->description }}</span></span><x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip></li>
        @empty
            <li class="px-5 py-6 text-center text-muted">Tidak ada laporan kendala.</li>
        @endforelse
    </ul>

    <h3 class="mt-8 font-semibold">Riwayat perbaikan</h3>
    <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
        @forelse ($tickets as $t)
            <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3"><span>{{ $t->number }}@if ($t->technician_note)<span class="block text-caption text-muted">{{ $t->technician_note }}</span>@endif</span><x-chip>{{ $t->status->label() }}</x-chip></li>
        @empty
            <li class="px-5 py-6 text-center text-muted">Tidak ada tiket perbaikan. Biaya perbaikan belum dicatat oleh sistem.</li>
        @endforelse
    </ul>
</x-layouts.owner>
