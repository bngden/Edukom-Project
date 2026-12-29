<div class="flex flex-wrap items-center gap-x-4">
    <a class="inline-flex min-h-11 items-center text-royal underline" href="{{ route('tentor.siswa.portofolio.berkas', $p) }}" target="_blank" rel="noopener">Buka</a>
    <form method="POST" action="{{ route('tentor.siswa.portofolio.ganti', $p) }}" enctype="multipart/form-data" class="inline-flex">@csrf
        <label class="inline-flex min-h-11 cursor-pointer items-center text-royal underline">Ganti<input type="file" name="berkas" class="sr-only" onchange="this.form.submit()"></label></form>
    <form method="POST" action="{{ route('tentor.siswa.portofolio.hapus', $p) }}" class="inline-flex" onsubmit="return confirm('Hapus portofolio ini?')">@csrf @method('DELETE')
        <button type="submit" class="min-h-11 text-danger underline">Hapus</button></form>
</div>
