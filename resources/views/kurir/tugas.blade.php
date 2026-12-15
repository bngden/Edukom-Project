<x-layouts.lapangan title="Tugas" active="tugas" heading="Tugas distribusi">
    <div class="flex flex-col gap-4">
        <nav aria-label="Penyaring status tugas" role="tablist" class="grid grid-cols-4 gap-1 rounded-full border border-line bg-white p-1">
            @foreach ($tabs as $slug => $t)
                <a role="tab" href="{{ route('kurir.tugas', ['tab' => $slug]) }}" @if ($tab === $slug) aria-current="true" aria-selected="true" @endif
                    class="tab-pill inline-flex min-h-10 flex-col items-center justify-center rounded-full px-1 py-1 text-center leading-4 {{ $tab === $slug ? 'bg-royal text-[13px] font-semibold text-white' : 'text-[12px] font-medium text-muted hover:text-royal' }}">
                    <span>{{ $t['label'] }}</span>
                    <span class="text-[11px] tabular-nums {{ $tab === $slug ? 'opacity-90' : '' }}">{{ $counts[$slug] }}</span>
                </a>
            @endforeach
        </nav>

        @if ($assignments->isEmpty())
            <p class="rounded-card border border-line bg-white px-4 py-8 text-center text-muted">Belum ada tugas {{ \Illuminate\Support\Str::lower($tabs[$tab]['label']) }}.</p>
        @else
            <ul class="stagger divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
                @foreach ($assignments as $a)
                    @include('kurir.partials.kartu-tugas', ['a' => $a])
                @endforeach
            </ul>
            {{ $assignments->links() }}
        @endif

        <p class="flex items-start gap-2 text-[12px] leading-4 text-muted"><x-icon name="info" class="mt-px size-4 shrink-0" />Tugas tidak dapat ditolak lewat sistem. Berhalangan? Hubungi Admin untuk penggantian.</p>
        <a href="{{ route('kurir.riwayat') }}" class="inline-flex items-center gap-1 self-start text-[13px] font-medium text-royal hover:underline"><x-icon name="history" class="size-4" />Riwayat tugas selesai</a>
    </div>
</x-layouts.lapangan>
