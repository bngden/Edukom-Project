@php
    $d = $t->device;
    $r = $t->report;
    $tone = match ($t->status->value) { 'repaired' => 'success', 'unrepairable' => 'danger', 'unrepairable_proposed' => 'warning', 'in_progress' => 'info', default => 'neutral' };
    $fmt = fn ($x) => $x?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i');
@endphp
<x-layouts.lapangan :title="'Tiket '.$t->number" active="tiket" heading="Rincian tiket">
    <div class="flex flex-col gap-4">
        <a href="{{ route('teknisi.tiket') }}" class="inline-flex items-center gap-1 self-start text-[13px] font-medium text-royal hover:underline"><x-icon name="chevron_left" class="size-4" />Daftar tiket</a>

        <section class="rounded-card border border-line bg-white p-4">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-extrabold tabular-nums">{{ $t->number }}</p>
                    <p class="text-caption text-muted">Dibuka {{ $fmt($t->created_at) }}</p>
                </div>
                <x-chip :tone="$tone">{{ $t->status->label() }}</x-chip>
            </div>
            @if ($awaitingPickup)
                <p role="status" class="mt-3 rounded-[8px] bg-warning-bg px-3 py-2 text-caption font-medium text-warning">Perangkat masih di {{ $d->locationLabel() }}, menunggu dijemput Kurir.</p>
            @endif
        </section>

        <section aria-labelledby="perangkat" class="rounded-card border border-line bg-white p-4">
            <h2 id="perangkat" class="text-[14px] font-extrabold">Perangkat</h2>
            <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-[14px]">
                <dt class="text-muted">Kode aset</dt><dd class="tabular-nums">{{ $d->asset_code }}</dd>
                <dt class="text-muted">Jenis</dt><dd>{{ $d->type?->name }}</dd>
                <dt class="text-muted">Merek / model</dt><dd>{{ $d->brand }} {{ $d->model_name }}</dd>
                <dt class="text-muted">No. seri</dt><dd class="break-all">{{ $d->serial_number }}</dd>
                <dt class="text-muted">Lokasi</dt><dd>{{ $d->locationLabel() }}</dd>
            </dl>
        </section>

        <section aria-labelledby="laporan" class="rounded-card border border-line bg-white p-4">
            <h2 id="laporan" class="text-[14px] font-extrabold">Laporan kerusakan</h2>
            @if ($r)
                <p class="mt-2 text-[14px] font-medium">{{ $r->category?->name }}</p>
                <p class="mt-1 whitespace-pre-line text-[14px]">{{ $r->description }}</p>
                <p class="mt-2 text-caption text-muted">{{ $r->number }} · dilaporkan {{ $fmt($r->reported_at) }}@if ($r->reporter) oleh {{ $r->reporter->name }} ({{ $r->reporter->role->label() }})@endif</p>
                @if ($hasPhoto)
                    <a href="{{ route('teknisi.tiket.foto', $t) }}" target="_blank" rel="noopener" class="mt-3 block"><img src="{{ route('teknisi.tiket.foto', $t) }}" alt="Foto kerusakan perangkat {{ $d->asset_code }}" loading="lazy" class="max-h-72 w-full rounded-[8px] border border-line object-contain"></a>
                @else
                    <p class="mt-2 text-caption text-muted">Tidak ada foto.</p>
                @endif
            @endif
            @if ($t->technician_note)
                <p class="mt-3 text-caption text-muted">Catatan Teknisi</p>
                <p class="whitespace-pre-line text-[14px]">{{ $t->technician_note }}</p>
            @endif
        </section>

        <section aria-labelledby="riwayat" class="rounded-card border border-line bg-white p-4">
            <h2 id="riwayat" class="text-[14px] font-extrabold">Riwayat status</h2>
            <ol class="mt-2 flex flex-col gap-2">
                @foreach ($timeline as $row)
                    <li class="border-l-2 border-line pl-3 text-[14px]">
                        <p class="font-medium">{{ $row['title'] }}</p>
                        <p class="text-caption text-muted tabular-nums">{{ $fmt($row['at']) }}</p>
                        @if ($row['by'])<p class="text-caption text-muted">{{ $row['by'] }}</p>@endif
                        @if ($row['note'])<p class="text-caption">{{ $row['note'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>

        <section aria-labelledby="sebelumnya" class="rounded-card border border-line bg-white p-4">
            <h2 id="sebelumnya" class="text-[14px] font-extrabold">Perbaikan sebelumnya pada perangkat ini</h2>
            <ul class="mt-2 flex flex-col gap-2">
                @forelse ($previous as $p)
                    <li class="text-[14px]">
                        <p class="font-medium tabular-nums">{{ $p->number }} · {{ $p->status->label() }}</p>
                        <p class="text-caption text-muted">{{ $p->report?->category?->name }} · {{ $fmt($p->created_at) }}</p>
                        @if ($p->technician_note)<p class="text-caption">{{ $p->technician_note }}</p>@endif
                    </li>
                @empty
                    <li class="text-muted">Belum ada perbaikan sebelumnya.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.lapangan>
