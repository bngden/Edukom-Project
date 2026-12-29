<x-layouts.admin title="Pembayaran Honorarium">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-admin.field label="Bulan"><input type="month" name="month" value="{{ $month }}" class="admin-control tabular-nums"></x-admin.field>
        <x-admin.button type="submit">Tampilkan</x-admin.button>
        <x-admin.button :href="route('admin.pembayaran.export', ['month' => $month])">Ekspor CSV</x-admin.button>
        @if ($rows !== [])<x-admin.button type="button" onclick="window.print()">Cetak rekap</x-admin.button>@endif
    </form>

    @if ($rows === [])
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Belum ada honorarium yang disetujui Owner pada periode ini.</p>
    @else

        @php
            $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
            $bayar = collect($payments)->reject(fn ($x) => $x->voided_at)->groupBy('tutor_id');
            $dicetak = 'Dicetak oleh '.(auth()->user()->name ?? 'Admin').', '.now()->translatedFormat('j F Y').' pukul '.now()->format('H.i');
        @endphp
        <section id="cetak" aria-hidden="true">
            <x-cetak.kop title="Rekap Pembayaran Honorarium" :dicetak="$dicetak" :landscape="true" />
            <dl class="meta">
                <dt>Periode</dt><dd>{{ $period->starts_on->translatedFormat('F Y') }}</dd>
                <dt>Rencana tanggal pembayaran</dt><dd>{{ $period->planned_pay_on ? $period->planned_pay_on->translatedFormat('j F Y') : 'Belum ditentukan' }}</dd>
            </dl>
            <table>
                <thead><tr><th>No</th><th>Tentor</th><th>Rekening</th><th>Disetujui</th><th>Dibayar</th><th>Sisa</th><th>Tanggal bayar</th><th>Cara</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($rows as $r)
                        @php $bt = $bayar->get($r['tutor_id'], collect()); @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td><td>{{ $r['tutor'] }}</td><td>{{ $r['bank'] ?? 'Belum diisi' }}</td>
                            <td>{{ $rp($r['approved']) }}</td><td>{{ $rp($r['paid']) }}</td><td>{{ $rp($r['remaining']) }}</td>
                            <td>{{ $bt->isEmpty() ? '-' : $bt->sortByDesc('paid_on')->first()->paid_on->translatedFormat('j F Y') }}</td>
                            <td>{{ $bt->isEmpty() ? '-' : $bt->map(fn ($x) => $x->method->label())->unique()->implode(', ') }}</td>
                            <td>{{ $r['status_label'] }}</td>
                        </tr>
                    @endforeach
                    <tr class="jumlah"><td colspan="3">Jumlah</td><td>{{ $rp(collect($rows)->sum('approved')) }}</td><td>{{ $rp(collect($rows)->sum('paid')) }}</td><td>{{ $rp(collect($rows)->sum('remaining')) }}</td><td colspan="3"></td></tr>
                </tbody>
            </table>
            <div class="ttd">
                <div><p>&nbsp;</p><p>Admin Edukom</p><div class="ruang"></div><p class="nama">{{ auth()->user()->name ?? '' }}</p></div>
                <div><p>Yogyakarta, {{ now()->translatedFormat('j F Y') }}</p><p>Pimpinan Edukom</p><div class="ruang"></div><p class="nama">&nbsp;</p></div>
            </div>
        </section>

        <x-admin.card title="Rencana pembayaran" class="mt-4">
            <form method="POST" action="{{ route('admin.pembayaran.plan') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <x-admin.field label="Rencana tanggal pembayaran"><input type="date" name="planned_pay_on" value="{{ $period->planned_pay_on?->toDateString() }}" class="admin-control tabular-nums" required></x-admin.field>
                <x-admin.button type="submit">Simpan rencana</x-admin.button>
            </form>
        </x-admin.card>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 max-md:flex-col max-md:items-stretch">
            <p class="text-[13px] text-muted tabular-nums"><span id="pay-count">0</span> dipilih</p>
            <div class="flex gap-3 max-md:flex-col">
                <x-admin.button data-dialog-open="catat-transfer" commandfor="catat-transfer" command="show-modal">Catat transfer tentor terpilih</x-admin.button>
                <x-admin.button variant="primary" data-dialog-open="catat-pembayaran" commandfor="catat-pembayaran" command="show-modal">Catat pembayaran</x-admin.button>
            </div>
        </div>

        <x-admin.table :heads="['Transfer', 'Tentor', 'Disetujui', 'Dibayar', 'Sisa', 'Status', 'Rekening']" class="mt-3">
            @foreach ($rows as $i => $r)
                <tr>
                    <x-admin.td label="Transfer">@if ($r['remaining'] > 0)<input type="checkbox" form="transfer-massal" name="items[{{ $i }}][tutor_id]" value="{{ $r['tutor_id'] }}" class="size-4 accent-royal" aria-label="Pilih {{ $r['tutor'] }}">@endif</x-admin.td>
                    <x-admin.td label="Tentor" strong>{{ $r['tutor'] }}</x-admin.td>
                    <x-admin.td label="Disetujui" class="tabular-nums">Rp{{ number_format($r['approved'], 0, ',', '.') }}</x-admin.td>
                    <x-admin.td label="Dibayar" class="tabular-nums">Rp{{ number_format($r['paid'], 0, ',', '.') }}</x-admin.td>
                    <x-admin.td label="Sisa" class="tabular-nums">Rp{{ number_format($r['remaining'], 0, ',', '.') }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="\App\Enums\PayoutStatus::from($r['status'])->tone()">{{ $r['status_label'] }}</x-admin.status></x-admin.td>
                    <x-admin.td label="Rekening">{{ $r['bank'] ?? 'Belum diisi' }}</x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>

        @if (count($payments) > 0)
            <x-admin.table title="Riwayat pembayaran" :heads="['Tanggal', 'Tentor', 'Nominal', 'Cara', 'Keterangan', '']" class="mt-5">
                @foreach ($payments as $x)
                    <tr>
                        <x-admin.td label="Tanggal" class="tabular-nums">{{ $x->paid_on->format('d/m/Y') }}</x-admin.td>
                        <x-admin.td label="Tentor" strong>{{ $x->tutor->name }}</x-admin.td>
                        <x-admin.td label="Nominal" class="tabular-nums">Rp{{ number_format($x->amount, 0, ',', '.') }}</x-admin.td>
                        <x-admin.td label="Cara">{{ $x->method->label() }}</x-admin.td>
                        <x-admin.td label="Keterangan">@if ($x->voided_at)<span class="text-danger">Dibatalkan: {{ $x->void_reason }}</span>@else—@endif</x-admin.td>
                        <x-admin.td label="" :actions="true">@unless ($x->voided_at)<x-admin.button variant="link-danger" class="min-h-[44px]" data-dialog-open="batal-{{ $x->id }}" commandfor="batal-{{ $x->id }}" command="show-modal">Batalkan</x-admin.button>@endunless</x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @else
            <p class="mt-5 text-muted">Belum ada catatan pembayaran.</p>
        @endif

        <x-admin.dialog id="catat-transfer" title="Catat transfer tentor terpilih">
            <form id="transfer-massal" method="POST" action="{{ route('admin.pembayaran.bulk') }}" class="flex flex-col gap-5">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <x-admin.field label="Tanggal transfer"><input type="date" name="paid_on" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="admin-control tabular-nums" required></x-admin.field>
                <x-admin.field label="Catatan bukti"><input type="text" name="proof_note" class="admin-control" maxlength="255"></x-admin.field>
                <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Catat transfer tentor terpilih (lunas sisa)</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>

        <x-admin.dialog id="catat-pembayaran" title="Catat pembayaran satu tentor">
            <form method="POST" action="{{ route('admin.pembayaran.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <x-admin.field label="Tentor"><select name="tutor_id" class="admin-control">@foreach ($rows as $r)<option value="{{ $r['tutor_id'] }}">{{ $r['tutor'] }}</option>@endforeach</select></x-admin.field>
                <x-admin.field label="Tanggal pembayaran"><input type="date" name="paid_on" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="admin-control tabular-nums" required></x-admin.field>
                <x-admin.field label="Nominal (kosong = lunasi sisa)"><input type="number" name="amount" min="1" class="admin-control tabular-nums"></x-admin.field>
                <x-admin.field label="Cara"><select name="method" class="admin-control"><option value="transfer">Transfer</option><option value="cash">Tunai</option></select></x-admin.field>
                <x-admin.field label="Bukti pembayaran (jpg, png, pdf)"><input type="file" name="proof" class="admin-control h-auto py-2" accept=".jpg,.jpeg,.png,.pdf"></x-admin.field>
                <x-admin.field label="Catatan bukti"><input type="text" name="proof_note" class="admin-control" maxlength="255"></x-admin.field>
                <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Catat pembayaran</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>

        @foreach ($payments as $x)
            @unless ($x->voided_at)
                <x-admin.dialog :id="'batal-'.$x->id" title="Batalkan pembayaran">
                    <form method="POST" action="{{ route('admin.pembayaran.void', $x) }}" class="flex flex-col gap-5">
                        @csrf
                        <input type="hidden" name="month" value="{{ $month }}">
                        <p class="-mt-3 text-muted tabular-nums">{{ $x->tutor->name }} · {{ $x->paid_on->format('d/m/Y') }} · Rp{{ number_format($x->amount, 0, ',', '.') }}</p>
                        <x-admin.field label="Alasan pembatalan"><input type="text" name="reason" class="admin-control" required maxlength="2000"></x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Kembali</x-admin.button>
                            <x-admin.button type="submit" variant="danger">Batalkan pembayaran</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endunless
        @endforeach

        <script>
            (() => {
                const out = document.getElementById('pay-count');
                const boxes = document.querySelectorAll('input[name^="items["]');
                const sync = () => { out.textContent = [...boxes].filter((b) => b.checked).length; };
                boxes.forEach((b) => b.addEventListener('change', sync));
                sync();
            })();
        </script>
    @endif
</x-layouts.admin>
