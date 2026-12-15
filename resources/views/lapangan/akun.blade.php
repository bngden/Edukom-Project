<x-layouts.lapangan title="Akun" active="akun">
    @if (session('status'))<x-alert type="success" class="mb-4">{{ session('status') }}</x-alert>@endif

    <div class="md:grid md:grid-cols-12 md:items-start md:gap-6">
    <div class="md:col-span-5">
    <article class="pixel-grid relative flex items-center gap-3 overflow-hidden rounded-card bg-royal p-4 text-white md:p-6">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-full border border-white/25 bg-white/15 text-[18px] leading-6 font-extrabold" aria-hidden="true">{{ \Illuminate\Support\Str::of($user->name)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}</span>
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <div class="flex flex-wrap items-center gap-2"><h2 class="truncate text-[18px] leading-6 font-extrabold tracking-tight">{{ $user->name }}</h2><span class="shrink-0 rounded-[2px] bg-jingga px-2 py-0.5 text-[11px] leading-[14px] font-medium text-white">{{ $user->role->label() }}</span></div>
            <p class="truncate text-[12px] leading-4 opacity-90 tabular-nums">{{ $user->email }}@if ($user->phone) · {{ $user->phone }}@endif</p>
        </div>
    </article>
    <nav aria-label="Menu akun" class="mt-5 flex flex-col gap-4">
        <ul class="divide-y divide-line overflow-hidden rounded-card border border-line bg-white">
            <li><a href="{{ route($p.'.notifikasi') }}" class="card-lift group flex min-h-14 items-center justify-between gap-2 px-4 py-3"><span class="flex min-w-0 items-center gap-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="notifications" class="size-5" /></span><span class="truncate text-[14px] leading-5 font-semibold">Notifikasi</span></span><x-icon name="chevron_right" class="chev size-[18px] shrink-0 text-muted" /></a></li>
            @if ($p === 'kurir')
                <li><a href="{{ route('kurir.riwayat') }}" class="card-lift group flex min-h-14 items-center justify-between gap-2 px-4 py-3"><span class="flex min-w-0 items-center gap-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-royal-50 text-royal"><x-icon name="history" class="size-5" /></span><span class="truncate text-[14px] leading-5 font-semibold">Riwayat tugas selesai</span></span><x-icon name="chevron_right" class="chev size-[18px] shrink-0 text-muted" /></a></li>
            @endif
            <li><a href="{{ route('akun.kata-sandi') }}" class="card-lift group flex min-h-14 items-center justify-between gap-2 px-4 py-3"><span class="flex min-w-0 items-center gap-3"><span class="tile flex size-9 shrink-0 items-center justify-center rounded-[12px] bg-surface border border-line text-muted"><x-icon name="lock" class="size-5" /></span><span class="truncate text-[14px] leading-5 font-semibold">Ganti kata sandi</span></span><x-icon name="chevron_right" class="chev size-[18px] shrink-0 text-muted" /></a></li>
        </ul>
    </nav>
    </div>
    <div class="md:col-span-7">
    <section aria-labelledby="kontak" class="mt-6 md:mt-0">
        <h2 id="kontak" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>Kontak</h2>
        <form method="POST" action="{{ route($p.'.akun.update') }}" class="mt-3 flex flex-col gap-4" novalidate>
            @csrf
            @method('PUT')
            <label class="flex flex-col gap-1.5"><span class="font-medium">Nomor kontak</span><input name="phone" inputmode="tel" required maxlength="30" value="{{ old('phone', $user->phone) }}" class="field min-h-12 text-base">@error('phone')<span class="text-caption text-danger">{{ $message }}</span>@enderror</label>
            <button type="submit" class="btn btn-primary min-h-12">Simpan kontak</button>
        </form>
    </section>
    <section aria-labelledby="data-admin" class="mt-8">
        <h2 id="data-admin" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-jingga" aria-hidden="true"></span>Data yang diubah Admin</h2>
        <p class="mt-1 text-muted">Hubungi Admin untuk mengubah nama atau surel.</p>
        <dl class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
            @foreach (['Nama' => $user->name, 'Surel (untuk masuk)' => $user->email, 'Peran' => $user->role->label()] as $label => $value)
                <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">{{ $label }}</dt><dd class="font-semibold break-all">{{ $value ?: '—' }}</dd></div>
            @endforeach
        </dl>
    </section>
    </div>
    </div>
</x-layouts.lapangan>
