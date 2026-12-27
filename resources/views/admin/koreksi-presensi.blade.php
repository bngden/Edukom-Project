<x-layouts.admin title="Koreksi Presensi">
    <p class="max-w-[72ch] text-muted">Tinjau pengajuan koreksi presensi dari tentor. Lembar presensi fisik hanya bukti pendukung, bukan syarat sesi sah.</p>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    <nav class="mt-4 flex flex-wrap gap-2" aria-label="Saring status">
        <a class="btn {{ $status === 'open' ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.koreksi-presensi') }}">Perlu Tindakan</a>
        @foreach ($statuses as $s)
            <a class="btn {{ $status === $s->value ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.koreksi-presensi', ['status' => $s->value]) }}">{{ $s->label() }}</a>
        @endforeach
        <a class="btn {{ $status === 'all' ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.koreksi-presensi', ['status' => 'all']) }}">Semua</a>
    </nav>
    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada pengajuan koreksi presensi.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($items as $c)
                <li class="flex flex-wrap items-center gap-3 px-5 py-4">
                    <strong>{{ $c->tutor->name }}</strong>
                    <x-chip :tone="$c->status->tone()">{{ $c->status->label() }}</x-chip>
                    <x-chip tone="neutral">{{ $c->kind->label() }}</x-chip>
                    <span class="text-muted">{{ $c->meeting->school->name }} · {{ $c->meeting->date->translatedFormat('j M Y') }} {{ $c->meeting->timeLabel() }}</span>
                    <a class="btn btn-secondary ml-auto" href="{{ route('admin.koreksi-presensi.show', $c) }}">Tinjau</a>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</x-layouts.admin>
