@props(['title', 'active' => null, 'heading' => null, 'eyebrow' => null])
@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $p = $user->role->value; // kurir | teknisi: awalan nama rute dan menu
    $portal = $p === 'kurir' ? 'Kurir Portal' : 'Teknisi Portal';
    $nav = $p === 'kurir'
        ? [
            ['beranda', 'kurir.beranda', 'Beranda', 'home'],
            ['tugas', 'kurir.tugas', 'Tugas', 'local_shipping'],
            ['pindai', 'kurir.pindai', 'Pindai', 'qr_code_scanner'],
            ['notifikasi', 'kurir.notifikasi', 'Notifikasi', 'notifications'],
            ['akun', 'kurir.akun', 'Akun', 'person'],
        ]
        : [
            ['beranda', 'teknisi.beranda', 'Beranda', 'home'],
            ['tiket', 'teknisi.tiket', 'Tiket', 'build'],
            ['pindai', 'teknisi.pindai', 'Pindai', 'qr_code_scanner'],
            ['notifikasi', 'teknisi.notifikasi', 'Notifikasi', 'notifications'],
            ['akun', 'teknisi.akun', 'Akun', 'person'],
        ];
@endphp
<x-layouts.base :title="$title">
    <div id="topbar" aria-hidden="true"></div>

    {{-- Sidebar desktop (>= 768 px) --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col justify-between bg-royal p-4 text-white md:flex">
        <div class="flex flex-col gap-6">
            <div class="flex flex-col gap-1.5 px-1 pt-1">
                <x-brand />
                <span class="text-[11px] font-medium tracking-widest text-white/75 uppercase">{{ $portal }}</span>
            </div>
            <nav aria-label="Menu {{ ucfirst($p) }}">
                <ul class="flex flex-col gap-1">
                    @foreach ($nav as [$slug, $route, $label, $icon])
                        <li>
                            @if (Route::has($route))
                                <a href="{{ route($route) }}" @if ($active === $slug) aria-current="page" @endif
                                    class="group flex items-center justify-between rounded-[12px] px-3 py-2.5 text-[14px] font-medium text-white/85 transition-all duration-[220ms] hover:bg-white/10 hover:text-white aria-[current=page]:bg-surface aria-[current=page]:font-semibold aria-[current=page]:text-royal">
                                    <span class="flex items-center gap-3"><x-icon :name="$icon" class="size-5 transition-transform duration-200 group-hover:translate-x-0.5" />{{ $label }}</span>
                                    @if ($active === $slug)<span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>@endif
                                </a>
                            @else
                                <span aria-disabled="true" title="{{ $label }} belum tersedia" class="flex items-center gap-3 rounded-[12px] px-3 py-2.5 text-[14px] font-medium text-white/40"><x-icon :name="$icon" class="size-5" />{{ $label }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="border-t border-white/15 pt-4">@csrf
            <button type="submit" class="group flex w-full items-center gap-3 rounded-[12px] px-3 py-2.5 text-[14px] font-medium text-white/75 transition-all duration-200 hover:bg-white/10 hover:text-white"><x-icon name="logout" class="size-5 transition-transform duration-200 group-hover:translate-x-0.5" />Keluar</button>
        </form>
    </aside>

    <div class="md:pl-60">
        <header class="mx-auto flex w-full max-w-[640px] items-start justify-between gap-3 px-4 pt-6 pb-3 md:max-w-[1100px] md:px-8">
            <div class="min-w-0">
                <h1 class="text-[22px] leading-7 font-extrabold tracking-tight text-ink">{{ $heading ?? $title }}</h1>
                @if ($eyebrow)
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-[12px] leading-4 font-medium tracking-[0.2px] text-muted">
                        @foreach (explode(' · ', $eyebrow) as $i => $part)
                            @if ($i > 0)<span class="size-1.5 shrink-0 rounded-[2px] {{ $i === 1 ? 'bg-jingga' : 'bg-line hidden md:inline-block' }}" aria-hidden="true"></span>@endif
                            <span class="{{ $i < 2 ? 'uppercase tabular-nums' : 'hidden md:inline' }}">{{ $part }}</span>
                        @endforeach
                    </p>
                @endif
                @if (! empty($action ?? null))<div class="mt-3">{{ $action }}</div>@endif
            </div>
            <span class="flex shrink-0 items-center gap-2">
                @if (Route::has($p.'.notifikasi'))
                    <a href="{{ route($p.'.notifikasi') }}" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}" class="relative flex size-11 items-center justify-center rounded-full border border-line bg-white text-ink transition-all duration-150 hover:bg-royal-50 active:scale-95">
                        <x-icon name="notifications" class="size-5" />
                        @if ($unread > 0)<span class="dot-ping absolute top-2.5 right-3 size-2" aria-hidden="true"><span class="relative size-2 rounded-full bg-jingga ring-2 ring-white"></span></span>@endif
                    </a>
                @endif
                @if (Route::has($p.'.akun'))
                    <a href="{{ route($p.'.akun') }}" aria-label="Profil {{ $user->name }}" class="flex items-center gap-2 rounded-full bg-royal text-[13px] font-extrabold text-white transition-all duration-150 active:scale-95 max-md:size-11 max-md:justify-center md:border md:border-line md:bg-white md:py-1.5 md:pr-3 md:pl-1.5 md:font-semibold md:text-ink md:hover:bg-royal-50"><span class="md:flex md:size-8 md:items-center md:justify-center md:rounded-full md:bg-royal md:text-white">{{ $initials }}</span><span class="hidden text-[14px] md:inline">{{ $user->name }}</span></a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="md:hidden">@csrf<button type="submit" aria-label="Keluar" class="flex size-11 items-center justify-center rounded-full text-muted transition-all duration-150 hover:bg-quiet active:scale-95"><x-icon name="logout" class="size-5" /></button></form>
            </span>
        </header>

        <main class="mx-auto w-full max-w-[640px] px-4 pt-2 pb-28 break-words md:max-w-[1100px] md:px-8 md:pb-10">
            <div class="anim-in">{{ $slot }}</div>
        </main>
    </div>

    {{-- Bottom nav mobile (< 768 px) --}}
    <nav aria-label="Menu {{ ucfirst($p) }}" class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white md:hidden">
        <ul class="mx-auto grid max-w-[640px] grid-cols-5">
            @foreach ($nav as [$slug, $route, $label, $icon])
                <li>
                    @if (Route::has($route))
                        <a href="{{ route($route) }}" @if ($active === $slug) aria-current="page" @endif class="group relative flex min-h-16 flex-col items-center justify-center gap-1 py-2 text-[11px] font-medium text-muted transition-colors duration-200 aria-[current=page]:font-bold aria-[current=page]:text-royal">
                            @if ($active === $slug)<span class="anim-down absolute top-0 left-1/2 h-0.5 w-8 -translate-x-1/2 rounded-[2px] bg-royal" aria-hidden="true"></span>@endif
                            <span class="inline-flex items-center justify-center rounded-full px-4 py-0.5 transition-all duration-200 group-aria-[current=page]:scale-110 group-aria-[current=page]:bg-royal-50"><x-icon :name="$icon" class="size-5" /></span>
                            {{ $label }}
                        </a>
                    @else
                        <span aria-disabled="true" title="{{ $label }} belum tersedia" class="flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted/50"><x-icon :name="$icon" class="size-5" />{{ $label }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
</x-layouts.base>
