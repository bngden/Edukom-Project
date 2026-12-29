{{-- Tabel Admin (desain v2): kartu putih berbingkai. Di HP tiap baris menjadi kartu; isinya sama persis
     dengan Desktop karena tiap <x-admin.td label="..."> menampilkan labelnya sendiri (lihat .admin-table di app.css). --}}
@props(['heads' => [], 'title' => null, 'titleNote' => null, 'right' => []])
<div {{ $attributes->class(['admin-table overflow-hidden rounded-card border border-line bg-white']) }}>
    @if ($title)<h2 class="admin-table-title border-b border-line px-5 py-3.5 text-[15px] font-semibold">{{ $title }}@if ($titleNote)<span class="sr-only">{{ $titleNote }}</span>@endif</h2>@endif
    <table class="w-full border-collapse text-left">
        <thead>
            <tr class="border-b border-line">
                @foreach ($heads as $head)
                    @if ($head === '' || $head === 'Aksi')
                        <th scope="col" class="py-3 pl-3 pr-5 text-right text-[13px] font-semibold whitespace-nowrap text-muted">@if ($head === '')<span class="sr-only">Aksi</span>@else Aksi @endif</th>
                    @else
                        <th scope="col" @class(['px-3 py-3 text-[13px] font-semibold whitespace-nowrap text-muted first:pl-5', 'text-right' => in_array($loop->index, $right, true)])>{{ $head }}</th>
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-line">{{ $slot }}</tbody>
    </table>
</div>
