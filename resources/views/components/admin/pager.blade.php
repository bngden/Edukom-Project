{{-- Penomoran Admin (desain v2): "1-4 dari 4  Sebelumnya  Berikutnya". Menerima paginator; `count` mengganti jumlah bila daftar disaring setelah dimuat. --}}
@props(['paginator', 'count' => null])
@php($shown = $count ?? $paginator->count())
<div class="flex items-center justify-end gap-5 pt-1 text-[13px]">
    <span class="tabular-nums text-muted">{{ $shown > 0 ? $paginator->firstItem().'-'.($paginator->firstItem() + $shown - 1) : '0' }} dari {{ $paginator->total() }}</span>
    @if ($paginator->previousPageUrl())
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[44px] items-center font-medium text-muted hover:text-royal">Sebelumnya</a>
    @else
        <span class="inline-flex min-h-[44px] items-center text-muted/50">Sebelumnya</span>
    @endif
    @if ($paginator->nextPageUrl())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-[44px] items-center font-medium text-muted hover:text-royal">Berikutnya</a>
    @else
        <span class="inline-flex min-h-[44px] items-center text-muted/50">Berikutnya</span>
    @endif
</div>
