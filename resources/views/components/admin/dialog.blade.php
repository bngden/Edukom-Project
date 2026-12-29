{{-- Dialog Admin (desain v2): kartu 520px di Desktop, lembar bawah selebar layar di HP. --}}
@props(['id', 'title', 'width' => 520, 'openOnLoad' => false, 'sheet' => true, 'tall' => false])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul" @if ($openOnLoad) data-open-on-load @endif
        style="--w: {{ $width }}px"
        class="m-auto w-[min(var(--w),calc(100vw-2rem))] overflow-hidden rounded-card border border-line bg-white p-0 backdrop:bg-ink/50 {{ $sheet ? 'max-md:mb-0 max-md:w-full max-md:max-w-none max-md:rounded-b-none max-md:rounded-t-card' : 'max-md:w-[min(358px,calc(100vw-2rem))]' }}">
    <div class="admin-dialog-body flex max-h-[92vh] flex-col gap-5 overflow-y-auto p-6 max-md:max-h-[90vh] max-md:p-5 max-md:pb-6">
        <h2 id="{{ $id }}-judul" class="text-[20px] font-semibold leading-tight {{ $sheet ? '' : 'max-md:text-[18px]' }} {{ $tall ? 'sticky top-0 z-10 -mx-6 -mt-6 border-b border-line bg-white px-6 pb-3 pt-6 max-md:-mx-5 max-md:-mt-5 max-md:px-5 max-md:pt-5' : '' }}">{{ $title }}</h2>
        {{ $slot }}
    </div>
</dialog>
