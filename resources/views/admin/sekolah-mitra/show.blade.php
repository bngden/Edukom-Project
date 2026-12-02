@php
    use App\Enums\DeviceSource;
    use App\Enums\SemesterScope;

    $edit = $errors->getBag('edit');
    $coop = $errors->getBag('cooperation');
    $deactivate = $errors->getBag('deactivate');
@endphp
<x-layouts.admin :title="$school->name">
    <nav aria-label="Jejak halaman" class="flex items-center gap-1.5 text-caption text-muted">
        <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a>
        <x-icon name="chevron_right" class="size-4" />
        <span class="truncate text-ink">{{ $school->name }}</span>
    </nav>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-[18px] leading-[26px] font-semibold">{{ $school->name }}</h2>
                <x-chip :tone="$school->is_active ? 'success' : 'neutral'">{{ $school->is_active ? 'Aktif' : 'Nonaktif' }}</x-chip>
            </div>
            <p class="mt-1 text-caption text-muted">
                {{ $school->regency }}@if ($school->npsn) · NPSN {{ $school->npsn }}@endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($school->is_active)
                <button type="button" data-dialog-open="nonaktifkan" class="btn btn-secondary">Nonaktifkan</button>
            @else
                <form method="POST" action="{{ route('admin.sekolah-mitra.activate', $school) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Aktifkan kembali</button>
                </form>
            @endif

            {{-- Hapus hanya bila belum punya kerja sama atau data terkait (AC-AD-01.9). --}}
            @if ($canDelete)
                <button type="button" data-dialog-open="hapus-sekolah" class="btn btn-secondary text-danger">Hapus</button>
            @else
                <button type="button" disabled title="Sekolah sudah memiliki data terkait, hanya dapat dinonaktifkan"
                        class="btn btn-secondary text-muted/50">Hapus</button>
            @endif
        </div>
    </div>

    @if ($deactivate->any())
        <x-alert type="danger" class="mt-4">{{ $deactivate->first() }}</x-alert>
    @endif

    {{-- Profil sekolah: form ubah langsung, agar perubahan lokasi tidak perlu halaman terpisah. --}}
    <section aria-labelledby="profil" class="mt-8">
        <h3 id="profil" class="text-[16px] leading-6 font-semibold">Informasi sekolah</h3>

        <form method="POST" action="{{ route('admin.sekolah-mitra.update', $school) }}" class="mt-3 flex flex-col gap-4" novalidate>
            @csrf
            @method('PATCH')
            <input type="hidden" name="_bag" value="edit">

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Nama sekolah</span>
                        <input name="name" required maxlength="150" value="{{ old('name', $school->name) }}" class="field">
                        @if ($edit->has('name'))<span class="text-caption text-danger">{{ $edit->first('name') }}</span>@endif
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">NPSN</span>
                    <input name="npsn" maxlength="8" inputmode="numeric" value="{{ old('npsn', $school->npsn) }}" class="field">
                    @if ($edit->has('npsn'))<span class="text-caption text-danger">{{ $edit->first('npsn') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Kabupaten/kota</span>
                    <input name="regency" required maxlength="100" value="{{ old('regency', $school->regency) }}" class="field">
                    @if ($edit->has('regency'))<span class="text-caption text-danger">{{ $edit->first('regency') }}</span>@endif
                </label>

                <div class="sm:col-span-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Alamat</span>
                        <input name="address" required maxlength="255" value="{{ old('address', $school->address) }}" class="field">
                        @if ($edit->has('address'))<span class="text-caption text-danger">{{ $edit->first('address') }}</span>@endif
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nama kontak sekolah</span>
                    <input name="contact_name" maxlength="150" value="{{ old('contact_name', $school->contact_name) }}" class="field">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nomor kontak</span>
                    <input name="contact_phone" maxlength="30" value="{{ old('contact_phone', $school->contact_phone) }}" class="field">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Sumber perangkat</span>
                    <select name="device_source" class="field" required>
                        @foreach (DeviceSource::cases() as $case)
                            <option value="{{ $case->value }}" @selected(old('device_source', $school->device_source->value) === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                    <span class="text-caption text-muted">
                        {{ $school->device_source->needsDeviceDelivery()
                            ? 'Sekolah ini dihitung dalam kebutuhan laptop dan menghasilkan permintaan pengantaran.'
                            : 'Memakai komputer sekolah: tidak dihitung kebutuhan laptop, tanpa permintaan pengantaran.' }}
                    </span>
                </label>

                <label class="flex items-start gap-2.5 sm:col-span-2">
                    <input type="checkbox" name="requires_physical_sheet" value="1"
                           @checked(old('requires_physical_sheet', $school->requires_physical_sheet))
                           class="mt-0.5 size-4 rounded border-line text-royal focus:ring-royal">
                    <span>
                        <span class="block font-medium">Masih mewajibkan lembar presensi fisik</span>
                        <span class="block text-caption text-muted">Tentor wajib menandatangani lembar presensi manual di sekolah.</span>
                    </span>
                </label>
            </div>

            <div class="rounded-card border border-line p-5">
                <h4 class="font-semibold">Lokasi dan batas area presensi</h4>
                <p class="mt-1 text-caption text-muted">
                    Presensi tentor hanya sah bila berada dalam batas area sekolah. Perubahan di sini langsung
                    menjadi acuan presensi dan serah terima perangkat, dan tercatat di riwayat perubahan.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Lintang</span>
                        <input name="latitude" inputmode="decimal" value="{{ old('latitude', $school->latitude) }}" class="field">
                        @if ($edit->has('latitude'))<span class="text-caption text-danger">{{ $edit->first('latitude') }}</span>@endif
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Bujur</span>
                        <input name="longitude" inputmode="decimal" value="{{ old('longitude', $school->longitude) }}" class="field">
                        @if ($edit->has('longitude'))<span class="text-caption text-danger">{{ $edit->first('longitude') }}</span>@endif
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Batas area (meter)</span>
                        <input name="geofence_radius_m" inputmode="numeric" value="{{ old('geofence_radius_m', $school->geofence_radius_m) }}" class="field">
                        @if ($edit->has('geofence_radius_m'))<span class="text-caption text-danger">{{ $edit->first('geofence_radius_m') }}</span>@endif
                    </label>
                </div>

                @unless ($school->latitude && $school->longitude)
                    <p class="mt-3 text-caption text-warning">Titik lokasi belum diisi. Presensi berbasis lokasi belum dapat diperiksa.</p>
                @endunless
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary">Simpan profil</button>
            </div>
        </form>
    </section>

    {{-- Catatan kerja sama per periode. Catatan lama tidak pernah ditimpa. --}}
    <section aria-labelledby="kerja-sama" class="mt-10 border-t border-line pt-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h3 id="kerja-sama" class="text-[16px] leading-6 font-semibold">Kerja sama</h3>
                <p class="mt-1 text-caption text-muted">Satu catatan per periode. Tanggal antar periode tidak boleh beririsan.</p>
            </div>
            <button type="button" data-dialog-open="tambah-kerja-sama" class="btn btn-secondary">Tambah periode</button>
        </div>

        @if ($coop->any())
            <x-alert type="danger" class="mt-4">{{ $coop->first() }}</x-alert>
        @endif

        <div class="mt-4 flex flex-col gap-3">
            @forelse ($school->cooperations as $cooperation)
                @php($status = $cooperation->status())
                <article class="rounded-card border border-line p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h4 class="font-semibold">{{ $cooperation->periodLabel() }}</h4>
                                <x-chip :tone="$status->tone()">{{ $status->label() }}</x-chip>
                            </div>
                            <p class="mt-1 text-caption text-muted">
                                {{ \App\Support\Format::date($cooperation->start_date, short: true) }} – {{ \App\Support\Format::date($cooperation->end_date, short: true) }}
                                @if ($cooperation->pic_name) · PIC {{ $cooperation->pic_name }}@endif
                                @if ($cooperation->pic_phone) ({{ $cooperation->pic_phone }})@endif
                            </p>
                            @if ($cooperation->cancel_reason)
                                <p class="mt-2 text-caption text-danger">Alasan pembatalan: {{ $cooperation->cancel_reason }}</p>
                            @endif
                        </div>

                        @unless ($cooperation->cancelled_at)
                            <div class="flex flex-wrap gap-2">
                                <button type="button" data-dialog-open="ubah-ks-{{ $cooperation->id }}" class="btn btn-secondary h-9 px-3 text-caption">Ubah</button>
                                <button type="button" data-dialog-open="batal-{{ $cooperation->id }}" class="btn btn-secondary h-9 px-3 text-caption">Batalkan</button>
                            </div>
                        @endunless
                    </div>

                    <div class="mt-4 border-t border-line pt-4">
                        <p class="text-caption font-medium">Berkas MoU</p>

                        @if ($cooperation->mous->isNotEmpty())
                            <ul class="mt-2 flex flex-col gap-1.5">
                                @foreach ($cooperation->mous as $mou)
                                    <li class="flex flex-wrap items-center gap-2 text-caption">
                                        <x-chip tone="{{ $loop->first ? 'info' : 'neutral' }}">Versi {{ $mou->version }}</x-chip>
                                        <a href="{{ route('admin.sekolah-mitra.mous.download', [$school, $cooperation, $mou]) }}" class="link">{{ $mou->original_name }}</a>
                                        <span class="text-muted">
                                            {{ $mou->created_at ? \App\Support\Format::date($mou->created_at, short: true) : '' }}
                                            @if ($mou->uploader) · {{ $mou->uploader->name }}@endif
                                            @if ($mou->note) · {{ $mou->note }}@endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-caption text-muted">Belum ada berkas MoU.</p>
                        @endif

                        <form method="POST" action="{{ route('admin.sekolah-mitra.mous.store', [$school, $cooperation]) }}"
                              enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="hidden" name="_bag" value="mou">
                            <label class="flex flex-col gap-1.5">
                                <span class="text-caption font-medium">Unggah pembaruan MoU</span>
                                <input type="file" name="mou" accept=".pdf,.jpg,.jpeg,.png" required
                                       class="text-caption file:mr-3 file:rounded-control file:border-0 file:bg-quiet file:px-3 file:py-2 file:text-caption file:font-medium">
                            </label>
                            <label class="flex min-w-[180px] flex-1 flex-col gap-1.5">
                                <span class="text-caption font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
                                <input name="note" maxlength="255" class="field h-10">
                            </label>
                            <button type="submit" class="btn btn-secondary h-10">Unggah versi baru</button>
                        </form>
                        @if ($errors->getBag('mou')->any())
                            <p class="mt-2 text-caption text-danger">{{ $errors->getBag('mou')->first() }}</p>
                        @endif
                    </div>
                </article>

                @unless ($cooperation->cancelled_at)
                    <dialog id="ubah-ks-{{ $cooperation->id }}" aria-labelledby="judul-ubah-ks-{{ $cooperation->id }}"
                            class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                        <form method="POST" action="{{ route('admin.sekolah-mitra.cooperations.update', [$school, $cooperation]) }}" class="flex flex-col gap-4 p-6" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_bag" value="editCooperation">
                            <h2 id="judul-ubah-ks-{{ $cooperation->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah kerja sama {{ $cooperation->periodLabel() }}</h2>
                            <p class="text-caption text-muted">Tanggal wajib berada dalam tahun ajarannya dan tidak beririsan dengan periode lain.</p>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">Tahun ajaran</span>
                                    <input name="academic_year" required value="{{ $cooperation->academic_year }}" class="field">
                                </label>

                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">Cakupan semester</span>
                                    <select name="semester_scope" class="field" required>
                                        @foreach (SemesterScope::cases() as $case)
                                            <option value="{{ $case->value }}" @selected($cooperation->semester_scope === $case)>{{ $case->label() }}</option>
                                        @endforeach
                                    </select>
                                </label>

                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">Tanggal mulai</span>
                                    <input type="date" name="start_date" required value="{{ $cooperation->start_date->toDateString() }}" class="field">
                                </label>

                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">Tanggal akhir</span>
                                    <input type="date" name="end_date" required value="{{ $cooperation->end_date->toDateString() }}" class="field">
                                </label>

                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">Penanggung jawab sekolah</span>
                                    <input name="pic_name" maxlength="150" value="{{ $cooperation->pic_name }}" class="field">
                                </label>

                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">Nomor penanggung jawab</span>
                                    <input name="pic_phone" maxlength="30" value="{{ $cooperation->pic_phone }}" class="field">
                                </label>
                            </div>

                            <div class="flex justify-end gap-2">
                                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </div>
                        </form>
                    </dialog>

                    <dialog id="batal-{{ $cooperation->id }}" aria-labelledby="judul-batal-{{ $cooperation->id }}"
                            class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                        <form method="POST" action="{{ route('admin.sekolah-mitra.cooperations.cancel', [$school, $cooperation]) }}" class="flex flex-col gap-5 p-6" novalidate>
                            @csrf
                            <input type="hidden" name="_bag" value="cancel">
                            <h2 id="judul-batal-{{ $cooperation->id }}" class="text-[18px] leading-[26px] font-semibold">Batalkan kerja sama {{ $cooperation->periodLabel() }}</h2>
                            <p class="text-muted">Catatan kerja sama tetap tersimpan. Pertemuan yang sudah terbit di luar masa kerja sama perlu Anda tinjau sendiri.</p>
                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Alasan</span>
                                <input name="reason" required minlength="5" maxlength="255" class="field">
                            </label>
                            <div class="flex justify-end gap-2">
                                <button type="button" data-dialog-close class="btn btn-secondary">Tutup</button>
                                <button type="submit" class="btn btn-danger">Batalkan kerja sama</button>
                            </div>
                        </form>
                    </dialog>
                @endunless
            @empty
                <p class="rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada catatan kerja sama.</p>
            @endforelse
        </div>
    </section>

    <dialog id="tambah-kerja-sama" aria-labelledby="judul-kerja-sama" @if ($coop->any()) data-open-on-load @endif
            class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.sekolah-mitra.cooperations.store', $school) }}"
              enctype="multipart/form-data" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="cooperation">
            <h2 id="judul-kerja-sama" class="text-[18px] leading-[26px] font-semibold">Tambah periode kerja sama</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tahun ajaran</span>
                    <input name="academic_year" required placeholder="2026/2027" value="{{ $coop->any() ? old('academic_year') : '' }}" class="field">
                    @if ($coop->has('academic_year'))<span class="text-caption text-danger">{{ $coop->first('academic_year') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Cakupan semester</span>
                    <select name="semester_scope" class="field" required>
                        @foreach (SemesterScope::cases() as $case)
                            <option value="{{ $case->value }}" @selected($coop->any() && old('semester_scope') === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tanggal mulai</span>
                    <input type="date" name="start_date" required value="{{ $coop->any() ? old('start_date') : '' }}" class="field">
                    @if ($coop->has('start_date'))<span class="text-caption text-danger">{{ $coop->first('start_date') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tanggal akhir</span>
                    <input type="date" name="end_date" required value="{{ $coop->any() ? old('end_date') : '' }}" class="field">
                    @if ($coop->has('end_date'))<span class="text-caption text-danger">{{ $coop->first('end_date') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Penanggung jawab sekolah</span>
                    <input name="pic_name" maxlength="150" value="{{ $coop->any() ? old('pic_name') : '' }}" class="field">
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nomor penanggung jawab</span>
                    <input name="pic_phone" maxlength="30" value="{{ $coop->any() ? old('pic_phone') : '' }}" class="field">
                </label>

                <label class="flex flex-col gap-1.5 sm:col-span-2">
                    <span class="font-medium">Berkas MoU <span class="font-normal text-muted">(opsional, PDF atau gambar, maks. 10 MB)</span></span>
                    <input type="file" name="mou" accept=".pdf,.jpg,.jpeg,.png"
                           class="text-caption file:mr-3 file:rounded-control file:border-0 file:bg-quiet file:px-3 file:py-2 file:text-caption file:font-medium">
                    @if ($coop->has('mou'))<span class="text-caption text-danger">{{ $coop->first('mou') }}</span>@endif
                </label>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>

    @if ($canDelete)
        <dialog id="hapus-sekolah" aria-labelledby="judul-hapus-sekolah"
                class="m-auto w-[min(440px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.sekolah-mitra.destroy', $school) }}" class="flex flex-col gap-5 p-6">
                @csrf
                @method('DELETE')
                <h2 id="judul-hapus-sekolah" class="text-[18px] leading-[26px] font-semibold">Hapus {{ $school->name }}?</h2>
                <p class="text-muted">Sekolah ini belum memiliki kerja sama atau data terkait, jadi dapat dihapus permanen.</p>
                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </dialog>
    @endif

    <dialog id="nonaktifkan" aria-labelledby="judul-nonaktif" @if ($deactivate->any()) data-open-on-load @endif
            class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.sekolah-mitra.deactivate', $school) }}" class="flex flex-col gap-5 p-6" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="deactivate">
            <h2 id="judul-nonaktif" class="text-[18px] leading-[26px] font-semibold">Nonaktifkan {{ $school->name }}</h2>
            <p class="text-muted">Data sekolah tidak dihapus agar riwayat pembelajaran tetap utuh. Periksa dahulu Pertemuan sekolah ini yang belum berlangsung.</p>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Alasan</span>
                <input name="reason" required minlength="5" maxlength="255" value="{{ $deactivate->any() ? old('reason') : '' }}" class="field">
                @if ($deactivate->has('reason'))<span class="text-caption text-danger">{{ $deactivate->first('reason') }}</span>@endif
            </label>
            <div class="flex justify-end gap-2">
                <button type="button" data-dialog-close class="btn btn-secondary">Tutup</button>
                <button type="submit" class="btn btn-danger">Nonaktifkan</button>
            </div>
        </form>
    </dialog>
</x-layouts.admin>
