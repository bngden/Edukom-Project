@props(['title', 'active' => null])
@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $nav = [
        ['beranda', 'tentor.beranda', 'Beranda', 'home'],
        ['jadwal', 'tentor.jadwal', 'Jadwal', 'event_available'],
        ['presensi', 'tentor.presensi', 'Presensi', 'pin_drop'],
        ['izin', 'tentor.izin', 'Izin', 'swap_horiz'],
        ['akun', 'tentor.akun', 'Akun', 'person'],
    ];
@endphp
<x-layouts.base :title="$title">
    <header class="sticky top-0 z-20 flex h-14 items-center justify-between rounded-b-card bg-royal px-4 text-white">
        <x-brand />
        <span class="flex items-center gap-2">
            @if (Route::has('tentor.notifikasi'))
                <a href="{{ route('tentor.notifikasi') }}" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}" class="relative flex size-12 items-center justify-center rounded-full hover:bg-white/10">
                    <x-icon name="notifications" class="size-6" />
                    @if ($unread > 0)<span class="absolute top-1.5 right-1.5 min-w-5 rounded-full bg-danger px-1 text-center text-[11px] leading-5 font-semibold">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" aria-label="Keluar" class="flex size-12 items-center justify-center rounded-full hover:bg-white/10"><x-icon name="logout" class="size-6" /></button></form>
        </span>
    </header>

    <main class="mx-auto w-full break-words max-w-[640px] px-4 pt-5 pb-28">
        <h1 class="text-[22px] leading-8 font-semibold">{{ $title }}</h1>
        <div class="mt-4">{{ $slot }}</div>
    </main>

    <nav aria-label="Menu Tentor" class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white">
        <ul class="mx-auto flex max-w-[640px]">
            @foreach ($nav as [$slug, $route, $label, $icon])
                <li class="flex-1">
                    @if (Route::has($route))
                        <a href="{{ route($route) }}" @if ($active === $slug) aria-current="page" @endif class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-caption font-medium text-muted aria-[current=page]:text-royal">
                            <x-icon :name="$icon" class="size-6" />{{ $label }}
                        </a>
                    @else
                        <span aria-disabled="true" title="{{ $label }} belum tersedia" class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-caption font-medium text-muted/50">
                            <x-icon :name="$icon" class="size-6" />{{ $label }}
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
</x-layouts.base>
