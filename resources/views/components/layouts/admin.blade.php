@props(['title'])
@php
    use App\Domain\Admin\AdminMenu;

    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $groups = AdminMenu::groups();
    $groupIcons = AdminMenu::groupIcons();

    // Grup yang memuat halaman yang sedang dibuka dibiarkan terbuka; sisanya tertutup
    // (mengikuti desain Stitch: hanya grup aktif yang terbuka).
    $openGroup = null;

    foreach ($groups as $group => $items) {
        foreach ($items as $item) {
            if (request()->routeIs('admin.'.$item['slug'])) {
                $openGroup = $group;
                break 2;
            }
        }
    }

    $notifications = $user->notifications()->latest()->limit(8)->get(['id', 'data', 'read_at', 'created_at']);
    $unread = $user->unreadNotifications()->count();
@endphp
<x-layouts.base :title="$title">
    <div data-drawer-close class="fixed inset-0 z-[25] bg-ink/30 opacity-0 pointer-events-none transition-opacity duration-300 md:hidden [html[data-drawer-open]_&]:pointer-events-auto [html[data-drawer-open]_&]:opacity-100"></div>

    <aside id="admin-sidebar" aria-label="Menu utama"
           class="fixed inset-y-0 left-0 z-30 flex w-[272px] -translate-x-full flex-col bg-royal text-white md:rounded-tr-curve transition-transform duration-300 md:w-20 md:translate-x-0 lg:w-[264px] [html[data-drawer-open]_&]:translate-x-0">
        <div class="flex h-[72px] shrink-0 items-center px-6 md:justify-center md:px-0 lg:justify-start lg:px-6">
            <x-brand class="md:[&>[data-wordmark]]:hidden md:[&>[data-mark]]:block lg:[&>[data-wordmark]]:flex lg:[&>[data-mark]]:hidden" />
            <button type="button" data-drawer-close aria-label="Tutup menu" class="ml-auto flex size-11 items-center justify-center text-white/85 hover:text-white md:hidden">
                <x-icon name="close" class="size-6" />
            </button>
        </div>

        {{-- Aksi utama peran Admin (design.md bagian 8): pil putih berisi menu buat data baru. --}}
        <div class="relative shrink-0 px-3 pb-3 lg:px-4">
            <button type="button" data-popover aria-controls="buat-baru" aria-expanded="false"
                    class="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-control bg-jingga font-semibold text-white transition-opacity hover:opacity-95 md:px-0 lg:px-4">
                <x-icon name="add" class="size-5 shrink-0" />
                <span class="md:sr-only lg:not-sr-only">Buat Baru</span>
            </button>

            <div id="buat-baru" data-popover-panel hidden
                 class="absolute left-3 right-3 top-[52px] z-40 rounded-card border border-line bg-white p-1.5 text-ink shadow-float md:left-2 md:right-2 md:w-56 lg:left-4 lg:right-4">
                @foreach (AdminMenu::createActions() as $action)
                    @php($actionRoute = 'admin.'.$action['slug'])
                    {{-- Hanya modul yang sudah punya halaman sungguhan; slug yang masih kerangka
                         tampil redup, karena di sana belum ada apa pun yang dapat dibuat. --}}
                    @if (in_array($action['slug'], AdminMenu::IMPLEMENTED, true) && Route::has($actionRoute))
                        <a href="{{ route($actionRoute).($action['fragment'] ? '#'.$action['fragment'] : '') }}"
                           class="flex items-center gap-3 rounded-control px-3 py-2.5 font-medium hover:bg-quiet">
                            <x-icon :name="$action['icon']" class="!size-[18px] text-muted" />{{ $action['label'] }}
                        </a>
                    @else
                        <span aria-disabled="true" title="{{ $action['label'] }} belum tersedia"
                              class="flex items-center gap-3 rounded-control px-3 py-2.5 font-medium text-muted/60">
                            <x-icon :name="$action['icon']" class="!size-[18px]" />{{ $action['label'] }}
                        </span>
                    @endif
                @endforeach
            </div>
        </div>

        {{--
            Grup menu memakai <details> bawaan HTML, jadi buka/tutupnya tetap bekerja tanpa JS
            dan dapat diakses dengan keyboard. Di lebar tablet (rail ikon) grup selalu terbuka
            karena labelnya disembunyikan.
        --}}
        <nav class="flex-1 overflow-y-auto pb-6 pl-3 [scrollbar-width:none]">
            @foreach ($groups as $group => $items)
                <details name="admin-nav" class="nav-group group/nav" @if ($openGroup === $group) open @endif>
                    <summary class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-l-[14px] px-3 text-caption font-semibold text-white/60 transition-colors hover:text-white md:justify-center md:px-0 lg:justify-start lg:px-3 [&::-webkit-details-marker]:hidden">
                        <x-icon :name="$groupIcons[$group]" class="size-5 shrink-0" />
                        <span class="flex-1 truncate text-left md:sr-only lg:not-sr-only">{{ $group }}</span>
                        <x-icon name="chevron_right" class="size-4 shrink-0 transition-transform group-open/nav:rotate-90 md:hidden lg:block" />
                    </summary>

                    <ul class="flex flex-col gap-0.5 pb-2" aria-label="{{ $group }}">
                        @foreach ($items as $item)
                            @php($route = 'admin.'.$item['slug'])
                            <li>
                                @if (Route::has($route))
                                    <a href="{{ route($route) }}" title="{{ $item['label'] }}" @if (request()->routeIs($route)) aria-current="page" @endif
                                       class="nav-item !h-11 md:justify-center md:px-0 lg:justify-start lg:pl-8">
                                        <x-icon :name="$item['icon']" class="size-5" />
                                        <span class="truncate md:sr-only lg:not-sr-only">{{ $item['label'] }}</span>
                                    </a>
                                @else
                                    <span aria-disabled="true" title="{{ $item['label'] }} belum tersedia"
                                          class="nav-item !h-11 md:justify-center md:px-0 lg:justify-start lg:pl-8">
                                        <x-icon :name="$item['icon']" class="size-5" />
                                        <span class="truncate md:sr-only lg:not-sr-only">{{ $item['label'] }}</span>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </nav>

        <div class="shrink-0 p-3 lg:p-4">
            <div class="flex flex-col gap-2 rounded-[14px] p-3 md:p-0 lg:bg-white/10 lg:p-3 max-md:bg-white/10">
                <div class="flex items-center gap-3 md:justify-center lg:justify-start">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-body font-semibold text-royal" title="{{ $user->name }}">{{ $initials }}</span>
                    <span class="min-w-0 md:hidden lg:block">
                        <span class="block truncate text-caption font-semibold">{{ $user->name }}</span>
                        <span class="block text-caption text-white/70">{{ $user->role->label() }}</span>
                    </span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar"
                            class="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-[10px] py-2 text-[14px] font-medium text-white/90 transition-colors hover:bg-white/10 hover:text-white">
                        <x-icon name="logout" class="size-[18px]" />
                        <span class="md:sr-only lg:not-sr-only">Keluar</span>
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
                                class="flex min-h-[44px] items-center gap-3 rounded-full p-0.5 transition-colors hover:bg-quiet sm:pl-3">
                            <span class="hidden text-right sm:block">
                                <span class="block font-medium leading-tight">{{ $user->name }}</span>
                                <span class="block text-caption text-muted">{{ $user->role->label() }}</span>
                            </span>
                            <span class="flex size-9 items-center justify-center rounded-full bg-royal text-body font-semibold text-white">{{ $initials }}</span>
                        </button>
                        <div id="account-menu" data-popover-panel hidden
                             class="absolute right-0 top-12 z-40 w-56 rounded-card border border-line bg-white p-1.5 shadow-float">
                            <a href="{{ route('admin.profil') }}" class="flex items-center gap-3 rounded-control px-3 py-2.5 font-medium hover:bg-quiet">
                                <x-icon name="person" class="size-[18px] text-muted" />Profil
                            </a>
                            <a href="{{ route('admin.notifikasi') }}" class="flex items-center gap-3 rounded-control px-3 py-2.5 font-medium hover:bg-quiet">
                                <x-icon name="notifications" class="size-[18px] text-muted" />Semua notifikasi
                            </a>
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

    {{--
        Navigasi bawah di HP (design.md bagian 8): Beranda, Tindak Lanjut, Jadwal, lalu Menu.
        Hanya tampil di bawah md, karena di atas itu sidebar sudah terlihat.
    --}}
    <nav aria-label="Navigasi utama" class="fixed inset-x-0 bottom-0 z-20 flex border-t border-line bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
        @foreach (AdminMenu::bottomNav() as $item)
            @php($navRoute = 'admin.'.$item['slug'])
            @if (Route::has($navRoute))
                <a href="{{ route($navRoute) }}" @if (request()->routeIs($navRoute)) aria-current="page" @endif
                   @class([
                       'flex min-h-[64px] flex-1 flex-col items-center justify-center gap-1 py-2 text-caption font-medium transition-colors',
                       'text-royal' => request()->routeIs($navRoute),
                       'text-muted' => ! request()->routeIs($navRoute),
                   ])>
                    <x-icon :name="$item['icon']" class="size-6" />
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @else
                <span aria-disabled="true" title="{{ $item['label'] }} belum tersedia"
                      class="flex min-h-[64px] flex-1 flex-col items-center justify-center gap-1 py-2 text-caption font-medium text-muted/50">
                    <x-icon :name="$item['icon']" class="size-6" />
                    <span class="truncate">{{ $item['label'] }}</span>
                </span>
            @endif
        @endforeach

        <button type="button" data-drawer-toggle aria-controls="admin-sidebar" aria-expanded="false"
                class="flex flex-1 flex-col items-center gap-1 py-2.5 text-caption font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="menu" class="size-6" />
            <span>Menu</span>
        </button>
    </nav>
</x-layouts.base>
