@php
    use App\Support\Format;

    $edit = $errors->getBag('edit');
    $coop = $errors->getBag('cooperation');
    $editCoop = $errors->getBag('editCooperation');
    $deactivate = $errors->getBag('deactivate');
    $mouBag = $errors->getBag('mou');
    $val = fn (string $f) => old($f, $school->{$f});
    $fileClass = 'min-h-[44px] w-full rounded-[8px] border border-line bg-white px-3 py-1.5 text-[13px] file:mr-3 file:min-h-[32px] file:rounded-[8px] file:border-0 file:bg-canvas file:px-3 file:text-[13px] file:font-medium';
@endphp
<x-layouts.admin :title="$school->name">
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div class="flex flex-col gap-1">
                <a href="{{ route('admin.sekolah-mitra') }}" class="inline-flex min-h-[44px] items-center gap-1 text-[13px] font-medium text-royal hover:underline md:min-h-0"><x-icon name="chevron_left" class="size-4" />Kembali ke Sekolah Mitra</a>
                @unless ($school->is_active)<x-admin.status tone="neutral" class="text-[14px] font-medium">Nonaktif</x-admin.status>@endunless
            </div>
            <div class="flex flex-col gap-3 md:flex-row md:items-center">
                @if ($school->is_active)
                    <x-admin.button data-dialog-open="nonaktifkan" commandfor="nonaktifkan" command="show-modal">Nonaktifkan</x-admin.button>
                @else
                    <form method="POST" action="{{ route('admin.sekolah-mitra.activate', $school) }}" class="contents">
                        @csrf
                        <x-admin.button type="submit" variant="primary" class="max-md:w-full">Aktifkan kembali</x-admin.button>
                    </form>
                @endif
                {{-- Hapus hanya bila belum punya siswa, Pertemuan, kerja sama, atau data terkait (AC-AD-01.12). --}}
                @if ($canDelete)
                    <x-admin.button variant="danger" data-dialog-open="hapus-sekolah" commandfor="hapus-sekolah" command="show-modal">Hapus</x-admin.button>
                @else
                    <x-admin.button disabled title="Sekolah sudah memiliki data terkait, hanya dapat dinonaktifkan" class="text-muted/60">Hapus</x-admin.button>
                @endif
            </div>
        </div>

        @if ($deactivate->any())
            <x-admin.alert type="danger">{{ $deactivate->first() }}</x-admin.alert>
        @endif

        <x-admin.card title="Profil sekolah" id="profil">
            <form method="POST" action="{{ route('admin.sekolah-mitra.update', $school) }}" class="flex flex-col gap-4" novalidate>
                @csrf
                @method('PATCH')
                <input type="hidden" name="_bag" value="edit">
                @include('admin.sekolah-mitra._school-fields', [
                    'bag' => $edit, 'val' => $val, 'defaultRadius' => $defaultRadius, 'regencies' => $regencies ?? [], 'listId' => 'ubah',
                    'values' => ['latitude' => $school->latitude, 'longitude' => $school->longitude, 'geofence_radius_m' => $school->geofence_radius_m],
                    'physical' => old('requires_physical_sheet', $school->requires_physical_sheet),
                ])
                @unless ($school->latitude && $school->longitude)
                    <p class="text-[13px] text-warning">Titik lokasi belum diisi. Presensi berbasis lokasi belum dapat diperiksa.</p>
                @endunless
                <div class="flex justify-end">
                    <x-admin.button type="submit" variant="primary" class="max-md:w-full">Simpan profil</x-admin.button>
                </div>
            </form>
        </x-admin.card>

        {{-- Catatan kerja sama per tahun ajaran. Catatan lama tidak pernah ditimpa (AC-AD-01.6). --}}
        <x-admin.card title="Kerja sama" id="kerja-sama">
            <x-slot:actions>
                <x-admin.button data-dialog-open="tambah-kerja-sama" commandfor="tambah-kerja-sama" command="show-modal">Tambah kerja sama</x-admin.button>
            </x-slot:actions>

            @if ($coop->any() || $editCoop->any() || $mouBag->any())
                <x-admin.alert type="danger" class="mb-4">{{ $coop->any() ? $coop->first() : ($editCoop->any() ? $editCoop->first() : $mouBag->first()) }}</x-admin.alert>
            @endif

            <div class="flex flex-col gap-4">
                @forelse ($school->cooperations as $cooperation)
                    @php($coStatus = $cooperation->status())
                    <article class="flex flex-col gap-4 rounded-[8px] border border-line p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span class="text-[15px] font-semibold tabular-nums">{{ $cooperation->periodLabel() }}</span>
                                <x-admin.status :tone="$coStatus->tone()" class="text-[14px]">{{ $coStatus->label() }}</x-admin.status>
                                @if ($cooperation->mouMissing())<x-admin.status tone="warning" class="text-[14px]">MoU belum diunggah</x-admin.status>@endif
                            </div>
                            <x-admin.button variant="link" data-dialog-open="ubah-ks-{{ $cooperation->id }}" commandfor="ubah-ks-{{ $cooperation->id }}" command="show-modal">Ubah</x-admin.button>
                        </div>

                        <dl class="grid grid-cols-1 gap-x-8 gap-y-2 text-[14px] sm:grid-cols-2">
                            <div class="flex justify-between gap-3 sm:block"><dt class="text-[13px] text-muted">Periode</dt><dd class="tabular-nums">{{ Format::date($cooperation->start_date, short: true) }} - {{ Format::date($cooperation->end_date, short: true) }}</dd></div>
                            <div class="flex justify-between gap-3 sm:block"><dt class="text-[13px] text-muted">Perangkat</dt><dd>{{ $cooperation->device_source->label() }}</dd></div>
                            @if ($cooperation->document_number)
                                <div class="flex justify-between gap-3 sm:block"><dt class="text-[13px] text-muted">Nomor dokumen</dt><dd>{{ $cooperation->document_number }}</dd></div>
                            @endif
                            @if ($cooperation->note)
                                <div class="flex justify-between gap-3 sm:block"><dt class="text-[13px] text-muted">Catatan</dt><dd>{{ $cooperation->note }}</dd></div>
                            @endif
                        </dl>

                        <div class="flex flex-col gap-3 border-t border-line pt-3">
                            <span class="text-[13px] text-muted">Berkas MoU</span>
                            @foreach ($cooperation->mous as $mou)
                                <div class="flex flex-wrap items-baseline gap-x-3 gap-y-0.5 text-[14px]">
                                    <a href="{{ route('admin.sekolah-mitra.mous.download', [$school, $cooperation, $mou]) }}" class="font-medium text-royal hover:underline">{{ $mou->original_name }}</a>
                                    <span class="text-muted">versi {{ $mou->version }}</span>
                                    <span class="text-[13px] text-muted">
                                        {{ $mou->created_at ? Format::date($mou->created_at, short: true) : '' }}@if ($mou->uploader), {{ $mou->uploader->name }}@endif @if ($mou->note) · {{ $mou->note }}@endif
                                    </span>
                                </div>
                            @endforeach
                            <form method="POST" action="{{ route('admin.sekolah-mitra.mous.store', [$school, $cooperation]) }}" enctype="multipart/form-data" class="flex flex-col gap-3 md:flex-row md:items-end">
                                @csrf
                                <input type="hidden" name="_bag" value="mou">
                                <x-admin.field label="{{ $cooperation->mous->isEmpty() ? 'Unggah MoU' : 'Unggah ulang MoU' }}" class="md:w-[280px]">
                                    <input type="file" name="mou" accept=".pdf,.jpg,.jpeg,.png" required class="{{ $fileClass }}">
                                </x-admin.field>
                                <x-admin.field label="Catatan (opsional)" class="md:min-w-0 md:flex-1">
                                    <input name="note" maxlength="255" class="admin-control">
                                </x-admin.field>
                                <x-admin.button type="submit" class="max-md:w-full">{{ $cooperation->mous->isEmpty() ? 'Unggah' : 'Unggah versi baru' }}</x-admin.button>
                            </form>
                        </div>
                    </article>

                    <x-admin.dialog :id="'ubah-ks-'.$cooperation->id" :title="'Ubah kerja sama '.$cooperation->periodLabel()">
                        <form method="POST" action="{{ route('admin.sekolah-mitra.cooperations.update', [$school, $cooperation]) }}" data-academic-year-dates class="flex flex-col gap-4" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_bag" value="editCooperation">
                            @include('admin.sekolah-mitra._cooperation-fields', ['bag' => null, 'cooperation' => $cooperation])
                            <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                                <x-admin.button data-dialog-close>Batal</x-admin.button>
                                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                            </div>
                        </form>
                    </x-admin.dialog>
                @empty
                    <p class="py-4 text-center text-[14px] text-muted">Belum ada catatan kerja sama.</p>
                @endforelse
            </div>
        </x-admin.card>

        @include('admin.partials.history-table', ['type' => 'school', 'id' => $school->id])
    </div>

    <x-admin.dialog id="tambah-kerja-sama" title="Tambah kerja sama" :open-on-load="$coop->any()">
        <form method="POST" action="{{ route('admin.sekolah-mitra.cooperations.store', $school) }}" enctype="multipart/form-data" data-academic-year-dates class="flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="cooperation">
            @include('admin.sekolah-mitra._cooperation-fields', ['bag' => $coop, 'cooperation' => null])
            <x-admin.field label="Berkas MoU (opsional)" :error="$coop->first('mou')">
                <input type="file" name="mou" accept=".pdf,.jpg,.jpeg,.png" class="{{ $fileClass }}">
            </x-admin.field>
            <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>

    @if ($canDelete)
        <x-admin.dialog id="hapus-sekolah" :title="'Hapus '.$school->name.'?'" :sheet="false">
            <form method="POST" action="{{ route('admin.sekolah-mitra.destroy', $school) }}" class="flex flex-col gap-5">
                @csrf
                @method('DELETE')
                <p class="text-[14px] leading-relaxed">Data sekolah dihapus permanen.</p>
                <div class="flex items-center justify-end gap-3 max-md:grid max-md:grid-cols-2">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="danger">Hapus</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @endif

    {{-- AC-AD-01.12: Admin melihat Pertemuan yang belum lewat sebelum menonaktifkan; Pertemuan tidak diubah. --}}
    <x-admin.dialog id="nonaktifkan" :title="'Nonaktifkan '.$school->name" :open-on-load="$deactivate->any()">
        <form method="POST" action="{{ route('admin.sekolah-mitra.deactivate', $school) }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="deactivate">
            <div class="flex flex-col gap-2">
                <span class="text-[13px] font-semibold">Pertemuan yang belum berlangsung ({{ $upcomingMeetings->count() }})</span>
                @if ($upcomingMeetings->isEmpty())
                    <p class="text-[14px] text-muted">Tidak ada Pertemuan mendatang.</p>
                @else
                    <ul class="max-h-[200px] divide-y divide-line overflow-y-auto border-y border-line">
                        @foreach ($upcomingMeetings as $meeting)
                            <li class="flex items-center justify-between gap-3 py-2.5 text-[14px] max-md:flex-col max-md:items-start max-md:gap-0.5">
                                <span class="tabular-nums">{{ $meeting->date->locale('id')->translatedFormat('l, j M Y') }}</span>
                                <span class="tabular-nums">{{ $meeting->timeLabel() }}</span>
                                <span>{{ $meeting->group?->label() }}</span>
                                <x-admin.status :tone="$meeting->status->tone()" class="text-[13px]">{{ $meeting->status->label() }}</x-admin.status>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <x-admin.field label="Alasan" :error="$deactivate->first('reason')">
                <input name="reason" required minlength="5" maxlength="255" value="{{ $deactivate->any() ? old('reason') : '' }}" class="admin-control">
            </x-admin.field>
            <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="danger">Nonaktifkan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
