@props(['title'])
@php
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $groups = [
        'Utama' => [['owner.beranda', 'Beranda', 'home']],
        'Persetujuan' => [
            ['owner.honorarium', 'Honorarium', 'payments'],
            ['owner.penyesuaian', 'Penyesuaian Honor', 'balance'],
            ['owner.pengadaan', 'Pengadaan Aset', 'shopping_cart'],
            ['owner.eskalasi', 'Eskalasi & Izin Mendesak', 'warning'],
        ],
        'Pemantauan' => [
            ['owner.pembelajaran', 'Pembelajaran', 'co_present'],
            ['owner.aset', 'Aset & Perangkat', 'laptop_chromebook'],
            ['owner.izin', 'Izin & Penggantian', 'swap_horiz'],
            ['owner.pembayaran', 'Pembayaran Honor', 'receipt_long'],
        ],
        'Kebijakan' => [
            ['owner.komponen-honor', 'Komponen Honor', 'toll'],
            ['owner.parameter', 'Parameter Kebijakan', 'tune'],
            ['owner.alasan-penolakan', 'Alasan Penolakan', 'format_list_bulleted'],
            ['owner.masa-simpan', 'Masa Simpan Data', 'auto_delete'],
        ],
        'Pengaturan' => [['owner.riwayat', 'Riwayat Perubahan', 'history']],
    ];
    $notifications = $user->notifications()->latest()->limit(8)->get(['id', 'data', 'read_at', 'created_at']);
    $unread = $user->unreadNotifications()->count();
