@php
    $create = $errors->create;
@endphp
<x-layouts.admin title="Akun Pengguna">
    @include('admin.partials.settings-nav')
    <p class="max-w-[72ch] text-muted">
        Admin mengelola akun Tentor, Kurir, dan Teknisi. Akun tidak dihapus agar riwayat pekerjaannya tetap tersimpan; akun Tentor dibuat dari data tentor,
        dan akun Admin dikelola Owner.
    </p>

    @if (session('status'))<x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>@endif
    @if ($errors->any() && ! $create->any())<x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>@endif

    <form method="GET" action="{{ route('admin.pengaturan.akun') }}" class="mt-5 flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Peran</span>
            <select name="peran" class="field"><option value="">Semua</option>@foreach (['tentor' => 'Tentor', 'kurir' => 'Kurir', 'teknisi' => 'Teknisi'] as $v => $l)<option value="{{ $v }}" @selected($role === $v)>{{ $l }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field"><option value="">Semua</option>@foreach (['active' => 'Aktif', 'invited' => 'Menunggu Aktivasi', 'inactive' => 'Nonaktif'] as $v => $l)<option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>@endforeach</select></label>
        <button type="submit" class="btn btn-secondary">Terapkan</button>
    </form>

    <section aria-labelledby="buat-akun" class="mt-6 rounded-card border border-line p-5">
        <h2 id="buat-akun" class="text-[16px] font-semibold">Buat akun Kurir atau Teknisi</h2>
        <form method="POST" action="{{ route('admin.pengaturan.akun.store') }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="create">
            <label class="flex flex-col gap-1.5"><span class="font-medium">Nama</span><input name="name" required maxlength="150" value="{{ old('name') }}" class="field">@if ($create->has('name'))<span class="text-caption text-danger">{{ $create->first('name') }}</span>@endif</label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Surel</span><input type="email" name="email" required maxlength="150" value="{{ old('email') }}" class="field">@if ($create->has('email'))<span class="text-caption text-danger">{{ $create->first('email') }}</span>@endif</label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Kontak</span><input name="phone" maxlength="30" value="{{ old('phone') }}" class="field">@if ($create->has('phone'))<span class="text-caption text-danger">{{ $create->first('phone') }}</span>@endif</label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Peran</span>
                <select name="role" required class="field">@foreach ($creatable as $r)<option value="{{ $r->value }}" @selected(old('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select>
                @if ($create->has('role'))<span class="text-caption text-danger">{{ $create->first('role') }}</span>@endif</label>
            <div class="sm:col-span-2 lg:col-span-4"><button type="submit" class="btn btn-primary">Buat akun dan kirim undangan</button></div>
        </form>
    </section>

    @if ($users->isEmpty())
        <p class="mt-6 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada akun yang cocok dengan penyaring ini.</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-card border border-line">
            @foreach ($users as $u)
                @php $st = \App\Domain\Access\UserAccounts::status($u); @endphp
                <li class="flex flex-wrap items-center gap-x-6 gap-y-2 px-5 py-3">
                    <span class="min-w-48 flex-1"><span class="block font-medium">{{ $u->name }}</span><span class="block text-caption text-muted">{{ $u->email }}{{ $u->phone ? ' · '.$u->phone : '' }}</span></span>
                    <span>{{ $u->role->label() }}</span>
                    <x-chip :tone="$st['tone']">{{ $st['label'] }}</x-chip>
                    <span class="flex gap-2">
                        @if ($u->is_active)
                            <form method="POST" action="{{ route('admin.pengaturan.akun.deactivate', $u) }}">@csrf<button class="btn btn-secondary" type="submit">Nonaktifkan</button></form>
                        @else
                            <form method="POST" action="{{ route('admin.pengaturan.akun.reactivate', $u) }}">@csrf<button class="btn btn-secondary" type="submit">Aktifkan kembali</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.pengaturan.akun.reset', $u) }}">@csrf<button class="btn btn-secondary" type="submit">Atur ulang kata sandi</button></form>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
