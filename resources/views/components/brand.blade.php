{{-- Logo resmi: public/favicon.svg (tanda + nama, warna tua) di atas pelat putih agar terbaca di latar biru. --}}
<span {{ $attributes->merge(['class' => 'flex items-center']) }}>
    <span data-wordmark class="flex items-center rounded-control bg-white px-3 py-1.5">
        <img src="{{ asset('favicon.svg') }}" alt="Edukom" class="h-7 w-auto">
    </span>
    {!! str_replace('<svg ', '<svg class="hidden size-9 shrink-0 text-white" aria-hidden="true" data-mark ', file_get_contents(resource_path('svg/brand/edukom-mark-white.svg'))) !!}
</span>
