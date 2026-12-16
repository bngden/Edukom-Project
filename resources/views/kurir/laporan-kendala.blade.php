<x-layouts.lapangan title="Laporkan Kendala" active="beranda" heading="Laporkan kendala">
    <div class="flex flex-col gap-4" data-queue-list>
        <a href="{{ route('kurir.laporan.baru') }}" class="btn btn-primary min-h-12 w-full justify-center"><x-icon name="build" class="size-5" />Buat laporan baru</a>

        <section data-pending-box hidden aria-labelledby="menunggu" class="flex flex-col gap-2 rounded-card border border-warning bg-warning-bg p-4">
            <h2 id="menunggu" class="text-[14px] font-extrabold text-warning">Menunggu dikirim (<span data-pending-count>0</span>)</h2>
            <p class="text-caption text-warning">Laporan ini tersimpan di ponsel dan dikirim otomatis saat sinyal kembali.</p>
            <ul data-pending-items class="flex flex-col gap-1"></ul>
            <button type="button" data-flush class="btn btn-secondary min-h-11 justify-center">Kirim sekarang</button>
        </section>

        <section aria-labelledby="saya" class="flex flex-col gap-3">
            <h2 id="saya" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Laporan saya</h2>
            @forelse ($reports as $r)
                <article class="rounded-card border border-line bg-white p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold tabular-nums">{{ $r->device->asset_code }} <span class="text-muted">· {{ $r->number }}</span></p>
                            <p class="text-caption text-muted">{{ $r->device->type?->name }}{{ $r->school ? ' · '.$r->school->name : '' }}</p>
                        </div>
                        <x-chip :tone="match ($r->status->value) { 'confirmed' => 'warning', 'rejected' => 'danger', 'closed' => 'success', default => 'neutral' }">{{ $r->status->label() }}</x-chip>
                    </div>
                    <p class="mt-2 text-[14px]"><span class="font-medium">{{ $r->category?->name }}</span> — {{ \Illuminate\Support\Str::limit($r->description, 140) }}</p>
                    @if ($r->decision_note)<p class="mt-1 text-caption text-muted">Catatan Admin: {{ $r->decision_note }}</p>@endif
                    <p class="mt-1 text-caption text-muted tabular-nums">{{ $r->reported_at->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }}</p>
                </article>
            @empty
                <p class="rounded-card border border-line bg-white px-4 py-4 text-muted">Belum ada laporan.</p>
            @endforelse
        </section>
    </div>
    @include('kurir.partials.antrean-laporan', ['csrf' => csrf_token(), 'sendUrl' => route('kurir.laporan.kirim')])
</x-layouts.lapangan>
