<x-layouts.admin title="Honorarium">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <form method="GET" action="{{ route('admin.honorarium') }}" class="flex flex-wrap items-end gap-3">
        <x-admin.field label="Bulan"><input type="month" name="month" value="{{ $month }}" class="admin-control tabular-nums"></x-admin.field>
        <x-admin.button type="submit">Tampilkan</x-admin.button>
    </form>

    @if ($rejection)
        <x-admin.alert class="mt-4">Ditolak Owner: {{ $rejection }}. Perbaiki lalu ajukan kembali.</x-admin.alert>
    @endif
    @if ($summary['missing_distance'] > 0)
        <x-admin.alert class="mt-4">{{ $summary['missing_distance'] }} baris uang transportasi belum memiliki jarak. Isi jarak pada rincian tentor sebelum diajukan.</x-admin.alert>
    @endif

    <x-admin.card :title="$period->starts_on->translatedFormat('F Y')" class="mt-4">
        <dl class="grid grid-cols-[180px_1fr] gap-x-4 gap-y-3 max-md:grid-cols-1 max-md:gap-y-1">
            <dt class="text-muted">Status periode</dt><dd><x-admin.status :tone="$period->status->value === 'open' ? 'warning' : 'success'">{{ $period->status->label() }}</x-admin.status></dd>
            @if ($summary['run'])
                <dt class="text-muted">Dihitung</dt><dd class="tabular-nums">{{ $summary['run']->calculated_at->format('d/m/Y H:i') }} · perhitungan ke-{{ $summary['run']->calculation_count }}</dd>
            @endif
            @if ($summary['rows']->isNotEmpty())
                <dt class="text-muted">Total</dt><dd class="font-semibold tabular-nums">Rp{{ number_format($summary['rows']->sum('total'), 0, ',', '.') }}</dd>
            @endif
        </dl>
        <div class="mt-4 flex flex-wrap gap-3 max-md:flex-col">
            @if ($period->status->value === 'awaiting_approval')
                <form method="POST" action="{{ route('admin.honorarium.withdraw') }}" class="contents">@csrf<input type="hidden" name="month" value="{{ $month }}"><x-admin.button type="submit">Tarik pengajuan</x-admin.button></form>
            @endif
            @if ($period->status->value === 'approved')
                <x-admin.button :href="route('admin.honorarium.slips', ['month' => $month])">Lihat slip tentor</x-admin.button>
            @endif
            @if (in_array($period->status->value, ['closed', 'rejected'], true))
                <form method="POST" action="{{ route('admin.honorarium.calculate') }}" class="contents">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month }}">
                    <x-admin.button type="submit" :variant="$summary['run'] ? 'secondary' : 'primary'">{{ $summary['run'] ? 'Hitung ulang' : 'Hitung honorarium' }}</x-admin.button>
                </form>
                @if ($summary['run'] && $summary['can_finalize'])
                    <form method="POST" action="{{ route('admin.honorarium.submit') }}" class="contents">@csrf<input type="hidden" name="month" value="{{ $month }}"><x-admin.button type="submit" variant="primary">Ajukan kepada Owner</x-admin.button></form>
                @endif
            @elseif (! in_array($period->status->value, ['awaiting_approval', 'approved'], true))
                <p class="text-muted">Tutup periode di halaman Periode &amp; Rekap sebelum menghitung honorarium.</p>
            @endif
        </div>
    </x-admin.card>

    @if ($summary['rows']->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Belum ada hasil perhitungan.</p>
    @else
        <x-admin.table :heads="['Tentor', 'Komponen', 'Penyesuaian', 'Total', 'Peringatan']" :right="[2, 3]" class="mt-4">
            @foreach ($summary['rows'] as $r)
                <tr class="align-top">
                    <x-admin.td label="Tentor" strong><a class="text-royal hover:underline" href="{{ route('admin.honorarium.show', ['tutor' => $r['tutor_id'], 'month' => $month]) }}">{{ $r['tutor'] }}</a></x-admin.td>
                    <x-admin.td label="Komponen" class="pay-cell min-w-[280px]">
                        <ul class="pay-parts">
                            @foreach ($r['components'] as $c)
                                <li><span class="pay-name">{{ $c['name'] }}</span><span class="pay-qty">{{ $c['quantity'] }}×</span><span class="pay-amount">Rp{{ number_format($c['amount'], 0, ',', '.') }}</span></li>
                            @endforeach
                        </ul>
                    </x-admin.td>
                    <x-admin.td label="Penyesuaian" class="text-right tabular-nums @if ($r['adjustments'] == 0) text-muted @endif">Rp{{ number_format($r['adjustments'], 0, ',', '.') }}</x-admin.td>
                    <x-admin.td label="Total" class="text-right tabular-nums"><strong class="text-[15px]">Rp{{ number_format($r['total'], 0, ',', '.') }}</strong></x-admin.td>
                    <x-admin.td label="Peringatan" class="pay-warn">
                        @foreach ($r['warnings'] as $w)<div class="text-warning">{{ $w }}</div>@endforeach
                        @if ($r['missing_distance'] > 0)<div class="text-warning">Jarak belum tersedia</div>@endif
                        @if (empty($r['warnings']) && $r['missing_distance'] <= 0)<span class="text-muted">—</span>@endif
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
</x-layouts.admin>
