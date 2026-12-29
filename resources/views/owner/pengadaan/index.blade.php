@php
    use App\Enums\ProcurementStatus;
    use App\Support\Format;

    $tabs = ['' => 'Semua', 'submitted' => 'Menunggu keputusan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
@endphp
<x-layouts.owner title="Pengadaan Aset">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('owner.pengadaan') }}">
            <div role="radiogroup" aria-label="Status" class="flex overflow-x-auto rounded-control bg-quiet p-1 [&_label]:shrink-0 [&_span]:whitespace-nowrap [scrollbar-width:none]">
                @foreach ($tabs as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="{{ $value }}" class="peer sr-only" @checked((string) $status === (string) $value) onchange="this.form.submit()">
                        <span class="block rounded-[9px] px-3.5 py-1.5 font-medium text-muted transition-colors peer-checked:bg-white peer-checked:text-ink peer-focus-visible:outline-2">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </form>
        <p class="text-muted">{{ $pending ? "{$pending} pengajuan menunggu keputusan" : 'Tidak ada pengajuan yang menunggu' }}</p>
    </div>

    @if ($requests->isEmpty())
        <div class="mt-6 flex flex-col items-center gap-3 rounded-card border border-line bg-white px-6 py-12 text-center">
            <x-icon name="shopping_cart" class="size-10 text-muted" />
            <p class="text-muted">Belum ada pengajuan pengadaan.</p>
        </div>
    @else
        <ul class="mt-6 divide-y divide-line rounded-card border border-line bg-white">
            @foreach ($requests as $r)
                @php($receipt = $r->status === ProcurementStatus::Approved ? \App\Domain\Procurement\ProcurementDecisions::receipt($r) : null)
                <li>
                    <a href="{{ route('owner.pengadaan.show', $r) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 hover:bg-canvas">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $r->number }} · {{ Format::dateTime($r->submitted_at) }}</p>
                            <p class="text-caption text-muted">{{ $r->items->map(fn ($i) => $i->quantity.' '.$i->type->name)->implode(', ') }}@if ($r->attachments_count) · {{ $r->attachments_count }} lampiran @endif</p>
                        </div>
                        @if ($receipt)
                            <x-chip :tone="$receipt['status']->tone()">{{ $receipt['status']->label() }} ({{ $receipt['received'] }}/{{ $receipt['approved'] }})</x-chip>
                        @endif
                        <x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $requests->links() }}</div>
    @endif
</x-layouts.owner>
