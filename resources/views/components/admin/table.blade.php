{{-- Tabel Admin (desain v2): kartu putih berbingkai. Di HP tiap baris menjadi kartu; isinya sama persis
     dengan Desktop karena tiap <x-admin.td label="..."> menampilkan labelnya sendiri (lihat .admin-table di app.css). --}}
@props(['heads' => []])
<div {{ $attributes->class(['admin-table overflow-hidden rounded-card border border-line bg-white']) }}>
    <table class="w-full border-collapse text-left">
        <thead>
            <tr class="border-b border-line">
                @foreach ($heads as $head)
                    @if ($head === '')
                        <th scope="col" class="py-3 pl-3 pr-5 text-right"><span class="sr-only">Aksi</span></th>
                    @else
                        <th scope="col" class="px-3 py-3 text-[13px] font-semibold whitespace-nowrap text-muted first:pl-5">{{ $head }}</th>
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-line">{{ $slot }}</tbody>
    </table>
</div>
