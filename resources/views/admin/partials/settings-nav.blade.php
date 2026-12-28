@php
    $navTabs = [
        'rujukan' => ['Daftar rujukan perangkat', route('admin.pengaturan'), request()->routeIs('admin.pengaturan')],
        'komponen' => ['Komponen honorarium', route('admin.pengaturan.komponen'), request()->routeIs('admin.pengaturan.komponen*')],
        'parameter' => ['Parameter kebijakan', route('admin.pengaturan.parameter'), request()->routeIs('admin.pengaturan.parameter*')],
        'akun' => ['Akun pengguna', route('admin.pengaturan.akun'), request()->routeIs('admin.pengaturan.akun*')],
        'riwayat' => ['Riwayat perubahan', route('admin.pengaturan.riwayat'), request()->routeIs('admin.pengaturan.riwayat')],
    ];
    $navActive = collect($navTabs)->filter(fn ($t) => $t[2])->keys()->first();
@endphp
<div class="mb-5">
    <x-admin.tabs label="Bagian pengaturan" :tabs="collect($navTabs)->map(fn ($t) => $t[0])->all()" :urls="collect($navTabs)->map(fn ($t) => $t[1])->all()" :active="$navActive" />
</div>
