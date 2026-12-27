<x-layouts.admin title="Kegiatan Penilaian">
    <p class="max-w-[72ch] text-muted">
        Tetapkan kegiatan yang dinilai atau menghasilkan portofolio. Kegiatan wajib harus diisi tentor sebelum laporan Pertemuan dikirim. Kegiatan tidak dihapus; yang tidak dipakai dinonaktifkan.
    </p>

    {{-- Pesan sukses ditampilkan sekali oleh layout admin; di sini hanya galat validasi. --}}
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <h2 class="mt-8 text-lg font-semibold">Kegiatan baru</h2>
    <form method="POST" action="{{ route('admin.kegiatan-penilaian.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
        @csrf
        <label class="flex flex-col gap-1.5"><span class="font-medium">Nama kegiatan</span><input type="text" name="name" class="field" required maxlength="150" value="{{ old('name') }}"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Jenis penilaian</span>
            <select name="kind" class="field">@foreach ($kinds as $k)<option value="{{ $k->value }}">{{ $k->label() }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" id="act-school" class="field" required>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) old('school_id', $filters['school_id']) === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Program</span>
            <select name="program_id" id="act-program" class="field" required>@foreach ($programs as $p)<option value="{{ $p->id }}" @selected((int) old('program_id') === $p->id)>{{ $p->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal awal (opsional)</span><input type="date" name="date_from" class="field" value="{{ old('date_from') }}"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal akhir (opsional)</span><input type="date" name="date_to" class="field" value="{{ old('date_to') }}"></label>
        <fieldset class="sm:col-span-2">
            <legend class="font-medium">Atau pilih Pertemuan</legend>
            <p class="mt-1 text-caption text-muted">Tentukan cakupan kegiatan dengan salah satu cara: isi Tanggal awal dan akhir (semua Pertemuan sekolah dan program ini dalam rentang itu), atau centang Pertemuan tertentu di bawah. Keduanya boleh dipakai bersama; Pertemuan yang dicentang ditambahkan ke rentang tanggal. Daftar mengikuti Sekolah dan Program yang dipilih.</p>
            <div id="act-meetings" class="mt-2 max-h-72 overflow-y-auto rounded-control border border-line p-2">
                @foreach ($meetings as $m)
                    <label class="flex items-start gap-2 rounded px-2 py-1.5 hover:bg-quiet" data-school="{{ $m->school_id }}" data-program="{{ $m->program_id }}">
                        <input type="checkbox" name="meeting_ids[]" value="{{ $m->id }}" class="mt-1" @checked(in_array($m->id, (array) old('meeting_ids', [])))>
                        <span>{{ $m->date->translatedFormat('D, j M Y') }} · {{ substr($m->starts_at, 0, 5) }}–{{ substr($m->ends_at, 0, 5) }} · {{ $m->group?->name ?? 'Tanpa kelompok' }} <span class="text-muted">· {{ $m->school->name }} · {{ $m->program->name }}</span></span>
                    </label>
                @endforeach
                <p id="act-meetings-empty" class="hidden px-2 py-3 text-muted">Tidak ada Pertemuan untuk sekolah dan program ini.</p>
            </div>
        </fieldset>
        <label class="mt-2 flex items-center gap-2 sm:col-span-2"><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1" @checked(old('is_required'))> Wajib diisi sebelum laporan dikirim</label>
        <div class="sm:col-span-2"><button type="submit" class="btn btn-primary">Simpan kegiatan</button></div>
    </form>

    <h2 class="mt-10 text-lg font-semibold">Daftar kegiatan</h2>
    <form method="GET" action="{{ route('admin.kegiatan-penilaian') }}" class="mt-3 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field"><option value="">Semua</option><option value="active" @selected($filters['status'] === 'active')>Aktif</option><option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option></select></label>
        <div class="flex items-end"><button type="submit" class="btn btn-secondary">Saring</button></div>
    </form>

    @if ($activities->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada kegiatan penilaian.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($activities as $a)
                @php($rows = $entries[$a->id] ?? collect())
                <li class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <strong>{{ $a->name }}</strong>
                        <x-chip>{{ $a->kind->label() }}</x-chip>
                        <x-chip :tone="$a->is_required ? 'warning' : 'neutral'">{{ $a->is_required ? 'Wajib' : 'Opsional' }}</x-chip>
                        <x-chip :tone="$a->is_active ? 'success' : 'neutral'">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</x-chip>
                        <div class="ml-auto flex items-center gap-2">
                            <button type="button" class="btn btn-secondary" data-edit-toggle="edit-{{ $a->id }}" aria-expanded="false" aria-controls="edit-{{ $a->id }}">Ubah</button>
                            <form method="POST" action="{{ route('admin.kegiatan-penilaian.toggle', $a) }}">
                                @csrf
                                <button type="submit" class="btn btn-secondary whitespace-nowrap">{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </div>
                    </div>
                    <p class="mt-1 text-muted">{{ $a->school->name }} · {{ $a->program->name }}{{ $a->date_from ? ' · '.$a->date_from->translatedFormat('j M Y').'–'.$a->date_to->translatedFormat('j M Y') : '' }} · {{ $a->meetings_count }} Pertemuan dipilih ·
                        @if ($a->entries_count > 0)
                            <details class="inline align-top">
                                <summary class="inline cursor-pointer text-royal underline">{{ $a->entries_count }} catatan</summary>
                                <ul class="mt-2 divide-y divide-line rounded-control border border-line text-body">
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
                    </p>
                    <form id="edit-{{ $a->id }}" hidden method="POST" action="{{ route('admin.kegiatan-penilaian.update', $a) }}" class="mt-3 flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="name" value="{{ $a->name }}" class="field" maxlength="150" required aria-label="Nama kegiatan">
                        <label class="flex items-center gap-2"><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1" @checked($a->is_required)> Wajib</label>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </form>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $activities->links() }}</div>
    @endif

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
        document.querySelectorAll('[data-edit-toggle]').forEach((b) => b.addEventListener('click', () => {
            const f = document.getElementById(b.dataset.editToggle);
            f.hidden = !f.hidden; b.setAttribute('aria-expanded', String(!f.hidden));
        }));
    </script>
</x-layouts.admin>
