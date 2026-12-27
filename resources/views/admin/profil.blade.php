<x-layouts.admin title="Profil">
    <p class="max-w-[72ch] text-muted">Anda masuk dengan akun pribadi. Surel dan peran hanya dapat diubah Owner.</p>
    @if (session('status'))<x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>@endif
    <form method="POST" action="{{ route('admin.profil.update') }}" class="mt-5 flex max-w-[480px] flex-col gap-4" novalidate>
        @csrf
        @method('PUT')
        <label class="flex flex-col gap-1.5"><span class="font-medium">Nama</span><input name="name" required maxlength="150" value="{{ old('name', $user->name) }}" class="field">@error('name')<span class="text-caption text-danger">{{ $message }}</span>@enderror</label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Kontak</span><input name="phone" maxlength="30" value="{{ old('phone', $user->phone) }}" class="field">@error('phone')<span class="text-caption text-danger">{{ $message }}</span>@enderror</label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Surel</span><input value="{{ $user->email }}" disabled class="field"></label>
        <div class="flex gap-3"><button type="submit" class="btn btn-primary">Simpan profil</button><a class="btn btn-secondary" href="{{ route('akun.kata-sandi') }}">Ganti kata sandi</a></div>
    </form>
</x-layouts.admin>
