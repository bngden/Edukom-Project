<x-layouts.admin title="Presensi Harian">
    <p class="max-w-[72ch] text-muted">Presensi tentor per sesi. Penanda membantu menemukan sesi yang perlu diingatkan pada hari yang sama.</p>

    <form method="GET" action="{{ route('admin.presensi') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Dari tanggal</span><input type="date" name="date" value="{{ $filters['date'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sampai tanggal</span><input type="date" name="to" value="{{ $filters['to'] }}" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((string) $filters['school_id'] === (string) $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tentor</span>
            <select name="tutor_id" class="field"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((string) $filters['tutor_id'] === (string) $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Penanda</span>
            <select name="flag" class="field"><option value="">Semua</option>@foreach ($flags as $k => $l)<option value="{{ $k }}" @selected($filters['flag'] === $k)>{{ $l }}</option>@endforeach</select></label>
        <div class="flex items-end"><button type="submit" class="btn btn-primary">Terapkan</button></div>
    </form>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    <form method="POST" action="{{ route('admin.presensi.auto-validate') }}" class="mt-3">
        @csrf
        @foreach (['date', 'to', 'school_id', 'tutor_id'] as $k)@if ($filters[$k])<input type="hidden" name="{{ $k }}" value="{{ $filters[$k] }}">@endif @endforeach
        <button type="submit" class="btn btn-secondary">Sahkan otomatis presensi yang memenuhi syarat</button>
    </form>
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    @if ($rows->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada presensi pada penyaring ini.</p>
    @else
        <form id="bulk" method="POST" action="{{ route('admin.presensi.bulk-decide') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <label class="flex flex-col gap-1.5"><span class="font-medium">Penetapan massal</span><select name="decision" class="field"><option value="valid">Sah</option><option value="invalid">Tidak Sah</option></select></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Catatan</span><input type="text" name="note" class="field" maxlength="2000" required></label>
            <button type="submit" class="btn btn-secondary">Terapkan ke yang dicentang</button>
        </form>
        <div class="mt-4 overflow-x-auto rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="bg-surface-2"><tr><th class="px-4 py-3"><span class="sr-only">Pilih</span></th><th class="px-4 py-3">Sesi</th><th class="px-4 py-3">Sekolah</th><th class="px-4 py-3">Tentor</th><th class="px-4 py-3">Masuk</th><th class="px-4 py-3">Pulang</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Penanda</th><th class="px-4 py-3"></th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $r)
                        <tr>
                            <td class="px-4 py-3">@if (in_array($r['status'], ['pending', 'absent'], true))<input type="checkbox" form="bulk" name="ids[]" value="{{ $r['id'] }}" aria-label="Pilih presensi {{ $r['tutor'] }}">@endif</td>
                            <td class="px-4 py-3">{{ \Illuminate\Support\Carbon::parse($r['date'])->translatedFormat('j M Y') }} · {{ $r['session'] }}<br><span class="text-muted">{{ $r['program'] }} · {{ $r['group'] }}</span></td>
                            <td class="px-4 py-3">{{ $r['school'] }}</td>
                            <td class="px-4 py-3">{{ $r['tutor'] }}</td>
                            <td class="px-4 py-3">{{ $r['check_in_at'] ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $r['check_out_at'] ?? '—' }}</td>
                            <td class="px-4 py-3"><x-chip :tone="\App\Enums\AttendanceStatus::from($r['status'])->tone()">{{ $r['status_label'] }}</x-chip></td>
                            <td class="px-4 py-3"><div class="flex flex-wrap gap-1">@forelse ($r['flags'] as $f)<x-chip tone="warning">{{ $flags[$f] }}</x-chip>@empty — @endforelse</div></td>
                            <td class="px-4 py-3"><a class="btn btn-secondary" href="{{ route('admin.presensi.show', $r['id']) }}">Percobaan</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
