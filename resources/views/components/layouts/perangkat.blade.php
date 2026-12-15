@props(['title'])
<x-layouts.base :title="$title">
    <header class="flex h-[72px] items-center justify-between bg-royal px-4">
        <x-brand />
        <a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center gap-1 rounded-control px-3 text-[14px] font-medium text-white hover:bg-white/10"><x-icon name="home" class="size-5" />Beranda</a>
    </header>
    <main class="mx-auto w-full max-w-[640px] px-4 pt-6 pb-16 break-words md:max-w-[880px]">
        <h1 class="mb-4 text-[22px] leading-7 font-extrabold tracking-tight">{{ $title }}</h1>
        {{ $slot }}
    </main>
</x-layouts.base>
