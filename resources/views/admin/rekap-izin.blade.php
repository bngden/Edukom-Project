<x-layouts.admin title="Rekap Izin">
    <p class="max-w-[72ch] text-muted">
        Jumlah izin, sesi yang digantikan, dan sesi yang menggantikan per tentor berdasarkan tanggal Pertemuan. Penanda ambang hanya untuk koordinasi, tanpa sanksi.
    </p>

    <form method="GET" action="{{ route('admin.rekap-izin') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Dari</span><input type="date" name="from" value="{{ $filters['from'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sampai</span><input type="date" name="to" value="{{ $filters['to'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tentor</span>
            <select name="tutor_id" class="field"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((string) $filters['tutor_id'] === (string) $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status kasus</span>
            <select name="status" class="field"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select></label>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            <a class="btn btn-secondary" href="{{ route('admin.rekap-izin.export', array_filter($filters)) }}">Ekspor CSV</a>
        </div>
    </form>
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    @if ($threshold === null)
        <p class="mt-3 text-muted">Ambang frekuensi izin belum dikonfigurasi Owner, sehingga penanda tidak ditampilkan.</p>
    @else
        <p class="mt-3 text-muted">Ambang frekuensi izin: lebih dari {{ $threshold }} izin per periode.</p>
    @endif

    @if ($rows->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada izin atau penggantian pada penyaring ini.</p>
    @else
        <div class="mt-4 overflow-x-auto rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="bg-surface-2"><tr><th class="px-4 py-3">Tentor</th><th class="px-4 py-3">Izin</th><th class="px-4 py-3">Sesi digantikan</th><th class="px-4 py-3">Sesi menggantikan</th><th class="px-4 py-3">Penanda</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $r)
                        <tr>
                            <td class="px-4 py-3">{{ $r['tutor'] }}</td>
                            <td class="px-4 py-3">{{ $r['leaves'] }}</td>
                            <td class="px-4 py-3">{{ $r['replaced_sessions'] }}</td>
                            <td class="px-4 py-3">{{ $r['replacing_sessions'] }}</td>
                            <td class="px-4 py-3">@if ($r['over_threshold'])<x-chip tone="warning">Melampaui ambang</x-chip>@else — @endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
