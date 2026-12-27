<x-layouts.admin title="Honorarium">
    <p class="max-w-[72ch] text-muted">Perhitungan honorarium dari sesi berstatus Sah pada periode yang sudah ditutup. Besaran memakai tarif pada tanggal sesi.</p>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <form method="GET" action="{{ route('admin.honorarium') }}" class="mt-4 flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Bulan</span><input type="month" name="month" value="{{ $month }}" class="field"></label>
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
    </form>
    <div class="mt-4 flex flex-wrap items-center gap-3">
        <strong>{{ $period->starts_on->translatedFormat('F Y') }}</strong>
        <x-chip :tone="$period->status->value === 'open' ? 'warning' : 'success'">{{ $period->status->label() }}</x-chip>
        @if ($summary['run'])
            <span class="text-muted">Dihitung {{ $summary['run']->calculated_at->format('d/m/Y H:i') }} · perhitungan ke-{{ $summary['run']->calculation_count }}</span>
        @endif
    </div>
    @if ($rejection)
        <x-admin.alert class="mt-4">Ditolak Owner: {{ $rejection }}. Perbaiki lalu ajukan kembali.</x-admin.alert>
    @endif
    @if ($period->status->value === 'awaiting_approval')
        <form method="POST" action="{{ route('admin.honorarium.withdraw') }}" class="mt-3">@csrf<input type="hidden" name="month" value="{{ $month }}"><button type="submit" class="btn btn-secondary">Tarik pengajuan</button></form>
    @endif
    @if ($period->status->value === 'approved')
        <a class="btn btn-secondary mt-3 inline-block" href="{{ route('admin.honorarium.slips', ['month' => $month]) }}">Lihat slip tentor</a>
    @endif
    @if (in_array($period->status->value, ['closed', 'rejected'], true))
        <form method="POST" action="{{ route('admin.honorarium.calculate') }}" class="mt-3">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <button type="submit" class="btn btn-primary">{{ $summary['run'] ? 'Hitung ulang' : 'Hitung honorarium' }}</button>
        </form>
        @if ($summary['run'] && $summary['can_finalize'])
            <form method="POST" action="{{ route('admin.honorarium.submit') }}" class="mt-3">@csrf<input type="hidden" name="month" value="{{ $month }}"><button type="submit" class="btn btn-primary">Ajukan kepada Owner</button></form>
        @endif
    @elseif (! in_array($period->status->value, ['awaiting_approval', 'approved'], true))
        <p class="mt-3 text-muted">Tutup periode di halaman Periode &amp; Rekap sebelum menghitung honorarium.</p>
    @endif
    @if ($summary['missing_distance'] > 0)
        <x-admin.alert class="mt-4">{{ $summary['missing_distance'] }} baris uang transportasi belum memiliki jarak. Isi jarak pada rincian tentor sebelum diajukan.</x-admin.alert>
    @endif
    @if ($summary['rows']->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada hasil perhitungan.</p>
    @else
        <div class="mt-4 overflow-x-auto rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="bg-surface-2"><tr><th class="px-4 py-3">Tentor</th><th class="px-4 py-3">Komponen</th><th class="px-4 py-3">Penyesuaian</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Peringatan</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($summary['rows'] as $r)
                        <tr>
                            <td class="px-4 py-3"><a class="underline" href="{{ route('admin.honorarium.show', ['tutor' => $r['tutor_id'], 'month' => $month]) }}">{{ $r['tutor'] }}</a></td>
                            <td class="px-4 py-3">@foreach ($r['components'] as $c)<div>{{ $c['name'] }}: {{ $c['quantity'] }} × = Rp{{ number_format($c['amount'], 0, ',', '.') }}</div>@endforeach</td>
                            <td class="px-4 py-3">Rp{{ number_format($r['adjustments'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3"><strong>Rp{{ number_format($r['total'], 0, ',', '.') }}</strong></td>
                            <td class="px-4 py-3">@foreach ($r['warnings'] as $w)<div class="text-warning">{{ $w }}</div>@endforeach @if ($r['missing_distance'] > 0)<div class="text-warning">Jarak belum tersedia</div>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
