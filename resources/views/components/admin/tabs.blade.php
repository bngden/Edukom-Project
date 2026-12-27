{{-- Tab teks bergaris bawah (desain v2). Tanpa rute baru: tab memilih bagian halaman lewat #fragment,
     diatur oleh data-tabs di resources/js/app.js. Tanpa JS kedua bagian tampil berurutan. --}}
@props(['tabs', 'label' => 'Tab', 'default' => null])
<div role="tablist" aria-label="{{ $label }}" data-tabs data-default="{{ $default ?? array_key_first($tabs) }}" class="flex items-center gap-6 border-b border-line">
    @foreach ($tabs as $id => $text)
        <a role="tab" href="#{{ $id }}" data-tab="{{ $id }}" aria-selected="false"
           class="inline-flex min-h-[44px] items-center border-b-2 border-transparent text-[14px] font-medium whitespace-nowrap text-muted hover:text-ink aria-selected:border-royal aria-selected:font-semibold aria-selected:text-royal">{{ $text }}</a>
    @endforeach
</div>
