{{--
    Halaman kerangka: dipakai semua menu Admin yang modulnya belum dibangun. Isi diambil dari
    App\Domain\Admin\AdminMenu, bukan ditulis ulang per halaman, dan tidak memuat data tiruan.
--}}
<x-layouts.admin :title="$item['label']">
    <div class="mx-auto max-w-2xl py-6 text-center sm:py-10">
        <span class="inline-flex size-14 items-center justify-center rounded-full bg-quiet text-muted">
            <x-icon :name="$item['icon']" class="size-7" />
        </span>

        <h2 class="mt-5 text-[16px] leading-6 font-semibold">{{ $item['title'] }}</h2>

        @if ($item['srs'])
            <p class="mt-1 text-caption text-muted">Kebutuhan {{ $item['srs'] }}</p>
        @endif

        <p class="mt-4 text-muted">
            Halaman ini belum tersedia.
            @if ($item['waiting'])
                Menunggu {{ $item['waiting'] }}.
            @endif
        </p>

        <a href="{{ route('admin.beranda') }}" class="btn btn-secondary mt-6 inline-flex">
            <x-icon name="chevron_left" class="size-[18px]" />Kembali ke Beranda
        </a>
    </div>
</x-layouts.admin>
