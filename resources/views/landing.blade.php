@php
    $wa = 'https://wa.me/6289650616979';
    $maps = 'https://maps.app.goo.gl/fnbgHzDVzHC1LYPs9';
    $portal = auth()->check() ? route('beranda') : route('login');
    $sekolah = [
        ['SDN 1 Wates', 'Kulon Progo'], ['SDN Pengasih', 'Kulon Progo'], ['SDN Sentolo', 'Kulon Progo'], ['SDN Temon', 'Kulon Progo'],
        ['SDN Lendah', 'Kulon Progo'], ['SDN Kokap', 'Kulon Progo'], ['SDN Moyudan', 'Sleman'],
    ];
    $layanan = [
        ['01', 'Penempatan Tentor Tetap', 'Pengajar IT ditugaskan sesuai jadwal sekolah, lengkap dengan mekanisme tentor pengganti bila berhalangan.'],
        ['02', 'Modul Ajar Tingkat SD', 'Materi praktik komputer disusun bertahap per jenjang kelas agar siswa langsung menguasai keterampilan dasar.'],
        ['03', 'Presensi & Laporan Kelas', 'Setiap sesi tatap muka tercatat oleh tentor di lokasi sekolah beserta kehadiran siswa dan catatan materi.'],
    ];
    $fotoKantor = asset('images/landing/kantor.jpg');
    $btnWa = 'lp-btn inline-flex items-center justify-center gap-2 rounded-full bg-[#0f766e] px-6 py-3 text-[14px] leading-5 font-semibold text-white';
    $btnLine = 'lp-btn inline-flex items-center justify-center gap-1.5 rounded-full border border-royal bg-white px-5 py-3 text-[14px] leading-5 font-semibold text-royal hover:bg-royal-50';
    $eyebrow = 'font-mono text-[11px] leading-[14px] font-medium tracking-[0.08em] text-jingga-700 uppercase';
    $menu = [['#layanan', 'Layanan'], ['#sekolah-mitra', 'Sekolah Mitra'], ['#kontak', 'Kontak']];
    $stat = [
        ['2009', 'Berdiri di Sleman', 'Tahun berdiri di Sleman, DIY', 'text-royal', ['to' => 2009, 'from' => 'now', 'dur' => 2400]],
        ['37', 'Sekolah Mitra DIY', 'Sekolah Dasar mitra aktif', 'text-jingga', ['to' => 37, 'from' => 0, 'dur' => 1500]],
        ['22', 'Tentor IT aktif', 'Tentor IT bertugas lapangan', 'text-royal', ['to' => 22, 'from' => 0, 'dur' => 1500]],
        ['1×/mg', 'Jadwal rutin sekolah', 'Pertemuan rutin tiap sekolah', 'text-ink', null],
    ];
