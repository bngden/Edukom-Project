<x-layouts.admin title="Periode & Rekap">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <form method="GET" action="{{ route('admin.periode-rekap') }}" class="grid grid-cols-2 items-end gap-3 lg:flex lg:flex-wrap">
        <x-admin.field label="Bulan" class="max-lg:col-span-2"><input type="month" name="month" value="{{ $month }}" class="admin-control tabular-nums"></x-admin.field>
        <x-admin.field label="Sekolah" class="max-lg:col-span-2">
            <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((string) $filters['school_id'] === (string) $s->id)>{{ $s->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Tentor" class="max-lg:col-span-2">
            <select name="tutor_id" class="admin-control"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((string) $filters['tutor_id'] === (string) $t->id)>{{ $t->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Status presensi" class="max-lg:col-span-2">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.button type="submit" variant="primary">Terapkan</x-admin.button>
        <x-admin.button :href="route('admin.periode-rekap.export', request()->query())">Ekspor CSV</x-admin.button>
    </form>

    <x-admin.card :title="$period->starts_on->translatedFormat('F Y')" class="mt-5">
        <dl class="grid grid-cols-[220px_1fr] gap-x-4 gap-y-3 max-md:grid-cols-1 max-md:gap-y-1">
            <dt class="text-muted">Status periode</dt><dd><x-admin.status :tone="$period->status->value === 'open' ? 'warning' : 'success'">{{ $period->status->label() }}</x-admin.status></dd>
            <dt class="text-muted">Belum diputuskan</dt><dd class="tabular-nums">{{ $blockers['attendances'] }} sesi · {{ $blockers['leaves'] }} izin · {{ $blockers['corrections'] }} koreksi</dd>
        </dl>
        <div class="mt-4">
            @if ($period->status->value === 'open')
                <x-admin.button variant="primary" data-dialog-open="tutup-periode" commandfor="tutup-periode" command="show-modal">Tutup periode</x-admin.button>
            @else
                <x-admin.button data-dialog-open="buka-periode" commandfor="buka-periode" command="show-modal">Buka kembali periode</x-admin.button>
            @endif
        </div>
    </x-admin.card>

    @if ($rows->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada data presensi pada periode ini.</p>
    @else
        <x-admin.table title="Rekap tentor" :heads="['Tentor', 'Terjadwal', 'Sah', 'Tidak sah', 'Tidak hadir', 'Dibatalkan', 'Belum diputuskan', 'Izin', 'Digantikan', 'Menggantikan']" class="mt-5">
            @foreach ($rows as $r)
                <tr>
                    <x-admin.td label="Tentor" strong>{{ $r['tutor'] }}@if ($r['tutor_status'] === 'inactive')<span class="block text-[13px] font-normal text-muted">Nonaktif</span>@endif</x-admin.td>
                    <x-admin.td label="Terjadwal" class="tabular-nums">{{ $r['scheduled'] }}</x-admin.td>
                    <x-admin.td label="Sah" class="tabular-nums">{{ $r['valid'] }}</x-admin.td>
                    <x-admin.td label="Tidak sah" class="tabular-nums">{{ $r['invalid'] }}</x-admin.td>
                    <x-admin.td label="Tidak hadir" class="tabular-nums">{{ $r['absent'] }}</x-admin.td>
                    <x-admin.td label="Dibatalkan" class="tabular-nums">{{ $r['cancelled'] }}</x-admin.td>
                    <x-admin.td label="Belum diputuskan" @class(['tabular-nums', 'text-warning' => $r['undecided'] > 0])>{{ $r['undecided'] }}</x-admin.td>
                    <x-admin.td label="Izin" class="tabular-nums">{{ $r['leaves'] }}</x-admin.td>
                    <x-admin.td label="Digantikan" class="tabular-nums">{{ $r['replaced_sessions'] }}</x-admin.td>
                    <x-admin.td label="Menggantikan" class="tabular-nums">{{ $r['replacing_sessions'] }}</x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif

    @if ($period->status->value === 'open')
        <x-admin.dialog id="tutup-periode" title="Tutup periode">
            <form method="POST" action="{{ route('admin.periode-rekap.close') }}" class="flex flex-col gap-5">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <x-admin.field label="Catatan (opsional)"><textarea name="note" rows="3" class="admin-control h-auto py-2.5" maxlength="2000"></textarea></x-admin.field>
                <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Tutup periode</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @else
        <x-admin.dialog id="buka-periode" title="Buka kembali periode">
            <form method="POST" action="{{ route('admin.periode-rekap.reopen') }}" class="flex flex-col gap-5">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <x-admin.field label="Alasan membuka kembali"><textarea name="reason" rows="3" class="admin-control h-auto py-2.5" maxlength="2000" required></textarea></x-admin.field>
                <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Buka kembali periode</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @endif
</x-layouts.admin>
