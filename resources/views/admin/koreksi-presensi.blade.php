<x-layouts.admin title="Koreksi Presensi">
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
            <a href="{{ route('admin.koreksi-presensi', $params) }}" @if ($status === $key) aria-current="page" @endif
               @class(['-mb-px inline-flex min-h-[44px] shrink-0 items-center whitespace-nowrap border-b-2 text-[14px] font-medium', 'border-royal font-semibold text-royal' => $status === $key, 'border-transparent text-muted hover:text-ink' => $status !== $key])>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada pengajuan koreksi presensi.</p>
    @else
        <x-admin.table :heads="['Tentor', 'Pertemuan', 'Jenis koreksi', 'Status', '']" class="mt-4">
            @foreach ($items as $c)
                <tr class="align-top">
                    <x-admin.td label="Tentor" strong>{{ $c->tutor->name }}</x-admin.td>
                    <x-admin.td label="Pertemuan" class="tabular-nums">
                        {{ $c->meeting->date->translatedFormat('D, j M Y') }}, {{ $c->meeting->timeLabel() }}
                        <span class="block text-[13px] text-muted">{{ $c->meeting->school->name }}</span>
                    </x-admin.td>
                    <x-admin.td label="Jenis koreksi">{{ $c->kind->label() }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$c->status->tone()">{{ $c->status->label() }}</x-admin.status></x-admin.td>
                    <x-admin.td label="" :actions="true"><x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.koreksi-presensi.show', $c)">Tinjau</x-admin.button></x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <x-admin.pager :paginator="$items" class="mt-3" />
    @endif
</x-layouts.admin>
