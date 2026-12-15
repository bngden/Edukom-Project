@php($tz = 'Asia/Jakarta')
<li>
    <a href="{{ route('kurir.tugas.show', $a) }}" class="card-lift flex min-h-20 flex-col gap-2 px-4 py-3">
        <span class="flex items-start justify-between gap-2">
            <span class="min-w-0">
                <span class="block text-[11px] leading-[14px] font-medium tracking-widest text-muted uppercase tabular-nums">{{ $a->number }} · {{ $a->kind->label() }}</span>
                <span class="mt-0.5 block text-[14px] leading-5 font-semibold">{{ $a->school->name }}</span>
            </span>
            <x-chip :tone="$a->status->tone()">{{ $a->status->label() }}</x-chip>
        </span>
        <span class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] leading-4 text-muted">
            <span class="flex items-center gap-1 tabular-nums"><x-icon name="schedule" class="size-4" />{{ $a->scheduled_at->timezone($tz)->translatedFormat('D, d M Y · H:i') }}</span>
            <span class="flex items-center gap-1 tabular-nums"><x-icon name="laptop_chromebook" class="size-4" />{{ $a->units_scanned }}/{{ $a->units_total }} unit dipindai</span>
        </span>
        @if ($a->schedule_changed_at)
            <span class="flex items-center gap-1.5 rounded-[8px] bg-warning-bg px-2.5 py-1.5 text-[12px] leading-4 font-semibold text-warning"><x-icon name="warning" class="size-4" />Jadwal berubah</span>
        @endif
    </a>
</li>
