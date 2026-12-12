<x-layouts.admin title="Kegiatan Penilaian">
    <p class="max-w-[72ch] text-muted">
        Tetapkan kegiatan yang dinilai atau menghasilkan portofolio. Kegiatan wajib harus diisi tentor sebelum laporan Pertemuan dikirim. Kegiatan tidak dihapus; yang tidak dipakai dinonaktifkan.
    </p>

    @if (session('status'))
        <x-alert tone="success" class="mt-4">{{ session('status') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert class="mt-4">{{ $errors->first() }}</x-alert>
    @endif

    <h2 class="mt-8 text-lg font-semibold">Kegiatan baru</h2>
    <form method="POST" action="{{ route('admin.kegiatan-penilaian.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2">
        @csrf
        <label class="flex flex-col gap-1.5"><span class="font-medium">Nama kegiatan</span><input type="text" name="name" class="field" required maxlength="150" value="{{ old('name') }}"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Jenis penilaian</span>
            <select name="kind" class="field">@foreach ($kinds as $k)<option value="{{ $k->value }}">{{ $k->label() }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field" required>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) old('school_id', $filters['school_id']) === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Program</span>
            <select name="program_id" class="field" required>@foreach ($programs as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal awal (opsional)</span><input type="date" name="date_from" class="field"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggal akhir (opsional)</span><input type="date" name="date_to" class="field"></label>
        <label class="flex flex-col gap-1.5 sm:col-span-2"><span class="font-medium">Atau pilih Pertemuan</span>
            <select name="meeting_ids[]" multiple size="5" class="field">
                @foreach ($meetings as $m)<option value="{{ $m->id }}">{{ $m->date->translatedFormat('j M Y') }} · {{ $m->school->name }} · {{ $m->program->name }}</option>@endforeach
            </select></label>
        <label class="flex items-center gap-2 sm:col-span-2"><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1"> Wajib diisi sebelum laporan dikirim</label>
        <div class="sm:col-span-2"><button type="submit" class="btn btn-primary">Simpan kegiatan</button></div>
    </form>

    <h2 class="mt-10 text-lg font-semibold">Daftar kegiatan</h2>
    <form method="GET" action="{{ route('admin.kegiatan-penilaian') }}" class="mt-3 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field"><option value="">Semua</option><option value="active" @selected($filters['status'] === 'active')>Aktif</option><option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option></select></label>
        <button type="submit" class="btn btn-secondary">Saring</button>
    </form>

    @if ($activities->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada kegiatan penilaian.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($activities as $a)
                <li class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <strong>{{ $a->name }}</strong>
                        <x-chip>{{ $a->kind->label() }}</x-chip>
                        <x-chip :tone="$a->is_required ? 'warning' : 'neutral'">{{ $a->is_required ? 'Wajib' : 'Opsional' }}</x-chip>
                        <x-chip :tone="$a->is_active ? 'success' : 'neutral'">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</x-chip>
                    </div>
                    <p class="mt-1 text-muted">{{ $a->school->name }} · {{ $a->program->name }}{{ $a->date_from ? ' · '.$a->date_from->translatedFormat('j M Y').'–'.$a->date_to->translatedFormat('j M Y') : '' }} · {{ $a->meetings_count }} Pertemuan dipilih · {{ $a->entries_count }} catatan</p>
                    <form method="POST" action="{{ route('admin.kegiatan-penilaian.update', $a) }}" class="mt-3 flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="name" value="{{ $a->name }}" class="field" maxlength="150" aria-label="Nama kegiatan">
                        <label class="flex items-center gap-2"><input type="hidden" name="is_required" value="0"><input type="checkbox" name="is_required" value="1" @checked($a->is_required)> Wajib</label>
                        <button type="submit" class="btn btn-secondary">Simpan</button>
                    </form>
                    <form method="POST" action="{{ route('admin.kegiatan-penilaian.toggle', $a) }}" class="mt-2">
                        @csrf
                        <button type="submit" class="btn btn-secondary">{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $activities->links() }}</div>
    @endif
</x-layouts.admin>
