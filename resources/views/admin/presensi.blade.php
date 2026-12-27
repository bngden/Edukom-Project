<x-layouts.admin title="Presensi Harian">
    <form method="GET" action="{{ route('admin.presensi') }}" class="grid grid-cols-2 items-end gap-3 lg:flex lg:flex-wrap">
        <x-admin.field label="Dari tanggal"><input type="date" name="date" value="{{ $filters['date'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Sampai tanggal"><input type="date" name="to" value="{{ $filters['to'] }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
        <x-admin.field label="Sekolah" class="max-lg:col-span-2">
            <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((string) $filters['school_id'] === (string) $s->id)>{{ $s->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Tentor" class="max-lg:col-span-2">
            <select name="tutor_id" class="admin-control"><option value="">Semua</option>@foreach ($tutors as $t)<option value="{{ $t->id }}" @selected((string) $filters['tutor_id'] === (string) $t->id)>{{ $t->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Status">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Penanda">
            <select name="flag" class="admin-control"><option value="">Semua</option>@foreach ($flags as $k => $l)<option value="{{ $k }}" @selected($filters['flag'] === $k)>{{ $l }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.button type="submit" variant="primary" class="max-lg:col-span-2">Terapkan</x-admin.button>
    </form>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    @if ($rows->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada presensi pada penyaring ini.</p>
    @else
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 max-md:flex-col max-md:items-stretch">
            <p class="text-[13px] text-muted tabular-nums"><span id="bulk-count">0</span> dipilih</p>
            <div class="flex gap-3 max-md:flex-col">
                <form method="POST" action="{{ route('admin.presensi.auto-validate') }}" class="contents">
                    @csrf
                    @foreach (['date', 'to', 'school_id', 'tutor_id'] as $k)@if ($filters[$k])<input type="hidden" name="{{ $k }}" value="{{ $filters[$k] }}">@endif @endforeach
                    <x-admin.button type="submit" title="Sahkan otomatis presensi yang memenuhi syarat">Sahkan otomatis</x-admin.button>
                </form>
                <x-admin.button variant="primary" data-dialog-open="putuskan-massal" commandfor="putuskan-massal" command="show-modal">Putuskan</x-admin.button>
            </div>
        </div>

        <x-admin.table :heads="['', 'Sesi', 'Sekolah', 'Tentor', 'Masuk', 'Pulang', 'Status', 'Penanda', '']" class="mt-3">
            @foreach ($rows as $r)
                <tr class="align-top">
                    <x-admin.td label="">@if (in_array($r['status'], ['pending', 'absent'], true))<input type="checkbox" form="bulk" name="ids[]" value="{{ $r['id'] }}" class="size-4 accent-royal" aria-label="Pilih presensi {{ $r['tutor'] }}">@endif</x-admin.td>
                    <x-admin.td label="Sesi" class="tabular-nums">
                        {{ $r['session'] }}
                        <span class="block text-[13px] text-muted">{{ \Illuminate\Support\Carbon::parse($r['date'])->translatedFormat('j M Y') }}, {{ $r['program'] }}, {{ $r['group'] }}</span>
                    </x-admin.td>
                    <x-admin.td label="Sekolah">{{ $r['school'] }}</x-admin.td>
                    <x-admin.td label="Tentor" strong>{{ $r['tutor'] }}</x-admin.td>
                    <x-admin.td label="Masuk" class="tabular-nums">{{ $r['check_in_at'] ?? '—' }}</x-admin.td>
                    <x-admin.td label="Pulang" class="tabular-nums">{{ $r['check_out_at'] ?? '—' }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="\App\Enums\AttendanceStatus::from($r['status'])->tone()">{{ $r['status_label'] }}</x-admin.status></x-admin.td>
                    <x-admin.td label="Penanda">{{ collect($r['flags'])->map(fn ($f) => $flags[$f])->implode(', ') ?: '—' }}</x-admin.td>
                    <x-admin.td label="" :actions="true"><x-admin.button variant="link" class="min-h-[44px]" :href="route('admin.presensi.show', $r['id'])">Lihat</x-admin.button></x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>

        <x-admin.dialog id="putuskan-massal" title="Putuskan presensi terpilih">
            <form id="bulk" method="POST" action="{{ route('admin.presensi.bulk-decide') }}" class="flex flex-col gap-5">
                @csrf
                <x-admin.field label="Penetapan massal">
                    <select name="decision" class="admin-control"><option value="valid">Sah</option><option value="invalid">Tidak Sah</option></select>
                </x-admin.field>
                <x-admin.field label="Catatan"><textarea name="note" rows="3" class="admin-control h-auto py-2.5" maxlength="2000" required></textarea></x-admin.field>
                <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Terapkan ke yang dicentang</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>

        <script>
            (() => {
                const out = document.getElementById('bulk-count');
                const boxes = document.querySelectorAll('input[name="ids[]"]');
                const sync = () => { out.textContent = [...boxes].filter((b) => b.checked).length; };
                boxes.forEach((b) => b.addEventListener('change', sync));
                sync();
            })();
        </script>
    @endif
</x-layouts.admin>