@endphp
<x-layouts.base title="CV. Edukom Jaya Abadi — Pengajar TIK untuk Sekolah Dasar di Yogyakarta">
    <script>document.documentElement.classList.add('lp-js')</script>
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])

    <div data-landing class="flex min-h-screen flex-col bg-surface font-sans text-ink">
        {{-- Header --}}
        <header data-header class="lp-header sticky top-0 z-40 w-full border-b border-line bg-surface">
            <div class="mx-auto flex h-16 max-w-[1200px] items-center justify-between gap-4 px-4 md:h-[76px] md:px-6">
                <a href="#top" class="lp-logo shrink-0" aria-label="Edukom Jaya Abadi, ke atas">
                    <img src="{{ asset('images/landing/logo.svg') }}" alt="Edukom Jaya Abadi" class="h-8 w-auto md:h-10">
                </a>

                <nav aria-label="Navigasi utama" class="hidden items-center gap-6 md:flex">
                    @foreach ($menu as [$href, $label])
                        <a href="{{ $href }}" class="lp-link text-[14px] leading-5 font-semibold text-ink transition-colors hover:text-royal">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex shrink-0 items-center gap-2">
                    <a href="{{ $portal }}" class="{{ $btnLine }} !px-4 !py-2 md:!px-5">Masuk<span class="hidden md:inline">&nbsp;Portal</span></a>
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="lp-btn hidden items-center rounded-full bg-[#0f766e] px-5 py-2 text-[14px] leading-5 font-semibold text-white md:inline-flex">Hubungi Kami</a>
                    <button type="button" data-menu-btn aria-label="Buka menu navigasi" aria-expanded="false"
                        class="lp-btn flex size-9 items-center justify-center rounded-[12px] border border-line bg-white text-ink md:hidden">
                        <span data-icon-open><x-icon name="menu" /></span>
                        <span data-icon-close class="hidden"><x-icon name="close" /></span>
                    </button>
                </div>
            </div>
            <nav data-menu hidden aria-label="Navigasi ponsel" class="flex flex-col gap-1 border-t border-line bg-white px-4 py-3 md:hidden">
                @foreach ($menu as [$href, $label])
                    <a href="{{ $href }}" class="rounded-[12px] px-2 py-2.5 text-[14px] leading-5 font-semibold text-ink transition-colors hover:bg-royal-50">{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        <main id="top" class="flex-1">
            <div class="mx-auto flex max-w-[1200px] flex-col gap-10 px-4 py-8 md:gap-14 md:px-6 md:py-12">

                {{-- Ringkasan --}}
                <section aria-label="Ringkasan perusahaan" class="grid items-center gap-8 lg:grid-cols-12 lg:gap-6">
                    <div class="flex flex-col gap-4 lg:col-span-7" data-reveal>
                        <span class="{{ $eyebrow }}">CV. Edukom Jaya Abadi · Est. 2009</span>
                        <h1 class="text-[30px] leading-9 font-extrabold tracking-[-0.02em] text-balance lg:text-[52px] lg:leading-[58px] lg:tracking-[-0.03em]" aria-label="Pengajar TIK untuk Sekolah Dasar di Yogyakarta.">
                            <span aria-hidden="true">Pengajar TIK untuk<br class="hidden lg:block"> Sekolah Dasar di
                                <span class="relative inline-block whitespace-nowrap">
                                    <span class="invisible">Yogyakarta.</span>
                                    <span class="absolute top-0 left-0 text-royal"><span data-typewriter="Yogyakarta">Yogyakarta</span><span class="text-ink">.</span><span class="lp-caret"></span></span></span>
                            </span>
                        </h1>
                        <p class="max-w-prose text-[14px] leading-[22px] text-pretty text-muted lg:text-[16px] lg:leading-[26px]">
                            Menempatkan 22 tentor IT aktif ke 37 sekolah dasar mitra di Kulon Progo dan Sleman setiap minggu, lengkap dengan modul ajar dan pelaporan kelas.
                        </p>
                        <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:flex-wrap sm:items-center">
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="{{ $btnWa }}">Hubungi via WhatsApp (0896-5061-6979)</a>
                            <a href="#sekolah-mitra" class="{{ $btnLine }}">Lihat 37 Sekolah Mitra <span class="lp-arrow" aria-hidden="true">→</span></a>
                        </div>
                    </div>

                    <div class="lg:col-span-5" data-reveal style="--d: 120ms">
                        <figure class="lp-card flex flex-col gap-2 rounded-[16px] border border-royal bg-royal p-2 md:p-3">
                            <div class="flex items-center justify-between px-1" aria-hidden="true">
                                <span class="font-mono text-[11px] font-medium tracking-[0.08em] text-white/75 uppercase">Dokumentasi lapangan</span>
                                <span class="grid grid-cols-2 gap-1">
                                    <span class="size-1.5 rounded-[2px] bg-jingga"></span><span class="size-1.5 rounded-[2px] bg-white/30"></span>
                                    <span class="size-1.5 rounded-[2px] bg-white/30"></span><span class="size-1.5 rounded-[2px] bg-jingga"></span>
                                </span>
                            </div>
                            <div class="overflow-hidden rounded-[12px] bg-white">
                                <img src="{{ asset('images/landing/dokumentasi-2.jpg') }}" alt="Siswa sekolah dasar belajar komputer di kelas TIK bersama tentor Edukom" width="1171" height="877" fetchpriority="high"
                                    class="h-[190px] w-full object-cover transition-transform duration-500 hover:scale-105 lg:h-[290px]">
                            </div>
                            <figcaption class="flex items-center justify-between gap-2 px-1 py-0.5">
                                <span class="font-mono text-[11px] font-medium tracking-[0.08em] text-white uppercase">Moyudan, Sleman · Operasi sejak 2009</span>
                                <span class="lp-pulse size-2 shrink-0 rounded-[2px] bg-jingga" aria-hidden="true"></span>
                            </figcaption>
                        </figure>
                    </div>
                </section>

                {{-- Statistik --}}
                <section aria-label="Statistik operasional" data-reveal class="lp-card grid grid-cols-2 overflow-hidden rounded-[16px] border border-line bg-white lg:grid-cols-4">
                    @foreach ($stat as $i => [$val, $short, $label, $color, $count])
                        <div class="flex flex-col gap-1 border-line p-4 {{ $i % 2 === 0 ? 'border-r' : '' }} {{ $i < 2 ? 'border-b lg:border-b-0' : '' }} {{ $i < 3 ? 'lg:border-r' : 'lg:border-r-0' }}">
                            <span class="text-[28px] leading-8 font-extrabold tracking-tight tabular-nums lg:text-[36px] lg:leading-10 {{ $color }}"
                                @if ($count) data-count-to="{{ $count['to'] }}" data-count-from="{{ $count['from'] }}" data-count-duration="{{ $count['dur'] }}" @endif>{{ $val }}</span>
                            <span class="text-[12px] leading-4 text-muted lg:text-[14px] lg:leading-5"><span class="lg:hidden">{{ $short }}</span><span class="hidden lg:inline">{{ $label }}</span></span>
                        </div>
                    @endforeach
                </section>

                {{-- Sekolah mitra --}}
                <section id="sekolah-mitra" aria-label="Sekolah mitra" class="flex flex-col gap-4">
                    <div class="flex max-w-prose flex-col gap-2" data-reveal>
                        <span class="{{ $eyebrow }}">Jejaring sekolah mitra</span>
                        <h2 class="text-[24px] leading-8 font-bold tracking-[-0.02em] lg:text-[32px] lg:leading-10"><span class="lg:hidden">37 Sekolah Mitra</span><span class="hidden lg:inline">37 Sekolah Dasar di Kulon Progo &amp; Sleman</span></h2>
                        <p class="hidden text-[14px] leading-[22px] text-pretty text-muted lg:block lg:text-[16px] lg:leading-[26px]">
                            Sebanyak 36 sekolah mitra berada di Kabupaten Kulon Progo dan 1 sekolah di Kabupaten Sleman—seluruhnya menjalankan kelas TIK mingguan bersama tim pengajar kami.
                        </p>
                    </div>
                    <div class="flex gap-2 lg:hidden" role="group" aria-label="Saring sekolah menurut kabupaten">
                        <button type="button" data-filter="kulon" aria-pressed="true" class="lp-chip is-active">Kulon Progo (36)</button>
                        <button type="button" data-filter="sleman" aria-pressed="false" class="lp-chip">Sleman (1)</button>
                    </div>
                    <div class="grid grid-cols-2 items-stretch gap-3 lg:grid-cols-4">
                        @foreach ($sekolah as $i => [$nama, $kab])
                            <article data-reveal data-kab="{{ $kab === 'Sleman' ? 'sleman' : 'kulon' }}" style="--d: {{ ($i % 4) * 70 }}ms" class="lp-card flex h-full items-start gap-2 rounded-[12px] border border-line bg-white p-3 lg:gap-3 lg:p-4">
                                <x-icon name="school" class="lp-icon mt-0.5 text-royal" />
                                <div class="flex flex-col gap-0.5">
                                    <h3 class="text-[14px] leading-5 font-semibold text-ink lg:text-[16px] lg:leading-[22px]">{{ $nama }}</h3>
                                    <span class="font-mono text-[10px] lg:text-[11px] font-medium tracking-[0.08em] text-muted uppercase">{{ $kab }}</span>
                                </div>
                            </article>
                        @endforeach
                        <article data-reveal data-kab="kulon" style="--d: 210ms" class="lp-card flex h-full flex-col justify-between gap-2 rounded-[12px] border border-royal bg-royal p-3 text-white lg:p-4">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-[11px] font-medium tracking-[0.08em] text-white/75 uppercase">Mitra aktif</span>
                                <span class="lp-pulse size-2 shrink-0 rounded-[2px] bg-jingga" aria-hidden="true"></span>
                            </div>
                            <h3 class="text-[14px] leading-5 font-semibold lg:text-[16px] lg:leading-[22px]">+30 Sekolah Lainnya</h3>
                        </article>
                    </div>
                </section>

                {{-- Layanan --}}
                <section id="layanan" aria-label="Ruang lingkup layanan" class="flex flex-col gap-4">
                    <div class="flex flex-col gap-2" data-reveal>
                        <span class="{{ $eyebrow }}">Ruang lingkup layanan</span>
                        <h2 class="text-[24px] leading-8 font-bold tracking-[-0.02em] lg:text-[32px] lg:leading-10">Standar Pengajaran &amp; Pelaporan Terpadu</h2>
                    </div>
                    <div class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-3">
                        @foreach ($layanan as $i => [$no, $judul, $isi])
                            <article data-reveal style="--d: {{ $i * 100 }}ms" class="lp-card flex h-full flex-col gap-3 rounded-[16px] border border-line bg-white p-6">
                                <span class="font-mono text-[11px] font-medium tracking-[0.08em] text-jingga-700">{{ $no }}</span>
                                <h3 class="text-[18px] leading-6 font-extrabold tracking-tight">{{ $judul }}</h3>
                                <p class="text-[16px] leading-[26px] text-pretty text-muted">{{ $isi }}</p>
                            </article>
                        @endforeach
                    </div>
                </section>

                {{-- Kontak --}}
                <section id="kontak" aria-label="Kemitraan sekolah dan kantor pusat" class="lp-card grid items-center gap-6 rounded-[16px] border border-line bg-white p-5 md:p-6 lg:grid-cols-2" data-reveal>
                    <div class="flex flex-col gap-3">
                        <span class="{{ $eyebrow }}">Kerja sama sekolah</span>
                        <h2 class="text-[24px] leading-8 font-bold tracking-[-0.02em] lg:text-[32px] lg:leading-10">Tertarik Bermitra<br>dengan Edukom?</h2>
                        <p class="max-w-prose text-[14px] leading-[22px] text-pretty text-muted lg:text-[16px] lg:leading-[26px]">
                            Konsultasikan kebutuhan pengajar TIK, perangkat lab, atau jadwal tatap muka sekolah Anda bersama tim admin kami.
                        </p>
                        <div class="flex w-full max-w-[360px] flex-col gap-2 pt-1">
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="{{ $btnWa }} w-full !px-5">Chat WhatsApp · 0896-5061-6979</a>
                            <a href="mailto:info@edukom.id" class="lp-btn flex w-full items-center justify-center gap-2 rounded-full border border-royal/25 bg-royal-50 px-5 py-2.5 text-[14px] leading-5 font-semibold text-royal hover:border-royal">
                                <x-icon name="mail" class="size-[18px]" /> Email Bisnis · info@edukom.id
                            </a>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3">
                        <div class="overflow-hidden rounded-[12px] border border-line bg-surface">
                            <img src="{{ $fotoKantor }}" alt="Tampak depan kantor CV. Edukom Jaya Abadi" width="1171" height="877" loading="lazy" class="h-[200px] w-full object-cover transition-transform duration-500 hover:scale-105 lg:h-[240px]">
                        </div>
                        <a href="{{ $maps }}" target="_blank" rel="noopener noreferrer"
                            class="lp-btn group flex items-start gap-3 rounded-[12px] border border-line bg-surface p-3 text-left hover:border-royal"
                            aria-label="Buka alamat kantor pusat di Google Maps">
                            <x-icon name="location_on" class="mt-0.5 text-jingga" />
                            <span class="flex flex-1 flex-col gap-0.5">
                                <span class="text-[14px] leading-5 font-semibold text-ink">Kantor Pusat CV. Edukom Jaya Abadi</span>
                                <span class="text-[14px] leading-5 text-pretty text-muted">Kaliurang, Sumberagung, Kec. Moyudan, Kab. Sleman, D.I. Yogyakarta 55563</span>
                                <span class="mt-1 inline-flex items-center gap-1 text-[12px] leading-4 font-semibold text-royal">Buka di Google Maps <span class="lp-arrow" aria-hidden="true">→</span></span>
                            </span>
                        </a>
                    </div>
                </section>
            </div>
        </main>

        <footer class="w-full bg-royal text-white">
            <div class="mx-auto flex max-w-[1200px] flex-col gap-6 px-4 pt-8 pb-6 md:px-6 lg:pt-10">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between lg:gap-10">
                    <div class="flex items-start justify-between gap-4 lg:justify-start lg:gap-8">
                        <div class="flex flex-col gap-2">
                            <img src="{{ asset('images/landing/logo-putih.svg') }}" alt="Edukom Jaya Abadi" class="h-8 w-auto self-start">
                            <p class="text-[14px] leading-5 text-balance text-white/80">Cerdas Digital Sejak Dini · Mitra Sekolah Dasar Yogyakarta</p>
                        </div>
                        <span class="mt-1 grid shrink-0 grid-cols-2 gap-1" aria-hidden="true">
                            <span class="size-1.5 rounded-[2px] bg-jingga"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span>
                            <span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="size-1.5 rounded-[2px] bg-jingga"></span>
                        </span>
                    </div>

                    <div class="lp-card flex items-center justify-between gap-4 rounded-[16px] border border-white/15 bg-white/10 p-4 lg:w-[440px]">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-mono text-[11px] leading-[14px] font-medium tracking-[0.08em] text-white/75 uppercase">Akses internal</span>
                            <span class="text-[16px] leading-[22px] font-semibold">Portal Tentor &amp; Admin</span>
                        </div>
                        <a href="{{ $portal }}" class="lp-btn inline-flex shrink-0 items-center gap-1.5 rounded-full bg-jingga px-5 py-2.5 text-[14px] leading-5 font-semibold text-ink">Masuk <span class="lp-arrow" aria-hidden="true">→</span></a>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 border-t border-white/15 pt-5 lg:max-w-md">
                    <div class="flex flex-col gap-2">
                        <span class="font-mono text-[11px] leading-[14px] font-medium tracking-[0.08em] text-white/65 uppercase">Navigasi</span>
                        <a href="#layanan" class="lp-flink text-[14px] leading-5 text-white/90">Layanan TIK</a>
                        <a href="#sekolah-mitra" class="lp-flink text-[14px] leading-5 text-white/90">37 Sekolah Mitra</a>
                        <a href="#kontak" class="lp-flink text-[14px] leading-5 text-white/90">Kerja Sama</a>
                    </div>
                    <div class="flex flex-col gap-2">
                        <span class="font-mono text-[11px] leading-[14px] font-medium tracking-[0.08em] text-white/65 uppercase">Kontak</span>
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="lp-flink text-[14px] leading-5 text-white/90 tabular-nums">0896-5061-6979</a>
                        <a href="mailto:info@edukom.id" class="lp-flink text-[14px] leading-5 text-white/90">info@edukom.id</a>
                        <span class="text-[14px] leading-5 text-white/75">Moyudan, Sleman</span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-white/15 pt-4 font-mono text-[11px] leading-4 tracking-[0.04em] text-white/75">
                    <span>© {{ now()->year }} CV. Edukom Jaya Abadi</span>
                    <span class="uppercase">Est. 2009</span>
                </div>
            </div>
        </footer>
    </div>
</x-layouts.base>
