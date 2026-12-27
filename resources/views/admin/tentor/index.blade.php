@php
    $tutorBag = $errors->getBag('tutor');
@endphp
<x-layouts.admin title="Tentor">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <p class="text-muted">{{ $tutors->total() }} tentor terdaftar. Satu identitas tentor dipakai seluruh modul.</p>
        <button type="button" data-dialog-open="tambah-tentor" commandfor="tambah-tentor" command="show-modal" class="btn btn-primary">Tambah tentor</button>
    </div>

    @if ($tutorBag->any())
        <x-admin.alert type="danger" class="mt-4">{{ $tutorBag->first() }}</x-admin.alert>
    @endif

    <form method="GET" class="mt-5 flex flex-wrap items-end gap-3">
        <label class="min-w-[220px] flex-1 flex flex-col gap-1.5">
            <span class="font-medium">Cari tentor</span>
            <input name="search" value="{{ $search }}" placeholder="Nama, kode, telepon, atau email" class="field">
        </label>

        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Status hari ini</span>
            <select name="status" class="field">
                <option value="">Semua</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>
        </label>

        <button type="submit" class="btn btn-secondary">Terapkan</button>
    </form>

    <div class="mt-6 overflow-hidden rounded-card border border-line">
        <table class="w-full text-left">
            <thead class="border-b border-line bg-quiet/40">
                <tr class="text-caption text-muted">
                    <th class="px-5 py-3 font-medium">Kode</th>
                    <th class="px-5 py-3 font-medium">Nama</th>
                    <th class="px-5 py-3 font-medium max-md:hidden">Kontak</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tutors as $tutor)
                    @php($tutorStatus = $tutor->statusOn())
                    <tr class="border-b border-line last:border-0 transition-colors hover:bg-royal-50">
                        <td class="px-5 py-3 tabular-nums text-muted">{{ $tutor->code }}</td>
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.tentor.show', $tutor) }}" class="font-medium text-royal hover:underline">{{ $tutor->name }}</a>
                        </td>
                        <td class="px-5 py-3 text-muted max-md:hidden">{{ $tutor->phone ?? $tutor->email ?? '—' }}</td>
                        <td class="px-5 py-3">
                            <x-chip :tone="$tutorStatus->tone()">{{ $tutorStatus->label() }}</x-chip>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-muted">
                        {{ filled($search) || $status ? 'Tidak ada tentor yang cocok.' : 'Belum ada tentor.' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tutors->hasPages())
        <div class="mt-4">{{ $tutors->links() }}</div>
    @endif

    <dialog id="tambah-tentor" aria-labelledby="judul-tentor" @if ($tutorBag->any()) data-open-on-load @endif
            class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.tentor.store') }}" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="tutor">
            <h2 id="judul-tentor" class="text-[18px] leading-[26px] font-semibold">Tambah tentor</h2>
            <p class="text-caption text-muted">Minimal satu kontak wajib diisi. Koordinat domisili hanya terlihat oleh Admin.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Kode tentor</span>
                    <input name="code" required maxlength="30" placeholder="TNT-001" value="{{ $tutorBag->any() ? old('code') : '' }}" class="field">
                    @if ($tutorBag->has('code'))<span class="text-caption text-danger">{{ $tutorBag->first('code') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nama lengkap</span>
                    <input name="name" required maxlength="150" value="{{ $tutorBag->any() ? old('name') : '' }}" class="field">
                    @if ($tutorBag->has('name'))<span class="text-caption text-danger">{{ $tutorBag->first('name') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nomor telepon</span>
                    <input name="phone" maxlength="30" value="{{ $tutorBag->any() ? old('phone') : '' }}" class="field">
                    @if ($tutorBag->has('phone'))<span class="text-caption text-danger">{{ $tutorBag->first('phone') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Surel</span>
                    <input type="email" name="email" required maxlength="150" value="{{ $tutorBag->any() ? old('email') : '' }}" class="field">
                    <span class="text-caption text-muted">Akun tentor dibuat dan undangan aktivasi dikirim ke surel ini.</span>
                    @if ($tutorBag->has('email'))<span class="text-caption text-danger">{{ $tutorBag->first('email') }}</span>@endif
                </label>

                <div class="sm:col-span-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Alamat domisili</span>
                        <input name="address" required maxlength="255" value="{{ $tutorBag->any() ? old('address') : '' }}" class="field">
                        @if ($tutorBag->has('address'))<span class="text-caption text-danger">{{ $tutorBag->first('address') }}</span>@endif
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Lintang domisili</span>
                    <input name="latitude" required inputmode="decimal" value="{{ $tutorBag->any() ? old('latitude') : '' }}" class="field">
                    @if ($tutorBag->has('latitude'))<span class="text-caption text-danger">{{ $tutorBag->first('latitude') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Bujur domisili</span>
                    <input name="longitude" required inputmode="decimal" value="{{ $tutorBag->any() ? old('longitude') : '' }}" class="field">
                    @if ($tutorBag->has('longitude'))<span class="text-caption text-danger">{{ $tutorBag->first('longitude') }}</span>@endif
                </label>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>
</x-layouts.admin>
