@php
    use App\Enums\TutorStatus;
    use App\Support\Format;

    $edit = $errors->getBag('edit');
    $statusBag = $errors->getBag('status');
    $distanceBag = $errors->getBag('distance');
    $isActive = $status === TutorStatus::Active;
    // Perubahan status yang sedang berlaku hari ini; dipakai untuk "Nonaktif sejak ...".
    $current = $isActive ? null : $tutor->statusChanges->filter(fn ($c) => $c->effective_from->lte(today()))->last();
    $statusFailed = $statusBag->any();
    $openDeactivate = $statusFailed && old('status') === 'inactive';
    $openActivate = $statusFailed && old('status') === 'active';
    $err = fn (string $f) => $edit->has($f) ? $edit->first($f) : null;
    $dist = fn (int $schoolId, string $f) => old('_bag') === 'distance' && (int) old('school_id') === $schoolId ? old($f) : '';
@endphp
<x-layouts.admin :title="$tutor->name">
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
            <div class="flex flex-col gap-1.5">
                <a href="{{ route('admin.tentor') }}" class="inline-flex min-h-[44px] items-center gap-1 text-[13px] font-medium text-royal hover:underline md:min-h-0"><x-icon name="chevron_left" class="size-4" />Kembali ke Tentor</a>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[14px]">
                    @if ($isActive)
                        <x-admin.status :tone="$status->tone()" class="font-medium">{{ $status->label() }}</x-admin.status>
                    @else
                        <x-admin.status :tone="$status->tone()" class="font-medium">{{ $current ? 'Nonaktif sejak '.Format::date($current->effective_from, short: true) : 'Nonaktif' }}</x-admin.status>
                        @if ($current?->reason_code)<span class="text-muted">{{ $current->reason_code->label() }}</span>@endif
                    @endif
                    <span class="tabular-nums text-muted">{{ $tutor->code }}</span>
                    <x-admin.status :tone="$account['tone']">{{ $account['label'] }}</x-admin.status>
                    @if ($tutor->activated_at)
                        <span class="text-[13px] text-muted">Diaktifkan {{ Format::date($tutor->activated_at, short: true) }}</span>
                    @elseif ($tutor->invited_at)
                        <span class="text-[13px] text-muted">Undangan terakhir dikirim {{ Format::date($tutor->invited_at, short: true) }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col gap-3 md:flex-row md:items-center">
                @unless ($tutor->activated_at)
                    <form method="POST" action="{{ route('admin.tentor.invitation', $tutor) }}" class="contents">
                        @csrf
                        <x-admin.button type="submit" variant="primary" data-pending-label="Mengirim…" class="max-md:w-full">Kirim ulang undangan</x-admin.button>
                    </form>
                @endunless
                <div class="flex gap-3 max-md:[&>*]:flex-1">
                    @if ($isActive)
                        <x-admin.button data-dialog-open="nonaktifkan" commandfor="nonaktifkan" command="show-modal">Nonaktifkan</x-admin.button>
                    @else
                        <x-admin.button variant="primary" data-dialog-open="aktifkan" commandfor="aktifkan" command="show-modal">Aktifkan kembali</x-admin.button>
                    @endif
                    {{-- Hapus hanya bila belum punya riwayat apa pun; selain itu cukup nonaktifkan. --}}
                    @if ($canDelete)
                        <x-admin.button variant="danger" data-dialog-open="hapus-tentor" commandfor="hapus-tentor" command="show-modal">Hapus</x-admin.button>
                    @else
                        <x-admin.button disabled title="Tentor sudah memiliki riwayat; nonaktifkan saja" class="text-muted/60">Hapus</x-admin.button>
                    @endif
                </div>
            </div>
        </div>

        @if ($statusBag->any() && ! $statusBag->hasAny(['effective_from', 'reason_code', 'return_on', 'reason_note']))
            <x-admin.alert type="danger">{{ $statusBag->first() }}</x-admin.alert>
        @endif

        <x-admin.card title="Profil" id="profil">
            <form method="POST" action="{{ route('admin.tentor.update', $tutor) }}" class="flex flex-col gap-4" novalidate>
                @csrf
                @method('PATCH')
                <input type="hidden" name="_bag" value="edit">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-admin.field label="Kode tentor" :error="$err('code')">
                        <input name="code" required maxlength="30" value="{{ old('code', $tutor->code) }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <x-admin.field label="Nama lengkap" :error="$err('name')">
                        <input name="name" required maxlength="150" value="{{ old('name', $tutor->name) }}" class="admin-control">
                    </x-admin.field>
                    <x-admin.field label="Nomor telepon" :error="$err('phone')">
                        <input name="phone" maxlength="30" value="{{ old('phone', $tutor->phone) }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <x-admin.field label="Surel" :error="$err('email')">
                        <input type="email" name="email" required maxlength="150" value="{{ old('email', $tutor->email) }}" class="admin-control">
                    </x-admin.field>
                </div>
                <x-admin.field label="Alamat domisili" :error="$err('address')">
                    <input name="address" required maxlength="255" value="{{ old('address', $tutor->address) }}" class="admin-control">
                </x-admin.field>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-admin.field label="Lintang domisili" :error="$err('latitude')">
                        <input name="latitude" required inputmode="decimal" value="{{ old('latitude', $tutor->latitude) }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <x-admin.field label="Bujur domisili" :error="$err('longitude')">
                        <input name="longitude" required inputmode="decimal" value="{{ old('longitude', $tutor->longitude) }}" class="admin-control tabular-nums">
                    </x-admin.field>
                </div>
                {{-- Rekening bank tidak ada di desain, fungsinya dipertahankan (opsional, hanya Admin dan Owner). --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <x-admin.field label="Nama bank" :error="$err('bank_name')">
                        <input name="bank_name" maxlength="100" value="{{ old('bank_name', $tutor->bank_name) }}" class="admin-control">
                    </x-admin.field>
                    <x-admin.field label="Nomor rekening" :error="$err('bank_account_number')">
                        <input name="bank_account_number" maxlength="50" value="{{ old('bank_account_number', $tutor->bank_account_number) }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <x-admin.field label="Nama pemilik" :error="$err('bank_account_holder')">
                        <input name="bank_account_holder" maxlength="150" value="{{ old('bank_account_holder', $tutor->bank_account_holder) }}" class="admin-control">
                    </x-admin.field>
                </div>
                @unless ($tutor->latitude && $tutor->longitude)
                    <p class="text-[13px] text-warning">Koordinat domisili belum diisi, jadi perkiraan garis lurus tidak dapat dihitung.</p>
                @endunless
                <div class="flex justify-end">
                    <x-admin.button type="submit" variant="primary" class="max-md:w-full">Simpan profil</x-admin.button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.table title="Riwayat status" :heads="['Status', 'Berlaku sejak', 'Alasan', 'Dicatat oleh']">
            @forelse ($tutor->statusChanges->sortByDesc('effective_from') as $change)
                <tr class="align-top">
                    <x-admin.td label="Status"><x-admin.status :tone="$change->status->tone()">{{ $change->status->label() }}</x-admin.status></x-admin.td>
                    <x-admin.td label="Berlaku sejak" class="whitespace-nowrap tabular-nums">{{ Format::date($change->effective_from, short: true) }}</x-admin.td>
                    <x-admin.td label="Alasan">
                        <div class="max-md:text-right">
                            {{ $change->reason_code?->label() ?? '-' }}
                            @if ($change->return_on)<span class="text-muted"> · kembali {{ Format::date($change->return_on, short: true) }}</span>@endif
                            @if ($change->reason_note)<div class="text-[13px] text-muted">{{ $change->reason_note }}</div>@endif
                        </div>
                    </x-admin.td>
                    <x-admin.td label="Dicatat oleh">{{ $change->author?->name ?? '-' }}</x-admin.td>
                </tr>
            @empty
                <tr><x-admin.td colspan="4">Belum ada perubahan status. Tentor dianggap aktif.</x-admin.td></tr>
            @endforelse
        </x-admin.table>

        @if ($distanceBag->any())
            <x-admin.alert type="danger">{{ $distanceBag->first() }}</x-admin.alert>
        @endif

        <x-admin.table title="Jarak ke sekolah" id="jarak" :heads="['Sekolah', 'Jarak berlaku', 'Perkiraan garis lurus', 'Jarak (km)', 'Alasan', '']">
            @forelse ($distances as $row)
                @php($sid = $row['school']->id)
                <tr class="align-top">
                    <x-admin.td label="Sekolah" strong lead>{{ $row['school']->name }}</x-admin.td>
                    <x-admin.td label="Jarak berlaku" class="tabular-nums">
                        @if ($row['distance'])
                            <div class="max-md:text-right">
                                <div>{{ $row['distance']->label() }}</div>
                                <div class="text-[13px] text-muted">{{ $row['distance']->source->label() }}, {{ Format::date($row['distance']->determined_on, short: true) }}</div>
                            </div>
                        @else
                            <x-admin.status tone="warning">Jarak belum tersedia</x-admin.status>
                        @endif
                    </x-admin.td>
                    <x-admin.td label="Perkiraan garis lurus" class="tabular-nums">{{ $row['estimate_km'] !== null ? Format::km($row['estimate_km']).' km' : '—' }}</x-admin.td>
                    <x-admin.td label="Jarak (km)">
                        <input form="jarak-{{ $sid }}" name="km" inputmode="decimal" required aria-label="Jarak ke {{ $row['school']->name }} dalam km" class="admin-control w-24 tabular-nums max-md:w-32"
                               value="{{ $dist($sid, 'km') !== '' ? $dist($sid, 'km') : ($row['estimate_km'] !== null ? Format::km($row['estimate_km']) : '') }}">
                    </x-admin.td>
                    <x-admin.td label="Alasan">
                        <input form="jarak-{{ $sid }}" name="note" required maxlength="255" aria-label="Alasan jarak ke {{ $row['school']->name }}" placeholder="Isi alasan penyesuaian" class="admin-control md:min-w-[200px] max-md:w-48"
                               value="{{ $dist($sid, 'note') }}">
                    </x-admin.td>
                    <x-admin.td label="Aksi" actions>
                        <form id="jarak-{{ $sid }}" method="POST" action="{{ route('admin.tentor.distances.store', $tutor) }}">
                            @csrf
                            <input type="hidden" name="_bag" value="distance">
                            <input type="hidden" name="school_id" value="{{ $sid }}">
                            <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                        </form>
                    </x-admin.td>
                </tr>
            @empty
                <tr><x-admin.td colspan="6">Belum ada sekolah aktif.</x-admin.td></tr>
            @endforelse
        </x-admin.table>

        @include('admin.partials.history-table', ['type' => 'tutor', 'id' => $tutor->id])
    </div>

    @if ($canDelete)
        <x-admin.dialog id="hapus-tentor" :title="'Hapus '.$tutor->name.'?'" :sheet="false">
            <form method="POST" action="{{ route('admin.tentor.destroy', $tutor) }}" class="flex flex-col gap-5">
                @csrf
                @method('DELETE')
                <p class="text-[14px] leading-relaxed">Tentor ini belum memiliki riwayat apa pun.</p>
                <div class="flex items-center justify-end gap-3 max-md:grid max-md:grid-cols-2">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="danger">Hapus</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @endif

    @if ($isActive)
        <x-admin.dialog id="nonaktifkan" :title="'Nonaktifkan '.$tutor->name" :open-on-load="$openDeactivate">
            <form method="POST" action="{{ route('admin.tentor.status.store', $tutor) }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="status">
                <input type="hidden" name="status" value="inactive">
                <x-admin.field label="Tanggal berlaku" :error="$openDeactivate ? $statusBag->first('effective_from') : null">
                    <input type="date" name="effective_from" required value="{{ $openDeactivate ? old('effective_from') : today()->toDateString() }}" class="admin-control tabular-nums">
                </x-admin.field>
                <x-admin.field label="Alasan" :error="$openDeactivate ? $statusBag->first('reason_code') : null">
                    <select name="reason_code" required class="admin-control">
                        @foreach ($reasons as $case)
                            <option value="{{ $case->value }}" @selected($openDeactivate ? old('reason_code') === $case->value : $loop->first)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <x-admin.field label="Tanggal kembali (untuk cuti)" :error="$openDeactivate ? $statusBag->first('return_on') : null">
                    <input type="date" name="return_on" value="{{ $openDeactivate ? old('return_on') : '' }}" class="admin-control tabular-nums">
                </x-admin.field>
                <x-admin.field label="Keterangan (wajib bila Lainnya)" :error="$openDeactivate ? $statusBag->first('reason_note') : null">
                    <textarea name="reason_note" rows="3" maxlength="255" placeholder="Tuliskan keterangan" class="admin-control h-auto py-2.5">{{ $openDeactivate ? old('reason_note') : '' }}</textarea>
                </x-admin.field>
                <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="danger">Nonaktifkan</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @else
        <x-admin.dialog id="aktifkan" :title="'Aktifkan kembali '.$tutor->name" :open-on-load="$openActivate">
            <form method="POST" action="{{ route('admin.tentor.status.store', $tutor) }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="status">
                <input type="hidden" name="status" value="active">
                <x-admin.field label="Tanggal berlaku" :error="$openActivate ? $statusBag->first('effective_from') : null">
                    <input type="date" name="effective_from" required value="{{ $openActivate ? old('effective_from') : today()->toDateString() }}" class="admin-control tabular-nums">
                </x-admin.field>
                <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Aktifkan kembali</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @endif
</x-layouts.admin>
