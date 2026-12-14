<x-layouts.tentor title="Notifikasi" active="akun">
    <nav aria-label="Penyaring notifikasi" class="flex flex-wrap gap-2">
        @foreach ([null => 'Semua', 'unread' => 'Belum dibaca', 'read' => 'Sudah dibaca'] as $v => $l)
            <a @if ($status === $v) aria-current="true" @endif class="tab-pill rounded-full border px-3.5 py-2 text-[12px] font-semibold {{ $status === $v ? 'border-royal bg-royal text-white' : 'border-line bg-white text-muted hover:border-royal/40' }}" href="{{ route('tentor.notifikasi', array_filter(['status' => $v])) }}">{{ $l }}</a>
        @endforeach
    </nav>
    @if ($unread > 0)
        <form method="POST" action="{{ route('notifikasi.baca-semua') }}" class="mt-3">@csrf<button type="submit" class="btn btn-secondary min-h-11 w-full justify-center">Tandai semua sudah dibaca ({{ $unread }})</button></form>
    @endif

    @if ($notifications->isEmpty())
        <p class="mt-5 rounded-card border border-line px-4 py-8 text-center text-muted">Belum ada notifikasi.</p>
    @else
        <ul class="stagger mt-4 flex flex-col gap-3">
            @foreach ($notifications as $n)
                @php($link = \App\Domain\Tutor\TentorNotificationLinks::resolve(auth()->user(), $n->type, $n->data))
                <li class="rounded-card border {{ $n->read_at ? 'border-line' : 'border-royal/30' }} bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex items-center gap-2 font-semibold">@unless ($n->read_at)<span class="relative flex size-2" aria-hidden="true"><span class="absolute inline-flex size-full animate-ping rounded-full bg-jingga opacity-60"></span><span class="relative inline-flex size-2 rounded-full bg-jingga"></span></span>@endunless{{ $n->data['title'] ?? 'Notifikasi' }}</span>
                        <x-chip :tone="$n->read_at ? 'neutral' : 'info'">{{ $n->read_at ? 'Sudah Dibaca' : 'Belum Dibaca' }}</x-chip>
                    </div>
                    <p class="mt-1 text-muted">{{ $n->data['message'] ?? '' }}</p>
                    <p class="mt-1 text-caption text-muted">{{ $n->type }} · {{ $n->created_at->translatedFormat('d M Y H:i') }}</p>
                    <form method="POST" action="{{ route('notifikasi.baca', $n->id) }}" class="mt-3">@csrf<button type="submit" class="btn btn-secondary min-h-11 w-full justify-center">{{ $link ? 'Buka' : 'Tandai dibaca' }}</button></form>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
</x-layouts.tentor>
