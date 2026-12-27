@php
    use App\Support\Format;

    $edit = $errors->getBag('edit');
    $coop = $errors->getBag('cooperation');
    $editCoop = $errors->getBag('editCooperation');
    $deactivate = $errors->getBag('deactivate');
    $field = fn (string $name) => $edit->has($name) ? $edit->first($name) : null;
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
            <p class="mt-1 text-caption text-muted">{{ $school->regency }} · NPSN {{ $school->npsn }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($school->is_active)
                <button type="button" data-dialog-open="nonaktifkan" commandfor="nonaktifkan" command="show-modal" class="btn btn-secondary">Nonaktifkan</button>
            @else
                <form method="POST" action="{{ route('admin.sekolah-mitra.activate', $school) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Aktifkan kembali</button>
                </form>
            @endif

            {{-- Hapus hanya bila belum punya siswa, Pertemuan, kerja sama, atau data terkait (AC-AD-01.12). --}}
            @if ($canDelete)
                <button type="button" data-dialog-open="hapus-sekolah" commandfor="hapus-sekolah" command="show-modal" class="btn btn-secondary text-danger">Hapus</button>
            @else
                <button type="button" disabled title="Sekolah sudah memiliki data terkait, hanya dapat dinonaktifkan"
                        class="btn btn-secondary text-muted/50">Hapus</button>
            @endif
        </div>
    </div>

    @if ($deactivate->any())
        <x-admin.alert type="danger" class="mt-4">{{ $deactivate->first() }}</x-admin.alert>
    @endif

    <section aria-labelledby="profil" class="mt-8">
        <h3 id="profil" class="text-[16px] leading-6 font-semibold">Profil sekolah</h3>

        <form method="POST" action="{{ route('admin.sekolah-mitra.update', $school) }}" class="mt-3 flex flex-col gap-4" novalidate>
            @csrf
            @method('PATCH')
            <input type="hidden" name="_bag" value="edit">

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Nama sekolah</span>
                        <input name="name" required maxlength="150" value="{{ old('name', $school->name) }}" class="field">
                        @if ($field('name'))<span class="text-caption text-danger">{{ $field('name') }}</span>@endif
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">NPSN</span>
                    <input name="npsn" required maxlength="8" inputmode="numeric" value="{{ old('npsn', $school->npsn) }}" class="field">
                    @if ($field('npsn'))<span class="text-caption text-danger">{{ $field('npsn') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Kabupaten/kota</span>
                    <input name="regency" required maxlength="100" value="{{ old('regency', $school->regency) }}" class="field">
                    @if ($field('regency'))<span class="text-caption text-danger">{{ $field('regency') }}</span>@endif
                </label>

                <div class="sm:col-span-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Alamat</span>
                        <input name="address" required maxlength="255" value="{{ old('address', $school->address) }}" class="field">
                        @if ($field('address'))<span class="text-caption text-danger">{{ $field('address') }}</span>@endif
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nama penanggung jawab</span>
                    <input name="pic_name" required maxlength="150" value="{{ old('pic_name', $school->pic_name) }}" class="field">
                    @if ($field('pic_name'))<span class="text-caption text-danger">{{ $field('pic_name') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nomor kontak sekolah</span>
                    <input name="contact_phone" required maxlength="30" value="{{ old('contact_phone', $school->contact_phone) }}" class="field">
                    @if ($field('contact_phone'))<span class="text-caption text-danger">{{ $field('contact_phone') }}</span>@endif
                </label>

                <label class="flex items-start gap-2.5 sm:col-span-2">
                    <input type="checkbox" name="requires_physical_sheet" value="1"
                           @checked(old('requires_physical_sheet', $school->requires_physical_sheet))
                           class="mt-0.5 size-4 rounded border-line text-royal focus:ring-royal">
                    <span>
                        <span class="block font-medium">Masih mewajibkan lembar presensi fisik</span>
                        <span class="block text-caption text-muted">Tentor wajib menyerahkan bukti lembar presensi manual yang ditandatangani di sekolah.</span>
                    </span>
                </label>

                <div class="rounded-card border border-line p-5 sm:col-span-2">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @include('admin.sekolah-mitra._location', [
                            'bag' => $edit,
                            'values' => ['latitude' => $school->latitude, 'longitude' => $school->longitude, 'geofence_radius_m' => $school->geofence_radius_m],
                            'defaultRadius' => $defaultRadius,
                        ])
                    </div>
                    <p class="mt-3 text-caption text-muted">Perubahan titik dan radius langsung menjadi acuan presensi tentor dan serah terima perangkat, dan tercatat di riwayat perubahan.</p>
                    @unless ($school->latitude && $school->longitude)
                        <p class="mt-1 text-caption text-warning">Titik lokasi belum diisi. Presensi berbasis lokasi belum dapat diperiksa.</p>
                    @endunless
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary">Simpan profil</button>
            </div>
        </form>
    </section>

    {{-- Catatan kerja sama per tahun ajaran. Catatan lama tidak pernah ditimpa (AC-AD-01.6). --}}
    <section aria-labelledby="kerja-sama" class="mt-10 border-t border-line pt-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h3 id="kerja-sama" class="text-[16px] leading-6 font-semibold">Kerja sama</h3>
                <p class="mt-1 text-caption text-muted">Satu catatan per tahun ajaran. Tanggal antarcatatan tidak boleh beririsan.</p>
            </div>
            <button type="button" data-dialog-open="tambah-kerja-sama" commandfor="tambah-kerja-sama" command="show-modal" class="btn btn-secondary">Tambah kerja sama</button>
        </div>

        @if ($coop->any() || $editCoop->any())
            <x-admin.alert type="danger" class="mt-4">{{ $coop->any() ? $coop->first() : $editCoop->first() }}</x-admin.alert>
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
                                @if ($cooperation->mouMissing())
                                    <x-chip tone="warning">MoU Belum Diunggah</x-chip>
                                @endif
                            </div>
                            <p class="mt-1 text-caption text-muted">
                                {{ Format::date($cooperation->start_date, short: true) }} – {{ Format::date($cooperation->end_date, short: true) }}
                            </p>
                            <p class="mt-2 inline-flex items-center gap-2">
                                <x-icon :name="$cooperation->device_source->icon()" class="size-[18px] text-muted" />
                                {{ $cooperation->device_source->label() }}
                            </p>
                            @if ($cooperation->document_number || $cooperation->note)
                                <p class="mt-1 text-caption text-muted">
                                    @if ($cooperation->document_number)No. dokumen {{ $cooperation->document_number }}@endif
                                    @if ($cooperation->document_number && $cooperation->note) · @endif
                                    {{ $cooperation->note }}
                                </p>
                            @endif
                        </div>

                        <button type="button" data-dialog-open="ubah-ks-{{ $cooperation->id }}" commandfor="ubah-ks-{{ $cooperation->id }}" command="show-modal" class="btn btn-secondary h-9 px-3 text-caption">Ubah</button>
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
                                            {{ $mou->created_at ? Format::date($mou->created_at, short: true) : '' }}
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
                                <span class="text-caption font-medium">{{ $cooperation->mous->isEmpty() ? 'Unggah MoU' : 'Unggah ulang MoU' }}</span>
                                <input type="file" name="mou" accept=".pdf,.jpg,.jpeg,.png" required
                                       class="text-caption file:mr-3 file:rounded-control file:border-0 file:bg-quiet file:px-3 file:py-2 file:text-caption file:font-medium">
                            </label>
                            <label class="flex min-w-[180px] flex-1 flex-col gap-1.5">
                                <span class="text-caption font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
                                <input name="note" maxlength="255" class="field h-10">
                            </label>
                            <button type="submit" class="btn btn-secondary h-10">{{ $cooperation->mous->isEmpty() ? 'Unggah' : 'Unggah versi baru' }}</button>
                        </form>
                        @if ($errors->getBag('mou')->any())
                            <p class="mt-2 text-caption text-danger">{{ $errors->getBag('mou')->first() }}</p>
                        @endif
                    </div>
                </article>

                <dialog id="ubah-ks-{{ $cooperation->id }}" aria-labelledby="judul-ubah-ks-{{ $cooperation->id }}"
                        class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                    <form method="POST" action="{{ route('admin.sekolah-mitra.cooperations.update', [$school, $cooperation]) }}"
                          data-academic-year-dates class="flex flex-col gap-4 p-6" novalidate>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_bag" value="editCooperation">
                        <h2 id="judul-ubah-ks-{{ $cooperation->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah kerja sama {{ $cooperation->periodLabel() }}</h2>

                        <div class="grid gap-4 sm:grid-cols-2">
                            @include('admin.sekolah-mitra._cooperation-fields', ['bag' => null, 'cooperation' => $cooperation])
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </dialog>
            @empty
                <p class="rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada catatan kerja sama.</p>
            @endforelse
        </div>
    </section>

    <dialog id="tambah-kerja-sama" aria-labelledby="judul-kerja-sama" @if ($coop->any()) data-open-on-load @endif
            class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.sekolah-mitra.cooperations.store', $school) }}"
              enctype="multipart/form-data" data-academic-year-dates class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="cooperation">
            <h2 id="judul-kerja-sama" class="text-[18px] leading-[26px] font-semibold">Tambah kerja sama</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                @include('admin.sekolah-mitra._cooperation-fields', ['bag' => $coop, 'cooperation' => null])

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

    {{-- AC-AD-01.12: Admin melihat Pertemuan yang belum lewat sebelum menonaktifkan; Pertemuan tidak diubah. --}}
    <dialog id="nonaktifkan" aria-labelledby="judul-nonaktif" @if ($deactivate->any()) data-open-on-load @endif
            class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.sekolah-mitra.deactivate', $school) }}" class="flex flex-col gap-5 p-6" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="deactivate">
            <h2 id="judul-nonaktif" class="text-[18px] leading-[26px] font-semibold">Nonaktifkan {{ $school->name }}</h2>
            <p class="text-muted">Data sekolah tidak dihapus agar riwayat pembelajaran tetap utuh.</p>

            <div>
                <p class="font-medium">Pertemuan yang belum berlangsung ({{ $upcomingMeetings->count() }})</p>
                @if ($upcomingMeetings->isEmpty())
                    <p class="mt-1 text-caption text-muted">Tidak ada Pertemuan mendatang.</p>
                @else
                    <p class="mt-1 text-caption text-muted">Pertemuan ini tidak diubah otomatis. Tinjau dan jadwalkan ulang atau batalkan sendiri bila perlu.</p>
                    <ul class="mt-2 max-h-[200px] overflow-y-auto rounded-[12px] border border-line divide-y divide-line">
                        @foreach ($upcomingMeetings as $meeting)
                            <li class="flex items-center justify-between gap-3 px-3 py-2 text-caption">
                                <span>{{ Format::date($meeting->date, short: true) }} · {{ $meeting->timeLabel() }}@if ($meeting->group) · {{ $meeting->group->name }}@endif</span>
                                <x-chip :tone="$meeting->status->tone()">{{ $meeting->status->label() }}</x-chip>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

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
    @include('admin.partials.history', ['type' => 'school', 'id' => $school->id])
</x-layouts.admin>
