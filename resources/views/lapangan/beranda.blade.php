<x-layouts.lapangan title="Beranda" active="beranda" :eyebrow="$user->role->label().' · '.$user->name">
    @php
        $menu = $p === 'kurir'
            ? [['kurir.tugas', 'Tugas distribusi', 'Antar dan jemput perangkat di sekolah', 'local_shipping'], ['kurir.pindai', 'Pindai QR perangkat', 'Lihat profil dan riwayat perangkat', 'qr_code_scanner'], ['kurir.laporan', 'Laporkan kendala', 'Kerusakan atau masalah perangkat', 'build']]
            : [['teknisi.tiket', 'Tiket perbaikan', 'Perangkat yang perlu ditangani', 'build'], ['teknisi.pindai', 'Pindai QR perangkat', 'Lihat profil dan riwayat perangkat', 'qr_code_scanner']];
    @endphp
    <section class="flex flex-col gap-3">
        @if ($unread > 0)
            <a href="{{ route($p.'.notifikasi') }}" class="card-lift flex min-h-14 items-center justify-between gap-2 rounded-card border border-line bg-white px-4 py-3"><span class="flex items-center gap-3"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span><span class="font-semibold">{{ $unread }} notifikasi belum dibaca</span></span><x-icon name="chevron_right" class="size-[18px] text-muted" /></a>
        @endif
        <ul class="divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
            @foreach ($menu as [$route, $label, $desc, $icon])
                <li>
                    @if (Route::has($route))
                        <a href="{{ route($route) }}" class="card-lift flex min-h-16 items-center justify-between gap-2 px-4 py-3"><span class="flex min-w-0 items-center gap-3"><span class="tile flex size-10 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon :name="$icon" class="size-5" /></span><span class="min-w-0"><span class="block truncate text-[14px] leading-5 font-semibold">{{ $label }}</span><span class="block text-[12px] leading-4 text-muted">{{ $desc }}</span></span></span><x-icon name="chevron_right" class="size-[18px] shrink-0 text-muted" /></a>
                    @else
                        <div aria-disabled="true" class="flex min-h-16 items-center gap-3 px-4 py-3 opacity-50"><span class="flex size-10 shrink-0 items-center justify-center rounded-[12px] bg-surface text-muted"><x-icon :name="$icon" class="size-5" /></span><span><span class="block text-[14px] leading-5 font-semibold">{{ $label }}</span><span class="block text-[12px] leading-4 text-muted">Belum tersedia</span></span></div>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.lapangan>
