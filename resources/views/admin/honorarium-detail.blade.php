<x-layouts.admin title="Rincian Honorarium">
    <a class="underline" href="{{ route('admin.honorarium', ['month' => $month]) }}">← Kembali ke ringkasan</a>
    <h2 class="mt-3 text-xl font-semibold">{{ $tutor->name }} · {{ $period->starts_on->translatedFormat('F Y') }}</h2>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <p class="mt-2">Total: <strong>Rp{{ number_format($detail['total'], 0, ',', '.') }}</strong></p>
    <div class="mt-4 overflow-x-auto rounded-card border border-line">
        <table class="w-full text-left">
            <thead class="bg-surface-2"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Komponen</th><th class="px-4 py-3">Sekolah</th><th class="px-4 py-3">Jarak</th><th class="px-4 py-3">Besaran</th><th class="px-4 py-3">Catatan</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($detail['lines'] as $l)
                    <tr>
                        <td class="px-4 py-3">{{ $l['date'] }}</td><td class="px-4 py-3">{{ $l['component'] }}</td><td class="px-4 py-3">{{ $l['school'] }}</td>
                        <td class="px-4 py-3">{{ $l['distance_km'] !== null ? $l['distance_km'].' km' : '—' }}</td>
                        <td class="px-4 py-3">Rp{{ number_format($l['amount'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $l['note'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-muted">Tidak ada baris.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (in_array($period->status->value, ['closed', 'rejected'], true))
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <form method="POST" action="{{ route('admin.honorarium.distance') }}" class="flex flex-col gap-3">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="tutor_id" value="{{ $tutor->id }}">
                <h3 class="font-semibold">Isi jarak belum tersedia</h3>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span><select name="school_id" class="field">@foreach ($schools as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Jarak (km)</span><input type="number" step="0.1" min="0.1" name="km" class="field" required></label>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan</span><input type="text" name="reason" class="field" required></label>
                <button type="submit" class="btn btn-secondary">Simpan jarak dan hitung ulang</button>
            </form>
            <form method="POST" action="{{ route('admin.honorarium.adjust') }}" class="flex flex-col gap-3">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="tutor_id" value="{{ $tutor->id }}">
                <h3 class="font-semibold">Penyesuaian</h3>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Nominal (rupiah, boleh negatif)</span><input type="number" name="amount" class="field" required></label>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan</span><input type="text" name="reason" class="field" required></label>
                <button type="submit" class="btn btn-secondary">Simpan penyesuaian</button>
            </form>
        </div>
    @endif
    @if (count($detail['adjustments']) > 0)
        <h3 class="mt-6 font-semibold">Riwayat penyesuaian</h3>
        <ul class="mt-2 list-disc pl-6">@foreach ($detail['adjustments'] as $a)<li>Rp{{ number_format($a['amount'], 0, ',', '.') }} — {{ $a['reason'] }}</li>@endforeach</ul>
    @endif
    @include('admin.partials.history', ['type' => 'payroll_period', 'id' => $period->id])
</x-layouts.admin>
