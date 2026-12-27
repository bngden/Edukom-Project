<x-layouts.admin title="Periode & Rekap">
    <p class="max-w-[72ch] text-muted">Rekap presensi per tentor dan penutupan periode penggajian. Setelah ditutup, presensi periode terkunci.</p>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <form method="GET" action="{{ route('admin.periode-rekap') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Bulan</span><input type="month" name="month" value="{{ $month }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((string) $filters['school_id'] === (string) $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tentor</span>
            <select name="tutor_id" class="field"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((string) $filters['tutor_id'] === (string) $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status presensi</span>
            <select name="status" class="field"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select></label>
        <div class="flex items-end gap-2"><button type="submit" class="btn btn-primary">Terapkan</button>
            <a class="btn btn-secondary" href="{{ route('admin.periode-rekap.export', request()->query()) }}">Ekspor CSV</a></div>
    </form>

    <div class="mt-5 flex flex-wrap items-center gap-3">
        <strong>{{ $period->starts_on->translatedFormat('F Y') }}</strong>
        <x-chip :tone="$period->status->value === 'open' ? 'warning' : 'success'">{{ $period->status->label() }}</x-chip>
        <span class="text-muted">Belum diputuskan: {{ $blockers['attendances'] }} sesi · {{ $blockers['leaves'] }} izin · {{ $blockers['corrections'] }} koreksi</span>
    </div>
    @if ($period->status->value === 'open')
        <form method="POST" action="{{ route('admin.periode-rekap.close') }}" class="mt-3 flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <label class="flex flex-col gap-1.5"><span class="font-medium">Catatan (opsional)</span><input type="text" name="note" class="field" maxlength="2000"></label>
            <button type="submit" class="btn btn-primary">Tutup periode</button>
        </form>
    @else
        <form method="POST" action="{{ route('admin.periode-rekap.reopen') }}" class="mt-3 flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan membuka kembali</span><input type="text" name="reason" class="field" maxlength="2000" required></label>
            <button type="submit" class="btn btn-secondary">Buka kembali periode</button>
        </form>
    @endif

    @if ($rows->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada data presensi pada periode ini.</p>
    @else
        <div class="mt-4 overflow-x-auto rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="bg-surface-2"><tr><th class="px-4 py-3">Tentor</th><th class="px-4 py-3">Terjadwal</th><th class="px-4 py-3">Sah</th><th class="px-4 py-3">Tidak sah</th><th class="px-4 py-3">Tidak hadir</th><th class="px-4 py-3">Dibatalkan</th><th class="px-4 py-3">Belum diputuskan</th><th class="px-4 py-3">Izin</th><th class="px-4 py-3">Digantikan</th><th class="px-4 py-3">Menggantikan</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $r)
                        <tr>
                            <td class="px-4 py-3">{{ $r['tutor'] }} @if ($r['tutor_status'] === 'inactive')<x-chip tone="neutral">Nonaktif</x-chip>@endif</td>
                            <td class="px-4 py-3">{{ $r['scheduled'] }}</td><td class="px-4 py-3">{{ $r['valid'] }}</td><td class="px-4 py-3">{{ $r['invalid'] }}</td><td class="px-4 py-3">{{ $r['absent'] }}</td>
                            <td class="px-4 py-3">{{ $r['cancelled'] }}</td><td class="px-4 py-3">{{ $r['undecided'] }}</td><td class="px-4 py-3">{{ $r['leaves'] }}</td><td class="px-4 py-3">{{ $r['replaced_sessions'] }}</td><td class="px-4 py-3">{{ $r['replacing_sessions'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
