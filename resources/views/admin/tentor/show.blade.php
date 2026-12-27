@php
    use App\Enums\TutorStatus;

    $edit = $errors->getBag('edit');
    $statusBag = $errors->getBag('status');
    $distanceBag = $errors->getBag('distance');
@endphp
<x-layouts.admin :title="$tutor->name">
    <nav aria-label="Jejak halaman" class="flex items-center gap-1.5 text-caption text-muted">
        <a href="{{ route('admin.tentor') }}" class="link">Tentor</a>
        <x-icon name="chevron_right" class="size-4" />
        <span class="truncate text-ink">{{ $tutor->name }}</span>
    </nav>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-[18px] leading-[26px] font-semibold">{{ $tutor->name }}</h2>
                <x-chip :tone="$status->tone()">{{ $status->label() }}</x-chip>
            </div>
            <p class="mt-1 text-caption text-muted">
                {{ $tutor->code }}
                @if ($tutor->phone) · {{ $tutor->phone }}@endif
                @if ($tutor->email) · {{ $tutor->email }}@endif
            </p>
            <p class="mt-2 flex flex-wrap items-center gap-2 text-caption text-muted">
                <x-chip :tone="$account['tone']">{{ $account['label'] }}</x-chip>
                @if ($tutor->activated_at)
                    <span>Diaktifkan {{ \App\Support\Format::date($tutor->activated_at, short: true) }}</span>
                @elseif ($tutor->invited_at)
                    <span>Undangan terakhir dikirim {{ \App\Support\Format::date($tutor->invited_at, short: true) }}</span>
                @endif
            </p>
            @unless ($status->canBeAssigned())
                <p class="mt-2 text-caption text-warning">Tentor nonaktif hari ini, jadi tidak dapat ditugaskan pada pertemuan hari ini.</p>
            @endunless
        </div>

        <div class="flex flex-wrap gap-2">
            @unless ($tutor->activated_at)
                <form method="POST" action="{{ route('admin.tentor.invitation', $tutor) }}">
                    @csrf
                    <button type="submit" data-pending-label="Mengirim…" class="btn btn-secondary">Kirim ulang undangan</button>
                </form>
            @endunless
            <button type="button" data-dialog-open="catat-status" commandfor="catat-status" command="show-modal" class="btn btn-secondary">Catat perubahan status</button>

            {{-- Hapus hanya bila belum punya riwayat apa pun; selain itu cukup catat nonaktif. --}}
            @if ($canDelete)
                <button type="button" data-dialog-open="hapus-tentor" commandfor="hapus-tentor" command="show-modal" class="btn btn-secondary text-danger">Hapus</button>
            @else
                <button type="button" disabled title="Tentor sudah memiliki riwayat; catat status nonaktif"
                        class="btn btn-secondary text-muted/50">Hapus</button>
            @endif
        </div>
    </div>

    @if ($statusBag->any())
        <x-admin.alert type="danger" class="mt-4">{{ $statusBag->first() }}</x-admin.alert>
    @endif

    <section aria-labelledby="profil" class="mt-8">
        <h3 id="profil" class="text-[16px] leading-6 font-semibold">Profil</h3>

        <form method="POST" action="{{ route('admin.tentor.update', $tutor) }}" class="mt-3 flex flex-col gap-4" novalidate>
            @csrf
            @method('PATCH')
            <input type="hidden" name="_bag" value="edit">

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Kode tentor</span>
                    <input name="code" required maxlength="30" value="{{ old('code', $tutor->code) }}" class="field">
                    @if ($edit->has('code'))<span class="text-caption text-danger">{{ $edit->first('code') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nama lengkap</span>
                    <input name="name" required maxlength="150" value="{{ old('name', $tutor->name) }}" class="field">
                    @if ($edit->has('name'))<span class="text-caption text-danger">{{ $edit->first('name') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nomor telepon</span>
                    <input name="phone" maxlength="30" value="{{ old('phone', $tutor->phone) }}" class="field">
                    @if ($edit->has('phone'))<span class="text-caption text-danger">{{ $edit->first('phone') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Surel</span>
                    <input type="email" name="email" required maxlength="150" value="{{ old('email', $tutor->email) }}" class="field">
                    @if ($edit->has('email'))<span class="text-caption text-danger">{{ $edit->first('email') }}</span>@endif
                </label>

                <div class="sm:col-span-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Alamat domisili</span>
                        <span class="text-caption text-muted">Hanya Admin yang dapat melihat alamat dan koordinat domisili.</span>
                        <input name="address" required maxlength="255" value="{{ old('address', $tutor->address) }}" class="field">
                        @if ($edit->has('address'))<span class="text-caption text-danger">{{ $edit->first('address') }}</span>@endif
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Lintang domisili</span>
                    <input name="latitude" required inputmode="decimal" value="{{ old('latitude', $tutor->latitude) }}" class="field">
                    @if ($edit->has('latitude'))<span class="text-caption text-danger">{{ $edit->first('latitude') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Bujur domisili</span>
                    <input name="longitude" required inputmode="decimal" value="{{ old('longitude', $tutor->longitude) }}" class="field">
                    @if ($edit->has('longitude'))<span class="text-caption text-danger">{{ $edit->first('longitude') }}</span>@endif
                </label>
            </div>

            <div class="rounded-card border border-line p-5">
                <h4 class="font-semibold">Rekening bank</h4>
                <p class="mt-1 text-caption text-muted">Opsional. Hanya Admin dan Owner yang dapat melihatnya; nomor rekening tidak disimpan di riwayat perubahan.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Nama bank</span>
                        <input name="bank_name" maxlength="100" value="{{ old('bank_name', $tutor->bank_name) }}" class="field">
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Nomor rekening</span>
                        <input name="bank_account_number" maxlength="50" value="{{ old('bank_account_number', $tutor->bank_account_number) }}" class="field">
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Nama pemilik</span>
                        <input name="bank_account_holder" maxlength="150" value="{{ old('bank_account_holder', $tutor->bank_account_holder) }}" class="field">
                    </label>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary">Simpan profil</button>
            </div>
        </form>
    </section>

    <section aria-labelledby="riwayat-status" class="mt-10 border-t border-line pt-8">
        <h3 id="riwayat-status" class="text-[16px] leading-6 font-semibold">Riwayat status</h3>
        <p class="mt-1 text-caption text-muted">Status pada suatu tanggal diambil dari perubahan terakhir yang berlakunya sama dengan atau sebelum tanggal itu.</p>

        <div class="mt-3 flex flex-col gap-2">
            @forelse ($tutor->statusChanges->sortByDesc('effective_from') as $change)
                <div class="flex flex-wrap items-center gap-3 rounded-card border border-line px-5 py-3">
                    <x-chip :tone="$change->status->tone()">{{ $change->status->label() }}</x-chip>
                    <span class="font-medium">Sejak {{ \App\Support\Format::date($change->effective_from, short: true) }}</span>
                    <span class="text-caption text-muted">
                        @if ($change->reason_code) {{ $change->reason_code->label() }}@endif
                        @if ($change->return_on) · kembali {{ \App\Support\Format::date($change->return_on, short: true) }}@endif
                        @if ($change->reason_note) · {{ $change->reason_note }}@endif
                        @if ($change->author) · dicatat {{ $change->author->name }}@endif
                    </span>
                </div>
            @empty
                <p class="rounded-card border border-line px-5 py-6 text-center text-muted">Belum ada perubahan status. Tentor dianggap aktif.</p>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="jarak" class="mt-10 border-t border-line pt-8">
        <h3 id="jarak" class="text-[16px] leading-6 font-semibold">Jarak ke sekolah</h3>
        <p class="mt-1 text-caption text-muted">
            Dipakai sebagai acuan uang transportasi. Perkiraan garis lurus terisi otomatis sebagai bantuan; jarak tempuh jalan tidak boleh lebih kecil dari garis lurus, dan alasan pengisian manual wajib diisi.
        </p>

        @if ($distanceBag->any())
            <x-admin.alert type="danger" class="mt-4">{{ $distanceBag->first() }}</x-admin.alert>
        @endif

        <div class="mt-4 overflow-hidden rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="border-b border-line bg-quiet/40">
                    <tr class="text-caption text-muted">
                        <th class="px-5 py-3 font-medium">Sekolah</th>
                        <th class="px-5 py-3 font-medium">Jarak berlaku</th>
                        <th class="px-5 py-3 font-medium max-sm:hidden">Perkiraan garis lurus</th>
                        <th class="px-5 py-3 font-medium">Isi jarak</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($distances as $row)
                        <tr class="border-b border-line last:border-0">
                            <td class="px-5 py-3">
                                {{ $row['school']->name }}
                                <span class="block text-caption text-muted">{{ $row['school']->regency }}</span>
                            </td>
                            <td class="px-5 py-3">
                                @if ($row['distance'])
                                    <span class="font-medium tabular-nums">{{ $row['distance']->label() }}</span>
                                    <span class="block text-caption text-muted">
                                        {{ $row['distance']->source->label() }} · {{ \App\Support\Format::date($row['distance']->determined_on, short: true) }}
                                    </span>
                                @else
                                    <span class="text-warning">Jarak Belum Tersedia</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 tabular-nums text-muted max-sm:hidden">
                                @if ($row['estimate_km'] !== null)
                                    ± {{ \App\Support\Format::km($row['estimate_km']) }} km
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('admin.tentor.distances.store', $tutor) }}" class="flex flex-wrap items-end gap-2">
                                    @csrf
                                    <input type="hidden" name="_bag" value="distance">
                                    <input type="hidden" name="school_id" value="{{ $row['school']->id }}">
                                    <label class="flex flex-col gap-1">
                                        <span class="sr-only">Jarak ke {{ $row['school']->name }} dalam km</span>
                                        <input name="km" inputmode="decimal" required class="field h-10 w-24"
                                               value="{{ old('_bag') === 'distance' && (int) old('school_id') === $row['school']->id ? old('km') : ($row['estimate_km'] !== null ? \App\Support\Format::km($row['estimate_km']) : '') }}"
                                               placeholder="km">
                                    </label>
                                    <label class="flex flex-col gap-1">
                                        <span class="sr-only">Alasan pengisian jarak ke {{ $row['school']->name }}</span>
                                        <input name="note" required maxlength="255" class="field h-10 w-44"
                                               value="{{ old('_bag') === 'distance' && (int) old('school_id') === $row['school']->id ? old('note') : '' }}"
                                               placeholder="Alasan (mis. via jalan raya)">
                                    </label>
                                    <button type="submit" class="btn btn-secondary h-10 px-3 text-caption">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-muted">Belum ada sekolah aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @unless ($tutor->latitude && $tutor->longitude)
            <p class="mt-3 text-caption text-warning">Koordinat domisili belum diisi, jadi perkiraan garis lurus tidak dapat dihitung.</p>
        @endunless
    </section>

    @if ($canDelete)
        <dialog id="hapus-tentor" aria-labelledby="judul-hapus-tentor"
                class="m-auto w-[min(440px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.tentor.destroy', $tutor) }}" class="flex flex-col gap-5 p-6">
                @csrf
                @method('DELETE')
                <h2 id="judul-hapus-tentor" class="text-[18px] leading-[26px] font-semibold">Hapus {{ $tutor->name }}?</h2>
                <p class="text-muted">Tentor ini belum memiliki riwayat apa pun, jadi dapat dihapus permanen.</p>
                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </dialog>
    @endif

    <dialog id="catat-status" aria-labelledby="judul-status" @if ($statusBag->any()) data-open-on-load @endif
            class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.tentor.status.store', $tutor) }}" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="status">
            <h2 id="judul-status" class="text-[18px] leading-[26px] font-semibold">Catat perubahan status</h2>
            <p class="text-caption text-muted">Tanggal berlaku boleh mundur. Alasan cuti wajib menyertakan tanggal kembali; tentor otomatis aktif kembali pada tanggal itu.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Status</span>
                    <select name="status" class="field" required>
                        @foreach ($statuses as $case)
                            <option value="{{ $case->value }}" @selected($statusBag->any() ? old('status') === $case->value : $case === TutorStatus::Inactive)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tanggal berlaku</span>
                    <input type="date" name="effective_from" required value="{{ $statusBag->any() ? old('effective_from') : '' }}" class="field">
                    @if ($statusBag->has('effective_from'))<span class="text-caption text-danger">{{ $statusBag->first('effective_from') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Alasan <span class="font-normal text-muted">(wajib bila nonaktif)</span></span>
                    <select name="reason_code" class="field">
                        <option value="">—</option>
                        @foreach ($reasons as $case)
                            <option value="{{ $case->value }}" @selected($statusBag->any() && old('reason_code') === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                    @if ($statusBag->has('reason_code'))<span class="text-caption text-danger">{{ $statusBag->first('reason_code') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tanggal kembali <span class="font-normal text-muted">(untuk cuti)</span></span>
                    <input type="date" name="return_on" value="{{ $statusBag->any() ? old('return_on') : '' }}" class="field">
                    @if ($statusBag->has('return_on'))<span class="text-caption text-danger">{{ $statusBag->first('return_on') }}</span>@endif
                </label>

                <div class="sm:col-span-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Keterangan <span class="font-normal text-muted">(wajib bila alasan Lainnya)</span></span>
                        <input name="reason_note" maxlength="255" value="{{ $statusBag->any() ? old('reason_note') : '' }}" class="field">
                        @if ($statusBag->has('reason_note'))<span class="text-caption text-danger">{{ $statusBag->first('reason_note') }}</span>@endif
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>
    @include('admin.partials.history', ['type' => 'tutor', 'id' => $tutor->id])
</x-layouts.admin>
