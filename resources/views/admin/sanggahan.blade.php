<x-layouts.admin title="Sanggahan Honorarium">
    <p class="max-w-[72ch] text-muted">Tanggapi sanggahan honorarium dari tentor sebelum batas waktu. Sanggahan yang diterima menjadi usulan penyesuaian kepada Owner.</p>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    <nav class="mt-4 flex flex-wrap gap-2" aria-label="Saring status">
        <a class="btn {{ $status === 'open' ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.sanggahan') }}">Perlu Tindakan</a>
        @foreach ($statuses as $s)
            <a class="btn {{ $status === $s->value ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.sanggahan', ['status' => $s->value]) }}">{{ $s->label() }}</a>
        @endforeach
        <a class="btn {{ $status === 'all' ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.sanggahan', ['status' => 'all']) }}">Semua</a>
    </nav>
    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada sanggahan.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($items as $o)
                <li class="flex flex-wrap items-center gap-3 px-5 py-4">
                    <strong>{{ $o->tutor->name }}</strong>
                    <x-chip :tone="$o->status->tone()">{{ $o->status->label() }}</x-chip>
                    <x-chip tone="neutral">{{ $o->subject->label() }}</x-chip>
                    <span class="text-muted">Periode {{ $o->period->starts_on->translatedFormat('F Y') }} · batas tanggapan {{ $o->due_at->format('d/m/Y') }}</span>
                    <a class="btn btn-secondary ml-auto" href="{{ route('admin.sanggahan.show', $o) }}">Tinjau</a>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</x-layouts.admin>
