@php
    $create = $errors->create;
@endphp
<x-layouts.admin title="Akun Pengguna">
    @include('admin.partials.settings-nav')

    @if (session('status'))<x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>@endif
    @if ($errors->any() && ! $create->any())<x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>@endif

    <div class="mb-4 flex">
        <x-admin.button variant="primary" data-dialog-open="tambah-akun" commandfor="tambah-akun" command="show-modal" class="max-md:w-full">Buat akun Kurir atau Teknisi</x-admin.button>
    </div>

    <form method="GET" action="{{ route('admin.pengaturan.akun') }}" class="flex flex-wrap items-end gap-3">
        <x-admin.field label="Peran">
            <select name="peran" class="admin-control"><option value="">Semua</option>@foreach (['tentor' => 'Tentor', 'kurir' => 'Kurir', 'teknisi' => 'Teknisi'] as $v => $l)<option value="{{ $v }}" @selected($role === $v)>{{ $l }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Status">
            <select name="status" class="admin-control"><option value="">Semua</option>@foreach (['active' => 'Aktif', 'invited' => 'Menunggu Aktivasi', 'inactive' => 'Nonaktif'] as $v => $l)<option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.button type="submit" variant="primary">Terapkan</x-admin.button>
    </form>

    @if ($users->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Belum ada akun yang cocok dengan penyaring ini.</p>
    @else
        <x-admin.table :heads="['Nama', 'Kontak', 'Peran', 'Status', '']" class="mt-4">
            @foreach ($users as $u)
                @php $st = \App\Domain\Access\UserAccounts::status($u); @endphp
                <tr class="align-top">
                    <x-admin.td label="Nama" strong>{{ $u->name }}<span class="block text-[13px] font-normal text-muted">{{ $u->email }}</span></x-admin.td>
                    <x-admin.td label="Kontak" class="tabular-nums">{{ $u->phone ?: '—' }}</x-admin.td>
                    <x-admin.td label="Peran">{{ $u->role->label() }}</x-admin.td>
                    <x-admin.td label="Status"><x-admin.status :tone="$st['tone']">{{ $st['label'] }}</x-admin.status></x-admin.td>
                    <x-admin.td label="" :actions="true">
                        <div class="flex flex-wrap items-center justify-end gap-x-4">
                            @if ($u->is_active)
                                <form method="POST" action="{{ route('admin.pengaturan.akun.deactivate', $u) }}">@csrf<x-admin.button type="submit" variant="link-danger" class="min-h-[44px]">Nonaktifkan</x-admin.button></form>
                            @else
                                <form method="POST" action="{{ route('admin.pengaturan.akun.reactivate', $u) }}">@csrf<x-admin.button type="submit" variant="link" class="min-h-[44px]">Aktifkan kembali</x-admin.button></form>
                            @endif
                            <form method="POST" action="{{ route('admin.pengaturan.akun.reset', $u) }}">@csrf<x-admin.button type="submit" variant="link" class="min-h-[44px]">Atur ulang kata sandi</x-admin.button></form>
                        </div>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif

    <x-admin.dialog id="tambah-akun" title="Buat akun Kurir atau Teknisi" :open-on-load="$create->any()">
        <form method="POST" action="{{ route('admin.pengaturan.akun.store') }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="create">
            <x-admin.field label="Nama" :error="$create->first('name')"><input name="name" required maxlength="150" value="{{ old('name') }}" class="admin-control"></x-admin.field>
            <x-admin.field label="Surel" :error="$create->first('email')"><input type="email" name="email" required maxlength="150" value="{{ old('email') }}" class="admin-control"></x-admin.field>
            <x-admin.field label="Kontak" :error="$create->first('phone')"><input name="phone" maxlength="30" value="{{ old('phone') }}" class="admin-control"></x-admin.field>
            <x-admin.field label="Peran" :error="$create->first('role')">
                <select name="role" required class="admin-control">@foreach ($creatable as $r)<option value="{{ $r->value }}" @selected(old('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select>
            </x-admin.field>
            <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Buat akun dan kirim undangan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
