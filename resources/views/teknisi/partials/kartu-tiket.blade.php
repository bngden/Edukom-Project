@props(['t'])
@php
    $tone = match ($t->status->value) { 'repaired' => 'success', 'unrepairable' => 'danger', 'unrepairable_proposed' => 'warning', 'in_progress' => 'info', default => 'neutral' };
    $pickup = \App\Domain\Repair\TechnicianTickets::awaitingPickup($t);
    $days = \App\Domain\Repair\TechnicianTickets::openDays($t);
@endphp
<a href="{{ route('teknisi.tiket.show', $t) }}" class="block rounded-card border border-line bg-white p-4 focus-visible:outline-2 focus-visible:outline-royal">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-semibold tabular-nums">{{ $t->device->asset_code }} <span class="text-muted">· {{ $t->number }}</span></p>
            <p class="text-caption text-muted">{{ $t->device->type?->name }} · {{ $t->device->locationLabel() }}</p>
        </div>
        <x-chip :tone="$tone">{{ $t->status->label() }}</x-chip>
    </div>
    <p class="mt-2 text-[14px] font-medium">{{ $t->report?->category?->name ?? 'Kerusakan' }}</p>
    <p class="mt-1 text-caption text-muted tabular-nums">Dibuka {{ $t->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }} · {{ $days }} hari</p>
    @if ($pickup)
        <p class="mt-2 text-caption font-medium text-warning">Perangkat masih di sekolah, menunggu dijemput Kurir.</p>
    @endif
</a>
