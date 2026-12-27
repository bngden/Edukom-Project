{{-- Dialog Admin (desain v2): kartu 520px di Desktop, lembar bawah selebar layar di HP. --}}
@props(['id', 'title', 'width' => 520, 'openOnLoad' => false])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul" @if ($openOnLoad) data-open-on-load @endif
        style="--w: {{ $width }}px"
        class="m-auto w-[min(var(--w),calc(100vw-2rem))] max-h-[92vh] overflow-y-auto rounded-card border border-line bg-white p-0 backdrop:bg-ink/50 max-md:mb-0 max-md:max-h-[90vh] max-md:w-full max-md:max-w-none max-md:rounded-b-none max-md:rounded-t-card">
    <div class="flex flex-col gap-5 p-6 max-md:p-5 max-md:pb-6">
        <h2 id="{{ $id }}-judul" class="text-[20px] font-semibold leading-tight">{{ $title }}</h2>
        {{ $slot }}
    </div>
</dialog>
