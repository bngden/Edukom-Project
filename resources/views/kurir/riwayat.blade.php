<x-layouts.lapangan title="Riwayat Tugas" active="tugas" heading="Riwayat tugas selesai">
    <div class="flex flex-col gap-4">
        @if ($assignments->isEmpty())
            <p class="rounded-card border border-line bg-white px-4 py-8 text-center text-muted">Belum ada tugas yang selesai.</p>
        @else
            <ul class="stagger divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
                @foreach ($assignments as $a)
                    <li>
                        <a href="{{ route('kurir.tugas.show', $a) }}" class="card-lift flex min-h-20 flex-col gap-1.5 px-4 py-3">
                            <span class="block text-[11px] leading-[14px] font-medium tracking-widest text-muted uppercase tabular-nums">{{ $a->number }} · {{ $a->kind->label() }}</span>
                            <span class="text-[14px] leading-5 font-semibold">{{ $a->school->name }}</span>
                            <span class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] leading-4 text-muted tabular-nums">
                                <span>{{ $a->units_scanned }} unit diserahterimakan</span>
                                <span>Selesai {{ $a->completed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }}</span>
                                @if ($a->last_scanned_at)<span>Serah terima terakhir {{ \Illuminate\Support\Carbon::parse($a->last_scanned_at, 'UTC')->timezone('Asia/Jakarta')->format('H:i') }}</span>@endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            {{ $assignments->links() }}
        @endif
        <a href="{{ route('kurir.tugas') }}" class="inline-flex items-center gap-1 self-start text-[13px] font-medium text-royal hover:underline"><x-icon name="chevron_left" class="size-4" />Kembali ke tugas</a>
    </div>
</x-layouts.lapangan>
