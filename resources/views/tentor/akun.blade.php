<x-layouts.tentor title="Akun" active="akun">
    @if (session('status'))<x-alert type="success" class="mb-4">{{ session('status') }}</x-alert>@endif

    <div class="md:grid md:grid-cols-12 md:items-start md:gap-6">
    <div class="md:col-span-5">
    <article class="pixel-grid relative overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
        <div class="absolute top-3 right-3 grid grid-cols-2 gap-1" aria-hidden="true"><span class="pixel-float size-1.5 rounded-[2px] bg-jingga"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="size-1.5 rounded-[2px] bg-white/25"></span><span class="pixel-pulse size-1.5 rounded-[2px] bg-jingga"></span></div>
        <div class="relative flex items-center gap-3">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-jingga text-[20px] font-extrabold text-ink" aria-hidden="true">{{ \Illuminate\Support\Str::of($tutor->name)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span>
            <div class="min-w-0"><p class="truncate text-[18px] leading-6 font-extrabold tracking-tight">{{ $tutor->name }}</p><p class="text-[12px] text-white/90">{{ $tutor->code }}</p></div>
        </div>
    </article>
    <nav aria-label="Menu akun" class="stagger mt-4 flex flex-col gap-2">
        <a href="{{ route('tentor.dokumen') }}" class="card-lift group flex min-h-14 items-center gap-3 rounded-card border border-line bg-white px-4 py-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="folder" class="size-5" /></span><span class="flex-1 font-semibold">Dokumen administrasi</span><x-icon name="chevron_right" class="chev size-5 text-muted" /></a>
        <a href="{{ route('tentor.honorarium') }}" class="card-lift group flex min-h-14 items-center gap-3 rounded-card border border-line bg-white px-4 py-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="account_balance_wallet" class="size-5" /></span><span class="flex-1 font-semibold">Slip honorarium</span><x-icon name="chevron_right" class="chev size-5 text-muted" /></a>
        <a href="{{ route('tentor.rekap') }}" class="card-lift group flex min-h-14 items-center gap-3 rounded-card border border-line bg-white px-4 py-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="bar_chart" class="size-5" /></span><span class="flex-1 font-semibold">Rekap administrasi</span><x-icon name="chevron_right" class="chev size-5 text-muted" /></a>
        <a href="{{ route('tentor.kurikulum') }}" class="card-lift group flex min-h-14 items-center gap-3 rounded-card border border-line bg-white px-4 py-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="menu_book" class="size-5" /></span><span class="flex-1 font-semibold">Kurikulum sekolah</span><x-icon name="chevron_right" class="chev size-5 text-muted" /></a>
        <a href="{{ route('tentor.kendala') }}" class="card-lift group flex min-h-14 items-center gap-3 rounded-card border border-line bg-white px-4 py-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="build" class="size-5" /></span><span class="flex-1 font-semibold">Kendala perangkat</span><x-icon name="chevron_right" class="chev size-5 text-muted" /></a>
        <a href="{{ route('tentor.ketersediaan') }}" class="card-lift group flex min-h-14 items-center gap-3 rounded-card border border-line bg-white px-4 py-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="calendar_today" class="size-5" /></span><span class="flex-1 font-semibold">Ketersediaan mengajar</span><x-icon name="chevron_right" class="chev size-5 text-muted" /></a>
        <a href="{{ route('akun.kata-sandi') }}" class="card-lift group flex min-h-14 items-center gap-3 rounded-card border border-line bg-white px-4 py-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="key" class="size-5" /></span><span class="flex-1 font-semibold">Ganti kata sandi</span><x-icon name="chevron_right" class="chev size-5 text-muted" /></a>
    </nav>
    </div>
    <div class="md:col-span-7">
    <section aria-labelledby="kontak" class="mt-6 md:mt-0">
        <h2 id="kontak" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Kontak</h2>
        <form method="POST" action="{{ route('tentor.akun.update') }}" class="mt-3 flex flex-col gap-4" novalidate>
            @csrf
            @method('PUT')
            <label class="flex flex-col gap-1.5"><span class="font-medium">Telepon</span><input name="phone" inputmode="tel" required maxlength="30" value="{{ old('phone', $tutor->phone) }}" class="field min-h-12 text-base">@error('phone')<span class="text-caption text-danger">{{ $message }}</span>@enderror</label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Surel (untuk masuk)</span><input name="email" type="email" required maxlength="150" autocomplete="email" value="{{ old('email', $tutor->email) }}" class="field min-h-12 text-base">@error('email')<span class="text-caption text-danger">{{ $message }}</span>@enderror</label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Kata sandi saat ini <span class="font-normal text-muted">(wajib bila surel diganti)</span></span><input name="current_password" type="password" autocomplete="current-password" class="field min-h-12 text-base">@error('current_password')<span class="text-caption text-danger">{{ $message }}</span>@enderror</label>
            <button type="submit" class="btn btn-primary min-h-12">Simpan kontak</button>
        </form>
    </section>

    <section aria-labelledby="data-admin" class="mt-8">
        <h2 id="data-admin" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Data yang diubah Admin</h2>
        <p class="mt-1 text-muted">Hubungi Admin untuk mengubah nama, domisili, atau rekening bank.</p>
        <dl class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
            @foreach (['Nama' => $tutor->name, 'Kode tentor' => $tutor->code, 'Alamat domisili' => $tutor->address, 'Bank' => $tutor->bank_name, 'Nomor rekening' => $tutor->bank_account_number, 'Nama pemilik rekening' => $tutor->bank_account_holder] as $label => $value)
                <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">{{ $label }}</dt><dd class="font-semibold">{{ $value ?: '—' }}</dd></div>
            @endforeach
        </dl>
    </section>

    </div>
    </div>
</x-layouts.tentor>