@endphp
<x-layouts.base :title="$title">
    <div data-drawer-close class="fixed inset-0 z-[25] bg-ink/30 opacity-0 pointer-events-none transition-opacity duration-300 md:hidden [html[data-drawer-open]_&]:pointer-events-auto [html[data-drawer-open]_&]:opacity-100"></div>

    <aside id="owner-sidebar" aria-label="Menu utama"
           class="fixed top-0 left-0 z-30 flex h-dvh w-[300px] max-w-[85vw] -translate-x-full flex-col bg-royal text-white transition-transform duration-300 md:inset-y-0 md:h-auto md:w-20 md:max-w-none md:translate-x-0 lg:w-[264px] [html[data-drawer-open]_&]:translate-x-0">
        <div class="flex h-[72px] shrink-0 items-center justify-between px-4 md:max-lg:justify-center md:max-lg:px-0">
            <x-brand-reverse />
            <button type="button" data-drawer-close aria-label="Tutup menu" class="flex size-11 items-center justify-center rounded-lg text-white hover:bg-white/10 md:hidden">
                <x-icon name="close" class="size-[22px]" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-4 pb-4 md:px-3 lg:px-4 [scrollbar-width:none]">
            @foreach ($groups as $group => $items)
                <p class="px-3 pt-4 pb-1 font-mono text-[10px] leading-4 font-medium tracking-[0.12em] text-white/60 uppercase md:hidden lg:block">{{ $group }}</p>
                <ul class="flex flex-col gap-0.5 md:pt-3 lg:pt-0" aria-label="{{ $group }}">
                    @foreach ($items as [$route, $label, $icon])
                        <li>
                            @if ($route && Route::has($route))
                                <a href="{{ route($route) }}" title="{{ $label }}" @if (request()->routeIs($route.'*')) aria-current="page" @endif
                                   class="nav-item md:max-lg:justify-center">
                                    <x-icon :name="$icon" class="size-4" />
                                    <span class="truncate md:sr-only lg:not-sr-only">{{ $label }}</span>
                                </a>
                            @else
                                <span aria-disabled="true" title="{{ $label }} belum tersedia"
                                      class="nav-item md:max-lg:justify-center">
                                    <x-icon :name="$icon" class="size-4" />
                                    <span class="truncate md:sr-only lg:not-sr-only">{{ $label }}</span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="shrink-0 px-4 pb-4 md:px-3 lg:px-4">
            <div class="flex items-center justify-between gap-2 border-t border-white/15 pt-3 md:max-lg:flex-col">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white/15 text-[13px] font-semibold text-white" title="{{ $user->name }}">{{ $initials }}</span>
                    <span class="min-w-0 md:hidden lg:block">
                        <span class="block truncate text-[13px] leading-tight font-semibold">{{ $user->name }}</span>
                        <span class="block text-[12px] leading-tight text-white/70">{{ $user->role->label() }}</span>
                    </span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="inline-flex min-h-[44px] items-center px-2 text-[13px] font-medium text-white/85 transition-colors hover:text-white">
                        <x-icon name="logout" class="hidden size-[18px] md:max-lg:block" />
                        <span class="md:max-lg:sr-only">Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="min-h-screen p-3 sm:p-4 md:pl-24 lg:pl-[280px]">
        {{-- Di HP menu dibuka dari navigasi bawah, jadi bar ini hanya memuat merek. --}}
        <div class="mb-3 flex h-14 items-center rounded-card bg-royal px-4 md:hidden">
            <x-brand class="[&_img]:h-6" />
        </div>

        <div class="min-h-[calc(100vh-2rem)] rounded-panel bg-white max-md:min-h-[calc(100vh-5.5rem)]">
            <header class="flex h-[72px] items-center justify-between gap-4 border-b border-line px-5 sm:px-8">
                <h1 class="truncate text-title-sm font-semibold tracking-tight sm:text-title">{{ $title }}</h1>

                <div class="flex shrink-0 items-center gap-1 sm:gap-3">
                    <div class="relative">
                        <button type="button" data-popover aria-controls="notif-panel" aria-expanded="false"
                                aria-label="Notifikasi{{ $unread ? ", {$unread} belum dibaca" : '' }}"
                                class="relative flex size-11 items-center justify-center rounded-full text-muted transition-colors hover:bg-quiet hover:text-ink">
                            <x-icon name="notifications" class="size-[22px]" />
                            @if ($unread)
                                <span class="absolute top-2 right-2 size-2 rounded-full bg-danger ring-2 ring-white"></span>
                            @endif
                        </button>
                        <div id="notif-panel" data-popover-panel hidden
                             class="absolute right-0 top-12 z-40 w-[min(360px,calc(100vw-1.5rem))] overflow-hidden rounded-card border border-line bg-white shadow-float max-sm:-right-12">
                            <div class="flex items-center justify-between gap-3 px-4 py-3">
                                <p class="font-semibold">Notifikasi</p>
                                @if ($unread)
                                    <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                                        @csrf
                                        <button type="submit" class="text-caption font-medium text-royal hover:text-royal-700">Tandai semua dibaca</button>
                                    </form>
                                @endif
                            </div>
                            @forelse ($notifications as $notification)
                                <form method="POST" action="{{ route('notifikasi.baca', $notification->id) }}" class="border-t border-line">
                                    @csrf
                                    <button type="submit" class="flex w-full gap-3 px-4 py-3 text-left transition-colors hover:bg-royal-50">
                                        <span @class(['mt-2 size-2 shrink-0 rounded-full', 'bg-royal' => ! $notification->read_at])></span>
                                        <span class="min-w-0">
                                            <span @class(['block', 'font-semibold' => ! $notification->read_at, 'text-muted' => $notification->read_at])>{{ $notification->data['title'] ?? '' }}</span>
                                            <span class="mt-0.5 line-clamp-2 text-caption text-muted">{{ $notification->data['message'] ?? '' }}</span>
                                            <span class="mt-1 block text-caption text-muted">{{ $notification->created_at->diffForHumans() }}</span>
                                        </span>
                                    </button>
                                </form>
                            @empty
                                <p class="border-t border-line px-4 py-6 text-center text-muted">Belum ada notifikasi.</p>
                            @endforelse
                        </div>
                    </div>

                    <span class="hidden h-6 w-px bg-line sm:block"></span>

                    <div class="relative">
                        <button type="button" data-popover aria-controls="account-menu" aria-expanded="false" aria-label="Menu akun"
                                class="flex items-center gap-3 rounded-full p-0.5 transition-colors hover:bg-quiet sm:pl-3">
                            <span class="hidden text-right sm:block">
                                <span class="block font-medium leading-tight">{{ $user->name }}</span>
                                <span class="block text-caption text-muted">{{ $user->role->label() }}</span>
                            </span>
                            <span class="flex size-9 items-center justify-center rounded-full bg-royal text-body font-semibold text-white">{{ $initials }}</span>
                        </button>
                        <div id="account-menu" data-popover-panel hidden
                             class="absolute right-0 top-12 z-40 w-56 rounded-card border border-line bg-white p-1.5 shadow-float">
                            <a href="{{ route('akun.kata-sandi') }}" class="flex items-center gap-3 rounded-control px-3 py-2.5 font-medium hover:bg-quiet">
                                <x-icon name="key" class="size-[18px] text-muted" />Ganti kata sandi
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-3 rounded-control px-3 py-2.5 font-medium text-danger hover:bg-danger-bg">
                                    <x-icon name="logout" class="size-[18px]" />Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Ruang bawah disisakan di HP agar isi terakhir tidak tertutup navigasi bawah. --}}
            <main class="px-5 py-6 max-md:pb-24 sm:px-8 sm:py-8">
                @if (session('status'))
                    <x-admin.alert type="success" class="mb-6">{{ session('status') }}</x-admin.alert>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Navigasi bawah di HP: Beranda, Honorarium, Pembelajaran, lalu Menu (drawer). --}}
    <nav aria-label="Navigasi utama" class="fixed inset-x-0 bottom-0 z-20 flex border-t border-line bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
        @foreach ([['owner.beranda', 'Beranda', 'home'], ['owner.honorarium', 'Honorarium', 'payments'], ['owner.pembelajaran', 'Pembelajaran', 'co_present']] as [$navRoute, $navLabel, $navIcon])
            @if (Route::has($navRoute))
                <a href="{{ route($navRoute) }}" @if (request()->routeIs($navRoute.'*')) aria-current="page" @endif
                   @class([
                       'flex min-h-[64px] flex-1 flex-col items-center justify-center gap-1 py-2 text-caption font-medium transition-colors',
                       'text-royal' => request()->routeIs($navRoute.'*'),
                       'text-muted' => ! request()->routeIs($navRoute.'*'),
                   ])>
                    <x-icon :name="$navIcon" class="size-6" />
                    <span class="truncate">{{ $navLabel }}</span>
                </a>
            @endif
        @endforeach

        <button type="button" data-drawer-toggle aria-controls="owner-sidebar" aria-expanded="false"
                class="flex flex-1 flex-col items-center gap-1 py-2.5 text-caption font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="menu" class="size-6" />
            <span>Menu</span>
        </button>
    </nav>
</x-layouts.base>
