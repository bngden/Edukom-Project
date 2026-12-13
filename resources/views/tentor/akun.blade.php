<x-layouts.tentor title="Akun" active="akun">
    @if (session('status'))<x-alert type="success" class="mb-4">{{ session('status') }}</x-alert>@endif

    <section aria-labelledby="kontak">
        <h2 id="kontak" class="text-[16px] leading-6 font-semibold">Kontak</h2>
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
        <h2 id="data-admin" class="text-[16px] leading-6 font-semibold">Data yang diubah Admin</h2>
        <p class="mt-1 text-muted">Hubungi Admin untuk mengubah nama, domisili, atau rekening bank.</p>
        <dl class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
            @foreach (['Nama' => $tutor->name, 'Kode tentor' => $tutor->code, 'Alamat domisili' => $tutor->address, 'Bank' => $tutor->bank_name, 'Nomor rekening' => $tutor->bank_account_number, 'Nama pemilik rekening' => $tutor->bank_account_holder] as $label => $value)
                <div class="flex flex-col px-4 py-2.5"><dt class="text-caption text-muted">{{ $label }}</dt><dd class="font-medium">{{ $value ?: '—' }}</dd></div>
            @endforeach
        </dl>
    </section>

    <a href="{{ route('tentor.dokumen') }}" class="btn btn-secondary mt-8 min-h-12 w-full justify-center">Dokumen administrasi</a>
    <a href="{{ route('tentor.honorarium') }}" class="btn btn-secondary mt-3 min-h-12 w-full justify-center">Slip honorarium</a>
    <a href="{{ route('tentor.rekap') }}" class="btn btn-secondary mt-3 min-h-12 w-full justify-center">Rekap administrasi</a>
    <a href="{{ route('tentor.kurikulum') }}" class="btn btn-secondary mt-3 min-h-12 w-full justify-center">Kurikulum sekolah</a>
    <a href="{{ route('tentor.kendala') }}" class="btn btn-secondary mt-3 min-h-12 w-full justify-center">Kendala perangkat</a>
    <a href="{{ route('tentor.ketersediaan') }}" class="btn btn-secondary mt-3 min-h-12 w-full justify-center">Ketersediaan mengajar</a>
    <a href="{{ route('akun.kata-sandi') }}" class="btn btn-secondary mt-3 min-h-12 w-full justify-center">Ganti kata sandi</a>
</x-layouts.tentor>
