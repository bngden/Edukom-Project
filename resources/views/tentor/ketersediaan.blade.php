<x-layouts.tentor title="Ketersediaan" active="akun">
    @if (session('status'))<x-alert type="success" class="mb-4">{{ session('status') }}</x-alert>@endif
    @if ($errors->any())<x-alert type="danger" class="mb-4">{{ $errors->first() }}</x-alert>@endif

    <section aria-labelledby="aktif">
        <h2 id="aktif" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Ketersediaan saya</h2>
        @forelse ($active as $a)
            <div class="card-lift mt-2 rounded-card border border-line bg-white p-4">
                <p class="font-semibold">{{ \App\Domain\Tutor\TutorAvailabilities::dayName($a->weekday) }}, {{ substr($a->starts_at, 0, 5) }}–{{ substr($a->ends_at, 0, 5) }}</p>
                <p class="text-muted">{{ $a->valid_from->translatedFormat('d M Y') }} – {{ $a->valid_until->translatedFormat('d M Y') }}</p>
                @if ($a->note)<p class="text-muted">{{ $a->note }}</p>@endif
            </div>
        @empty
            <p class="mt-2 rounded-card border border-line px-4 py-6 text-center text-muted">Belum mengisi ketersediaan. Admin akan berkoordinasi dengan Anda saat menyusun jadwal.</p>
        @endforelse
    </section>

    <section aria-labelledby="baru" class="mt-8">
        <h2 id="baru" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Tambah atau ubah</h2>
        <p class="mt-1 text-muted">Menggantikan ketersediaan lama pada hari dan tanggal yang sama. Jadwal yang sudah terbit tidak berubah.</p>
        <form method="POST" action="{{ route('tentor.ketersediaan.store') }}" class="mt-3 flex flex-col gap-4" novalidate>
            @csrf
            <label class="flex flex-col gap-1.5"><span class="font-medium">Hari</span>
                <select name="items[0][weekday]" required class="field min-h-12 text-base">@foreach ([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu'] as $v => $l)<option value="{{ $v }}" @selected(old('items.0.weekday') == $v)>{{ $l }}</option>@endforeach</select></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="flex flex-col gap-1.5"><span class="font-medium">Mulai</span><input type="time" name="items[0][starts_at]" required value="{{ old('items.0.starts_at', '08:00') }}" class="field min-h-12 text-base"></label>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Selesai</span><input type="time" name="items[0][ends_at]" required value="{{ old('items.0.ends_at', '15:00') }}" class="field min-h-12 text-base"></label>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <label class="flex flex-col gap-1.5"><span class="font-medium">Berlaku dari</span><input type="date" name="items[0][valid_from]" required min="{{ today()->toDateString() }}" value="{{ old('items.0.valid_from', today()->toDateString()) }}" class="field min-h-12 text-base"></label>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Sampai</span><input type="date" name="items[0][valid_until]" required value="{{ old('items.0.valid_until', today()->addMonths(6)->toDateString()) }}" class="field min-h-12 text-base"></label>
            </div>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span><input name="items[0][note]" maxlength="500" value="{{ old('items.0.note') }}" class="field min-h-12 text-base"></label>
            <button type="submit" class="btn btn-primary min-h-12">Konfirmasi ketersediaan</button>
        </form>
    </section>

    @if ($history->isNotEmpty())
        <section aria-labelledby="riwayat" class="mt-8">
            <h2 id="riwayat" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Riwayat perubahan</h2>
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($history as $h)
                    <li class="px-4 py-2.5"><p class="font-semibold">{{ \App\Domain\Tutor\TutorAvailabilities::dayName($h->weekday) }}, {{ substr($h->starts_at, 0, 5) }}–{{ substr($h->ends_at, 0, 5) }}</p>
                        <p class="text-caption text-muted">{{ $h->valid_from->format('d/m/Y') }}–{{ $h->valid_until->format('d/m/Y') }} · diganti {{ $h->superseded_at->format('d/m/Y H:i') }}</p></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.tentor>
