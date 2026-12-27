<x-layouts.admin title="Rincian Honorarium">
    <a class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline" href="{{ route('admin.honorarium', ['month' => $month]) }}">← Kembali ke ringkasan</a>
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    @php $editable = in_array($period->status->value, ['closed', 'rejected'], true); @endphp
    <div class="flex flex-wrap items-start justify-between gap-3 max-md:flex-col">
        <div>
            <h2 class="text-[20px] leading-7 font-semibold">{{ $tutor->name }} · {{ $period->starts_on->translatedFormat('F Y') }}</h2>
            <p class="mt-1 tabular-nums">Total: <strong>Rp{{ number_format($detail['total'], 0, ',', '.') }}</strong></p>
        </div>
        @if ($editable)
            <div class="flex gap-3 max-md:w-full max-md:flex-col">
                <x-admin.button data-dialog-open="penyesuaian" commandfor="penyesuaian" command="show-modal">Tambah penyesuaian</x-admin.button>
                <x-admin.button variant="primary" data-dialog-open="isi-jarak" commandfor="isi-jarak" command="show-modal">Isi jarak</x-admin.button>
            </div>
        @endif
    </div>

    <x-admin.table title="Rincian sesi" :heads="['Tanggal', 'Komponen', 'Sekolah', 'Jarak', 'Besaran', 'Catatan']" class="mt-5">
        @forelse ($detail['lines'] as $l)
            <tr>
                <x-admin.td label="Tanggal" class="tabular-nums">{{ $l['date'] }}</x-admin.td>
                <x-admin.td label="Komponen">{{ $l['component'] }}</x-admin.td>
                <x-admin.td label="Sekolah">{{ $l['school'] }}</x-admin.td>
                <x-admin.td label="Jarak" class="tabular-nums">{{ $l['distance_km'] !== null ? $l['distance_km'].' km' : '—' }}</x-admin.td>
                <x-admin.td label="Besaran" class="tabular-nums">Rp{{ number_format($l['amount'], 0, ',', '.') }}</x-admin.td>
                <x-admin.td label="Catatan">{{ $l['note'] ?: '—' }}</x-admin.td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-muted">Tidak ada baris.</td></tr>
        @endforelse
    </x-admin.table>

    @if (count($detail['adjustments']) > 0)
        <x-admin.card title="Riwayat penyesuaian" class="mt-5">
            <ul class="divide-y divide-line">@foreach ($detail['adjustments'] as $a)<li class="py-2 tabular-nums">Rp{{ number_format($a['amount'], 0, ',', '.') }} — {{ $a['reason'] }}</li>@endforeach</ul>
        </x-admin.card>
    @endif

    @if ($editable)
        <x-admin.dialog id="isi-jarak" title="Isi jarak belum tersedia">
            <form method="POST" action="{{ route('admin.honorarium.distance') }}" class="flex flex-col gap-5">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="tutor_id" value="{{ $tutor->id }}">
                <x-admin.field label="Sekolah"><select name="school_id" class="admin-control">@foreach ($schools as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></x-admin.field>
                <x-admin.field label="Jarak (km)"><input type="number" step="0.1" min="0.1" name="km" class="admin-control tabular-nums" required></x-admin.field>
                <x-admin.field label="Alasan"><input type="text" name="reason" class="admin-control" required></x-admin.field>
                <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Simpan jarak dan hitung ulang</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
        <x-admin.dialog id="penyesuaian" title="Tambah penyesuaian">
            <form method="POST" action="{{ route('admin.honorarium.adjust') }}" class="flex flex-col gap-5">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}"><input type="hidden" name="tutor_id" value="{{ $tutor->id }}">
                <x-admin.field label="Nominal (rupiah, boleh negatif)"><input type="number" name="amount" class="admin-control tabular-nums" required></x-admin.field>
                <x-admin.field label="Alasan"><input type="text" name="reason" class="admin-control" required></x-admin.field>
                <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Simpan penyesuaian</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @endif
    @include('admin.partials.history', ['type' => 'payroll_period', 'id' => $period->id])
</x-layouts.admin>
