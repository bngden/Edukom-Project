{{-- Tab teks bergaris bawah (desain v2).
     Mode panel (bawaan): memilih panel [data-tab-panel] lewat #fragment, diatur data-tabs di app.js; tanpa JS semua panel tampil.
     Mode tautan: beri `:urls` (id => url) dan `active`; tiap tab menjadi tautan biasa ke route yang sudah ada. --}}
@props(['tabs', 'label' => 'Tab', 'default' => null, 'urls' => null, 'active' => null])
@php($linked = $urls !== null)
<div role="tablist" aria-label="{{ $label }}" @unless ($linked) data-tabs data-default="{{ $default ?? array_key_first($tabs) }}" @endunless
     class="flex items-center gap-6 overflow-x-auto overflow-y-hidden [scrollbar-width:none] border-b border-line max-md:gap-6">
    @foreach ($tabs as $id => $text)
        <a role="tab" href="{{ $linked ? $urls[$id] : '#'.$id }}" @unless ($linked) data-tab="{{ $id }}" @endunless
           aria-selected="{{ $linked && $active === $id ? 'true' : 'false' }}"
           class="inline-flex min-h-[44px] shrink-0 items-center border-b-2 border-transparent text-[14px] font-medium whitespace-nowrap text-muted hover:text-ink aria-selected:border-royal aria-selected:font-semibold aria-selected:text-royal">{{ $text }}</a>
    @endforeach
</div>
