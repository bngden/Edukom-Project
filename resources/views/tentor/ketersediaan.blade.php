<x-layouts.tentor title="Ketersediaan" active="akun">
    @if (session('status'))<x-alert type="success" class="mb-4">{{ session('status') }}</x-alert>@endif
    @if ($errors->any())<x-alert type="danger" class="mb-4">{{ $errors->first() }}</x-alert>@endif

    <a href="{{ route('tentor.akun') }}" class="group mb-3 inline-flex items-center gap-1 text-[12px] leading-4 font-medium text-royal"><x-icon name="chevron_left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />Kembali ke Akun</a>
    <span class="sr-only">Ketersediaan mengajar</span>
    <div class="grid items-start gap-4 lg:grid-cols-12 lg:gap-6">
    <section aria-labelledby="aktif" class="flex min-w-0 flex-col gap-3 lg:col-span-6">
        <div class="flex items-center justify-between gap-2"><h2 id="aktif" class="flex items-center gap-2 text-[18px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Ketersediaan saya</h2><span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ count($active) }} slot aktif</span></div>
        @forelse ($active as $a)
            <article class="card-lift flex flex-col gap-3 rounded-card border border-line bg-white p-4">
                <span class="sr-only">{{ \App\Domain\Tutor\TutorAvailabilities::dayName($a->weekday) }}, {{ substr($a->starts_at, 0, 5) }}–{{ substr($a->ends_at, 0, 5) }}</span>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2"><span class="inline-flex items-center rounded-full bg-royal-50 px-2.5 py-0.5 text-[11px] leading-[14px] font-semibold tracking-wider text-royal uppercase">{{ \App\Domain\Tutor\TutorAvailabilities::dayName($a->weekday) }}</span><span class="inline-flex items-center gap-1 text-[11px] leading-[14px] font-medium text-[#156e44]"><span class="size-2 shrink-0 rounded-full bg-[#16a34a]"></span>Aktif</span></div>
                    <span class="text-[11px] leading-[14px] font-medium text-muted tabular-nums">{{ $a->valid_from->translatedFormat('d M Y') }} – {{ $a->valid_until->translatedFormat('d M Y') }}</span>
                </div>
                <div class="flex items-center justify-center gap-3 rounded-[12px] bg-surface px-3 py-2"><span class="text-[18px] leading-6 font-extrabold tabular-nums">{{ str_replace(':', '.', substr($a->starts_at, 0, 5)) }}</span><x-icon name="arrow_forward" class="size-[18px] text-muted" /><span class="text-[18px] leading-6 font-extrabold tabular-nums">{{ str_replace(':', '.', substr($a->ends_at, 0, 5)) }}</span></div>
                @if ($a->note)<p class="text-[12px] leading-4 text-muted text-pretty">{{ $a->note }}</p>@endif
            </article>
        @empty
            <p class="rounded-card border border-line bg-white px-4 py-6 text-center text-muted">Belum mengisi ketersediaan. Admin akan berkoordinasi dengan Anda saat menyusun jadwal.</p>
        @endforelse
    </section>

    <div class="flex min-w-0 flex-col gap-4 lg:col-span-6"><section aria-labelledby="baru" class="flex flex-col gap-1 rounded-card border border-line bg-white p-4 md:p-5">
        <h2 id="baru" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Tambah atau ubah</h2>
        <p class="mt-1 flex items-start gap-2 rounded-[12px] bg-royal-50 p-3 text-[12px] leading-4 text-pretty"><x-icon name="info" class="size-[18px] shrink-0 text-royal" />Menggantikan ketersediaan lama pada hari dan tanggal yang sama. Jadwal yang sudah terbit tidak berubah.</p>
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
            <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-royal px-5 text-[14px] leading-5 font-semibold text-white transition-all duration-150 hover:opacity-90 active:scale-[0.97]">Konfirmasi ketersediaan</button>
        </form>
    </section>

    @if ($history->isNotEmpty())
        <section aria-labelledby="riwayat">
            <h2 id="riwayat" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Riwayat perubahan</h2>
            <ul class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($history as $h)
                    <li class="px-4 py-2.5"><p class="font-semibold">{{ \App\Domain\Tutor\TutorAvailabilities::dayName($h->weekday) }}, {{ substr($h->starts_at, 0, 5) }}–{{ substr($h->ends_at, 0, 5) }}</p>
                        <p class="text-caption text-muted">{{ $h->valid_from->format('d/m/Y') }}–{{ $h->valid_until->format('d/m/Y') }} · diganti {{ $h->superseded_at->format('d/m/Y H:i') }}</p></li>
                @endforeach
            </ul>
        </section>
    @endif
    </div>
    </div>
</x-layouts.tentor>
