<x-layouts.admin title="Notifikasi">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Penyaring notifikasi" class="flex gap-2">
            @foreach ([null => 'Semua', 'unread' => 'Belum dibaca', 'read' => 'Sudah dibaca'] as $v => $l)
                <a class="btn {{ $status === $v ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.notifikasi', array_filter(['status' => $v])) }}">{{ $l }}</a>
            @endforeach
        </nav>
        @if ($unread > 0)
            <form method="POST" action="{{ route('notifikasi.baca-semua') }}">@csrf<button type="submit" class="btn btn-secondary">Tandai semua sudah dibaca ({{ $unread }})</button></form>
        @endif
    </div>
    @if ($notifications->isEmpty())
        <p class="mt-6 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada notifikasi.</p>
    @else
        <ul class="mt-5 divide-y divide-line rounded-card border border-line">
            @foreach ($notifications as $n)
                <li class="flex flex-wrap items-start gap-x-6 gap-y-1 px-5 py-3">
                    <span class="min-w-60 flex-1">
                        <span class="block font-medium">{{ $n->data['title'] ?? 'Notifikasi' }}</span>
                        <span class="block text-muted">{{ $n->data['message'] ?? '' }}</span>
                        <span class="block text-caption text-muted">{{ \App\Domain\Audit\AuditLabels::event($n->data['event'] ?? null) }} · {{ $n->created_at->translatedFormat('d M Y H:i') }}</span>
                    </span>
                    <x-chip :tone="$n->read_at ? 'neutral' : 'info'">{{ $n->read_at ? 'Sudah Dibaca' : 'Belum Dibaca' }}</x-chip>
                    <form method="POST" action="{{ route('notifikasi.baca', $n->id) }}">@csrf<button type="submit" class="btn btn-secondary">{{ ($n->data['action_url'] ?? null) ? 'Buka' : 'Tandai dibaca' }}</button></form>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
</x-layouts.admin>
