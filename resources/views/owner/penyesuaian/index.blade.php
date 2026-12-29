@php
    use App\Support\Format;

    $tabs = ['proposed' => 'Menunggu keputusan', 'decided' => 'Sudah diputuskan'];
@endphp
<x-layouts.owner title="Penyesuaian Honor">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('owner.penyesuaian') }}">
            <div role="radiogroup" aria-label="Status" class="flex overflow-x-auto rounded-control bg-quiet p-1 [&_label]:shrink-0 [&_span]:whitespace-nowrap [scrollbar-width:none]">
                @foreach ($tabs as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="{{ $value }}" class="peer sr-only" @checked($status === $value) onchange="this.form.submit()">
                        <span class="block rounded-[9px] px-3.5 py-1.5 font-medium text-muted transition-colors peer-checked:bg-white peer-checked:text-ink peer-focus-visible:outline-2">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </form>
        <p class="text-muted">{{ $pending ? "{$pending} usulan menunggu keputusan" : 'Tidak ada usulan yang menunggu' }}</p>
    </div>

    @if ($items->isEmpty())
        <div class="mt-6 flex flex-col items-center gap-3 rounded-card border border-line bg-white px-6 py-12 text-center">
            <x-icon name="balance" class="size-10 text-muted" />
            <p class="text-muted">Belum ada usulan penyesuaian.</p>
        </div>
    @else
        <ul class="mt-6 divide-y divide-line rounded-card border border-line bg-white">
            @foreach ($items as $o)
                <li>
                    <a href="{{ route('owner.penyesuaian.show', $o) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 hover:bg-canvas">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $o->tutor->name }} · sanggahan {{ $o->period->starts_on->translatedFormat('F Y') }}</p>
                            <p class="text-caption text-muted">Usulan {{ Format::rupiah((int) $o->proposed_amount) }} pada periode {{ $o->targetPeriod?->starts_on->translatedFormat('F Y') }}</p>
                        </div>
                        <x-chip :tone="$o->status->tone()">{{ $o->status->label() }}</x-chip>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $items->links() }}</div>
    @endif
</x-layouts.owner>
