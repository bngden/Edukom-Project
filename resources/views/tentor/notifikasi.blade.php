<x-layouts.tentor title="Notifikasi" active="akun" :eyebrow="'Tentor TIK'">
    <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <nav aria-label="Penyaring notifikasi" role="tablist" class="grid grid-cols-3 gap-1 rounded-full border border-line bg-white p-1 md:min-w-[340px]">
                @foreach ([null => 'Semua', 'unread' => 'Belum dibaca', 'read' => 'Sudah dibaca'] as $v => $l)
                    <a role="tab" @if ($status === $v) aria-current="true" aria-selected="true" @endif href="{{ route('tentor.notifikasi', array_filter(['status' => $v])) }}"
                        class="tab-pill inline-flex items-center justify-center gap-1.5 rounded-full px-2 py-1.5 text-center {{ $status === $v ? 'bg-royal text-[14px] leading-5 font-semibold text-white' : 'text-[12px] leading-4 font-medium text-muted hover:text-royal' }}">
                        @if ($v === 'unread' && $unread > 0)<span class="size-1.5 shrink-0 rounded-[2px] bg-jingga" aria-hidden="true"></span>@endif
                        {{ $l }}@if ($v === 'unread' && $unread > 0) ({{ $unread }})@endif
                    </a>
                @endforeach
            </nav>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}" class="self-end md:self-auto">@csrf<button type="submit" class="inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal transition-all duration-150 hover:underline active:scale-[0.97]"><x-icon name="check_circle" class="size-4" />Tandai semua sudah dibaca ({{ $unread }})</button></form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <p class="rounded-card border border-line bg-white px-4 py-8 text-center text-muted">Belum ada notifikasi.</p>
        @else
            <section class="overflow-hidden rounded-card border border-line bg-white">
                <ul class="stagger divide-y divide-line">
                    @foreach ($notifications as $n)
                        @php($link = \App\Domain\Tutor\TentorNotificationLinks::resolve(auth()->user(), $n->type, $n->data))
                        <li class="flex flex-col gap-1 p-4 md:flex-row md:items-start md:justify-between md:gap-6 {{ $n->read_at ? 'bg-surface' : '' }}">
                            <div class="flex min-w-0 flex-1 flex-col gap-1">
                                <div class="flex min-w-0 items-center gap-1.5">
                                    @unless ($n->read_at)<span class="size-2 shrink-0 rounded-[2px] bg-jingga" aria-hidden="true"></span>@endunless
                                    <span class="truncate text-[11px] leading-[14px] font-medium tracking-wide uppercase {{ $n->read_at ? 'text-muted' : 'text-royal' }}">{{ $n->type }}</span>
                                    <span class="shrink-0 text-[11px] leading-[14px] font-medium text-muted tabular-nums">· {{ $n->created_at->translatedFormat('d M H:i') }}</span>
                                    <span class="sr-only">{{ $n->read_at ? 'Sudah Dibaca' : 'Belum Dibaca' }}</span>
                                </div>
                                <h2 class="text-[14px] leading-5 font-semibold {{ $n->read_at ? 'text-muted' : '' }}">{{ $n->data['title'] ?? 'Notifikasi' }}</h2>
                                <p class="text-[12px] leading-4 text-pretty text-muted md:text-[14px] md:leading-5">{{ $n->data['message'] ?? '' }}</p>
                            </div>
                            <form method="POST" action="{{ route('notifikasi.baca', $n->id) }}" class="shrink-0 max-md:mt-1">@csrf<button type="submit" class="inline-flex min-h-9 items-center text-[12px] leading-4 font-medium transition-all duration-150 hover:underline active:scale-[0.97] {{ $n->read_at ? 'text-muted' : 'text-royal' }}">{{ $link ? 'Buka' : 'Tandai dibaca' }} →</button></form>
                        </li>
                    @endforeach
                </ul>
            </section>
            <div>{{ $notifications->links() }}</div>
        @endif
    </div>
</x-layouts.tentor>
