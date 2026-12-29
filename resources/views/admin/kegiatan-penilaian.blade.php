<x-layouts.admin title="Kegiatan Penilaian">
    {{-- Pesan sukses ditampilkan sekali oleh layout admin; di sini hanya galat validasi. --}}
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <x-admin.tabs label="Kegiatan penilaian" :tabs="['pantau' => 'Pemantauan', 'tambahan' => 'Kegiatan tambahan']"
        :urls="['pantau' => route('admin.kegiatan-penilaian'), 'tambahan' => route('admin.kegiatan-penilaian', ['tab' => 'tambahan'])]" active="tambahan" />

    <div class="mt-4 flex flex-wrap items-end justify-between gap-3 max-md:flex-col max-md:items-stretch">
        <form method="GET" action="{{ route('admin.kegiatan-penilaian') }}" class="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
            <x-admin.field label="Sekolah" class="max-md:col-span-2">
                <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.field label="Status" class="max-md:col-span-2">
                <select name="status" class="admin-control"><option value="">Semua</option><option value="active" @selected($filters['status'] === 'active')>Aktif</option><option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option></select>
            </x-admin.field>
            <input type="hidden" name="tab" value="tambahan">
            <x-admin.button type="submit" class="max-md:col-span-2">Terapkan</x-admin.button>
        </form>
        <x-admin.button variant="primary" data-dialog-open="tambah-kegiatan" commandfor="tambah-kegiatan" command="show-modal">Tambah kegiatan</x-admin.button>
    </div>

    @if ($activities->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Belum ada kegiatan penilaian.</p>
    @else
        <x-admin.table :heads="['Kegiatan', 'Sekolah dan modul siswa', 'Jenis', 'Cakupan', 'Catatan', 'Status', '']" class="mt-4">
            @foreach ($activities as $a)
                @php($rows = $entries[$a->id] ?? collect())
                <tr class="align-top">
                    <x-admin.td label="Kegiatan" strong>{{ $a->name }}</x-admin.td>
                    <x-admin.td label="Sekolah dan modul siswa">{{ $a->school->name }}, {{ $a->program->name }}</x-admin.td>
                    <x-admin.td label="Jenis">{{ $a->kind->label() }}, {{ $a->is_required ? 'wajib' : 'opsional' }}</x-admin.td>
                    <x-admin.td label="Cakupan" class="tabular-nums">
                        @if ($a->date_from){{ $a->date_from->translatedFormat('j M Y') }} – {{ $a->date_to->translatedFormat('j M Y') }}<span class="block text-[13px] text-muted">{{ $a->meetings_count }} Pertemuan dipilih</span>@else{{ $a->meetings_count }} Pertemuan dipilih @endif
                    </x-admin.td>
                    <x-admin.td label="Catatan" class="tabular-nums">
                        @if ($a->entries_count > 0)
                            <details>
                                <summary class="min-h-[44px] cursor-pointer py-3 text-royal underline">{{ $a->entries_count }} catatan</summary>
                                <ul class="divide-y divide-line rounded-control border border-line text-[13px]">
                                    @foreach ($rows as $r)
                                        <li class="px-3 py-1.5">{{ \Illuminate\Support\Carbon::parse($r->meeting_date)->translatedFormat('j M Y') }} · {{ $r->student_name }} · {{ $r->score !== null ? 'Nilai '.$r->score : ($r->portfolio_name ? 'Portofolio: '.$r->portfolio_name : 'Catatan') }}{{ $r->tutor_name ? ' · '.$r->tutor_name : '' }}{{ $r->note ? ' · '.$r->note : '' }}</li>
                                    @endforeach
                                    @if ($a->entries_count > $rows->count())
                                        <li class="px-3 py-1.5 text-muted">Menampilkan {{ $rows->count() }} terbaru dari {{ $a->entries_count }} catatan.</li>
                                    @endif
                                </ul>
                            </details>
                        @else
                            0 catatan
                        @endif
                    </x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$a->is_active ? 'success' : 'neutral'">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.status></x-admin.td>
                    <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                        <div class="flex items-center gap-4 max-md:flex-wrap">
                            <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="ubah-kegiatan-{{ $a->id }}" commandfor="ubah-kegiatan-{{ $a->id }}" command="show-modal">Ubah</x-admin.button>
                            <form method="POST" action="{{ route('admin.kegiatan-penilaian.toggle', $a) }}">
                                @csrf
                                <x-admin.button type="submit" :variant="$a->is_active ? 'link-danger' : 'link'" class="min-h-[44px]">{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-admin.button>
                            </form>
                        </div>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-3">{{ $activities->links() }}</div>

        @foreach ($activities as $a)
            <x-admin.dialog :id="'ubah-kegiatan-'.$a->id" title="Ubah kegiatan">
                <form method="POST" action="{{ route('admin.kegiatan-penilaian.update', $a) }}" class="flex flex-col gap-5">
                    @csrf
                    @method('PATCH')
                    <x-admin.field label="Nama kegiatan">
                        <input type="text" name="name" value="{{ $a->name }}" class="admin-control" maxlength="150" required>
                    </x-admin.field>
                    <label class="flex min-h-[44px] items-center gap-2.5"><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1" class="size-4 accent-royal" @checked($a->is_required)> Wajib diisi sebelum laporan dikirim</label>
                    <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endforeach
    @endif

    <x-admin.dialog id="tambah-kegiatan" title="Tambah kegiatan" :width="640" :open-on-load="$errors->any() && old('name') !== null">
        <form method="POST" action="{{ route('admin.kegiatan-penilaian.store') }}" class="grid gap-5 md:grid-cols-2">
            @csrf
            <x-admin.field label="Nama kegiatan"><input type="text" name="name" class="admin-control" required maxlength="150" value="{{ old('name') }}"></x-admin.field>
            <x-admin.field label="Jenis penilaian">
                <select name="kind" class="admin-control">@foreach ($kinds as $k)<option value="{{ $k->value }}">{{ $k->label() }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.field label="Sekolah">
                <select name="school_id" id="act-school" class="admin-control" required>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) old('school_id', $filters['school_id']) === $s->id)>{{ $s->name }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.field label="Modul siswa">
                <select name="program_id" id="act-program" class="admin-control" required>@foreach ($programs as $p)<option value="{{ $p->id }}" @selected((int) old('program_id') === $p->id)>{{ $p->name }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.field label="Tanggal awal (opsional)"><input type="date" name="date_from" class="admin-control tabular-nums" value="{{ old('date_from') }}"></x-admin.field>
            <x-admin.field label="Tanggal akhir (opsional)"><input type="date" name="date_to" class="admin-control tabular-nums" value="{{ old('date_to') }}"></x-admin.field>
            <fieldset class="md:col-span-2">
                <legend class="mb-1.5 text-[13px] font-medium">Atau pilih Pertemuan</legend>
                <p class="text-[13px] text-muted">Isi rentang tanggal untuk semua Pertemuan sekolah dan program ini, atau centang Pertemuan tertentu. Keduanya boleh dipakai bersama.</p>
                <div id="act-meetings" class="mt-2 max-h-72 overflow-y-auto rounded-control border border-line p-2">
                    @foreach ($meetings as $m)
                        <label class="flex min-h-[44px] items-start gap-2.5 rounded px-2 py-2 hover:bg-quiet" data-school="{{ $m->school_id }}" data-program="{{ $m->program_id }}">
                            <input type="checkbox" name="meeting_ids[]" value="{{ $m->id }}" class="mt-1 size-4 accent-royal" @checked(in_array($m->id, (array) old('meeting_ids', [])))>
                            <span class="tabular-nums">{{ $m->date->translatedFormat('D, j M Y') }} · {{ substr($m->starts_at, 0, 5) }}–{{ substr($m->ends_at, 0, 5) }} · {{ $m->group?->label() ?? 'Tanpa kelompok' }} <span class="text-muted">· {{ $m->school->name }} · {{ $m->program->name }}</span></span>
                        </label>
                    @endforeach
                    <p id="act-meetings-empty" class="hidden px-2 py-3 text-muted">Tidak ada Pertemuan untuk sekolah dan program ini.</p>
                </div>
            </fieldset>
            <label class="flex min-h-[44px] items-center gap-2.5 md:col-span-2"><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1" class="size-4 accent-royal" @checked(old('is_required'))> Wajib diisi sebelum laporan dikirim</label>
            <div class="flex justify-end gap-3 md:col-span-2 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary">Simpan kegiatan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>

    <script>
        // Saring daftar Pertemuan menurut Sekolah dan Program yang dipilih.
        (() => {
            const school = document.getElementById('act-school'), program = document.getElementById('act-program');
            const rows = [...document.querySelectorAll('#act-meetings [data-school]')];
            const empty = document.getElementById('act-meetings-empty');
            const apply = () => {
                let shown = 0;
                rows.forEach((r) => {
                    const ok = r.dataset.school === school.value && r.dataset.program === program.value;
                    r.hidden = !ok;
                    r.classList.toggle('flex', ok);
                    if (!ok) { r.querySelector('input').checked = false; } else { shown++; }
                });
                empty.classList.toggle('hidden', shown > 0);
            };
            school.addEventListener('change', apply); program.addEventListener('change', apply); apply();
        })();
    </script>
</x-layouts.admin>
