{{-- Dialog Unggah Portofolio. Memakai dialog bawaan peramban dan hook data-dialog-* yang sama dengan Admin. --}}
@php $lab = 'text-[12px] leading-4 font-semibold text-muted' @endphp
<dialog id="unggah" aria-labelledby="unggah-judul" class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-card border border-line bg-white p-0 backdrop:bg-black/40">
    <form method="POST" action="{{ route('tentor.siswa.portofolio.unggah') }}" enctype="multipart/form-data" class="flex max-h-[85vh] flex-col">
        @csrf
        <input type="hidden" name="kelompok" value="{{ $groupId }}">
        <div class="flex items-center justify-between border-b border-line px-5 py-4"><h2 id="unggah-judul" class="text-[18px] font-semibold">Unggah portofolio</h2>
            <button type="button" data-dialog-close aria-label="Tutup" class="flex size-11 items-center justify-center"><x-icon name="close" class="size-5" /></button></div>
        <div class="flex flex-col gap-4 overflow-y-auto px-5 py-4">
            <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Siswa</span><select name="student_id" id="unggah-siswa" class="field block min-h-11 w-full" required>@foreach ($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
            <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Bulan</span><select name="bulan" class="field block min-h-11 w-full" required>@foreach ($months as $m)<option value="{{ $m['key'] }}" @selected($m['key'] === $current)>{{ $m['label'] }} {{ substr($m['key'], 0, 4) }}</option>@endforeach</select></label>
            <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Judul karya</span><input name="judul" maxlength="200" required class="field block min-h-11 w-full" value="{{ old('judul') }}"></label>
            <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Materi atau aplikasi</span><input name="materi" maxlength="200" class="field block min-h-11 w-full" value="{{ old('materi') }}"></label>
            <fieldset class="flex flex-col gap-1"><legend class="{{ $lab }}">Jenis</legend>
                <label class="flex min-h-11 items-center gap-2.5"><input type="radio" name="jenis" value="final" class="size-4 accent-royal" checked> Karya jadi</label>
                <label class="flex min-h-11 items-center gap-2.5"><input type="radio" name="jenis" value="progress" class="size-4 accent-royal"> Progres pengerjaan</label></fieldset>
            <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Berkas</span><input type="file" name="berkas" required class="field block min-h-11 w-full"></label>
            <label class="flex flex-col gap-1.5"><span class="{{ $lab }}">Catatan (opsional)</span><textarea name="catatan" rows="3" maxlength="1000" class="field block w-full">{{ old('catatan') }}</textarea></label>
        </div>
        <div class="sticky bottom-0 flex justify-end gap-3 border-t border-line bg-white px-5 py-4 max-md:flex-col-reverse">
            <button type="button" data-dialog-close class="inline-flex min-h-11 items-center justify-center rounded-full border border-line px-6 text-[14px] font-semibold">Batal</button>
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full bg-royal px-6 text-[14px] font-semibold text-white">Unggah</button></div>
    </form>
</dialog>
<script>
    document.querySelectorAll('[data-dialog-open="unggah"]').forEach((b) => b.addEventListener('click', () => {
        if (b.dataset.siswa) document.getElementById('unggah-siswa').value = b.dataset.siswa;
        document.getElementById('unggah').showModal();
    }));
    document.querySelectorAll('#unggah [data-dialog-close]').forEach((b) => b.addEventListener('click', () => document.getElementById('unggah').close()));
</script>
