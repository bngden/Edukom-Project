<x-layouts.admin title="Sanggahan Honorarium">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    <nav class="flex gap-6 overflow-x-auto border-b border-line" aria-label="Saring status">
        @php
            $tabs = [['open', 'Perlu Tindakan', []]];
            foreach ($statuses as $s) { $tabs[] = [$s->value, $s->label(), ['status' => $s->value]]; }
            $tabs[] = ['all', 'Semua', ['status' => 'all']];
        @endphp
        @foreach ($tabs as [$key, $label, $params])
            <a href="{{ route('admin.sanggahan', $params) }}" @if ($status === $key) aria-current="page" @endif
               @class(['-mb-px inline-flex min-h-[44px] shrink-0 items-center whitespace-nowrap border-b-2 text-[14px] font-medium', 'border-royal font-semibold text-royal' => $status === $key, 'border-transparent text-muted hover:text-ink' => $status !== $key])>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada sanggahan.</p>
    @else
        <x-admin.table :heads="['Tentor', 'Periode', 'Pokok sanggahan', 'Batas tanggapan', 'Status', '']" class="mt-4">
            @foreach ($items as $o)
                <tr>
                    <x-admin.td label="Tentor" strong>{{ $o->tutor->name }}</x-admin.td>
                    <x-admin.td label="Periode">{{ $o->period->starts_on->translatedFormat('F Y') }}</x-admin.td>
                    <x-admin.td label="Pokok sanggahan">{{ $o->subject->label() }}</x-admin.td>
                    <x-admin.td label="Batas tanggapan" class="tabular-nums">{{ $o->due_at->format('d/m/Y') }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$o->status->tone()">{{ $o->status->label() }}</x-admin.status></x-admin.td>
                    <x-admin.td label="" :actions="true"><x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.sanggahan.show', $o)">Tinjau</x-admin.button></x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</x-layouts.admin>
