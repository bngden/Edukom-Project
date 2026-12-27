@php
    use App\Enums\EnrollmentStatus;
    use App\Support\Format;

    $classBag = $errors->getBag('class');
    $formBag = $errors->getBag('form');
    $studentBag = $errors->getBag('student');
    $changeBag = $errors->getBag('change');
    $importBag = $errors->getBag('import');
    $editClassBag = $errors->getBag('editClass');
    $editBag = $errors->getBag('editStudent');
    $importResult = session('importResult');
    $studentMatch = session('studentMatch');
    $query = ['sekolah' => $school?->id, 'tahun' => $year];
    $fileClass = 'min-h-[44px] w-full rounded-[8px] border border-line bg-white px-3 py-1.5 text-[13px] file:mr-3 file:min-h-[32px] file:rounded-[8px] file:border-0 file:bg-canvas file:px-3 file:text-[13px] file:font-medium';
    $err = fn ($bag, string $f) => $bag->has($f) ? $bag->first($f) : null;
@endphp
<x-layouts.admin title="Peserta & Kelas">
    <div class="flex flex-col gap-6">
        {{-- Pemilih sekolah dan tahun ajaran; keduanya menentukan seluruh isi halaman. --}}
        <form method="GET" class="flex flex-col gap-3 md:flex-row md:items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-admin.field label="Sekolah" class="md:w-[260px]">
                <select name="sekolah" class="admin-control" onchange="this.form.submit()">
                    @foreach ($schools as $option)
                        <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="Tahun ajaran" class="md:w-[180px]">
                <select name="tahun" class="admin-control" onchange="this.form.submit()" @disabled($years->isEmpty())>
                    @forelse ($years as $option)
                        <option value="{{ $option }}" @selected($year === $option)>{{ $option }}</option>
                    @empty
                        <option value="">Belum ada</option>
                    @endforelse
                </select>
            </x-admin.field>
            <x-admin.button type="submit" class="max-md:w-full md:shrink-0">Tampilkan</x-admin.button>
        </form>

        @if ($schools->isEmpty())
            <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-[14px] text-muted">
                Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="font-medium text-royal hover:underline">Sekolah Mitra</a> terlebih dahulu.
            </p>
        @elseif ($years->isEmpty())
            <div class="rounded-card border border-line bg-white px-5 py-8 text-center">
                <p class="text-[14px] text-muted">Belum ada tahun ajaran untuk sekolah ini. Tambahkan kelas pertama untuk memulai.</p>
                <x-admin.button variant="primary" class="mt-4" data-dialog-open="tambah-kelas" commandfor="tambah-kelas" command="show-modal">Tambah kelas</x-admin.button>
            </div>
        @else
            @php
                $tabLabels = $tabs;
                $tabLabels['kelas'] = $tabs['kelas'].' ('.$classes->count().')';
                if ($students) { $tabLabels['siswa'] = $tabs['siswa'].' ('.$students->total().')'; }
            @endphp
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <x-admin.tabs :tabs="$tabLabels" label="Bagian"
                              :urls="collect($tabs)->mapWithKeys(fn ($l, $k) => [$k => route('admin.peserta-kelas', [...$query, 'tab' => $k])])->all()" :active="$tab" class="md:flex-1" />
                <div class="flex flex-col gap-3 md:flex-row md:shrink-0">
                    @if ($tab === 'formulir')
                        <x-admin.button variant="primary" data-dialog-open="tambah-formulir" commandfor="tambah-formulir" command="show-modal" :disabled="$classes->isEmpty()">Catat formulir</x-admin.button>
                    @elseif ($tab === 'kelas')
                        <x-admin.button variant="primary" data-dialog-open="tambah-kelas" commandfor="tambah-kelas" command="show-modal">Tambah kelas</x-admin.button>
                    @else
                        <x-admin.button data-dialog-open="unggah-siswa" commandfor="unggah-siswa" command="show-modal" :disabled="$classes->isEmpty()">Unggah berkas</x-admin.button>
                        <x-admin.button variant="primary" data-dialog-open="tambah-siswa" commandfor="tambah-siswa" command="show-modal" :disabled="$classes->isEmpty()">Tambah siswa</x-admin.button>
                    @endif
                </div>
            </div>

            {{-- Hasil unggah berkas (AC-AD-02.5): baris benar sudah tersimpan, baris ditolak didaftar agar diperbaiki. --}}
            @if ($importResult)
                @php $rejectedCount = count($importResult['rejected']); @endphp
                <x-admin.card title="Hasil unggah {{ $importResult['file'] }}" id="hasil-unggah">
                    <p class="text-[14px] text-muted">
                        {{ $importResult['saved'] }} siswa tersimpan.
                        @if ($importResult['already']) {{ $importResult['already'] }} sudah terdaftar sebelumnya dan dilewati. @endif
                        @if ($rejectedCount) {{ $rejectedCount }} baris belum tersimpan. Perbaiki baris di bawah lalu unggah ulang; baris yang sudah tersimpan tidak akan ganda. @endif
                    </p>
                    @if ($rejectedCount)
                        <div class="mt-4">
                            <x-admin.table :heads="['Baris', 'Nama', 'Alasan']">
                                @foreach ($importResult['rejected'] as $row)
                                    <tr class="align-top">
                                        <x-admin.td label="Baris" strong class="tabular-nums">{{ $row['row'] }}</x-admin.td>
                                        <x-admin.td label="Nama">{{ $row['name'] ?? '—' }}</x-admin.td>
                                        <x-admin.td label="Alasan"><div class="max-md:text-right">@foreach ($row['reasons'] as $reason)<p>{{ $reason }}</p>@endforeach</div></x-admin.td>
                                    </tr>
                                @endforeach
                            </x-admin.table>
                        </div>
                    @endif
                </x-admin.card>
            @endif

            @if ($tab === 'formulir')
                <x-admin.table :heads="['Diterima', 'Kelas', 'Referensi', 'Berkas', 'Keterangan']">
                    @forelse ($forms as $form)
                        <tr class="align-top">
                            <x-admin.td label="Diterima" strong lead class="whitespace-nowrap tabular-nums">{{ Format::date($form->received_at, short: true) }}</x-admin.td>
                            <x-admin.td label="Kelas">{{ $form->classes->pluck('name')->join(', ') ?: 'Tanpa kelas' }}</x-admin.td>
                            <x-admin.td label="Referensi">{{ $form->reference ?: '-' }}</x-admin.td>
                            <x-admin.td label="Berkas">{{ $form->original_name ?: '-' }}</x-admin.td>
                            <x-admin.td label="Keterangan">
                                <div class="max-md:text-right">
                                    @if ($form->isCorrection())<x-admin.status tone="info">Formulir perbaikan</x-admin.status>@endif
                                    @if ($form->supersedes)
                                        <div class="text-[13px] text-muted">Memperbaiki formulir {{ Format::date($form->supersedes->received_at, short: true) }} (kelas: {{ $form->supersedes->classes->pluck('name')->join(', ') }})</div>
                                    @endif
                                    @if ($form->note)<div>{{ $form->note }}</div>@endif
                                    @if (! $form->isCorrection() && ! $form->note)-@endif
                                </div>
                            </x-admin.td>
                        </tr>
                    @empty
                        <tr><x-admin.td colspan="5">Belum ada formulir untuk tahun ajaran ini.</x-admin.td></tr>
                    @endforelse
                </x-admin.table>
            @elseif ($tab === 'kelas')
                <x-admin.table :heads="['Nama kelas', 'Tingkat', 'Jumlah siswa', 'Aksi']">
                    @forelse ($classes as $class)
                        <tr class="align-top">
                            <x-admin.td label="Nama kelas" strong lead>{{ $class->name }}</x-admin.td>
                            <x-admin.td label="Tingkat">Kelas {{ $class->grade }}</x-admin.td>
                            <x-admin.td label="Jumlah siswa" class="tabular-nums">{{ $class->enrollments_count }}</x-admin.td>
                            <x-admin.td label="Aksi" actions>
                                <x-admin.button variant="link" data-dialog-open="ubah-kelas-{{ $class->id }}" commandfor="ubah-kelas-{{ $class->id }}" command="show-modal">Ubah</x-admin.button>
                                {{-- Kelas yang sudah punya siswa tidak dapat dihapus. --}}
                                @if ($class->enrollments_count === 0)
                                    <x-admin.button variant="link-danger" data-dialog-open="hapus-kelas-{{ $class->id }}" commandfor="hapus-kelas-{{ $class->id }}" command="show-modal">Hapus</x-admin.button>
                                @endif
                            </x-admin.td>
                        </tr>
                    @empty
                        <tr><x-admin.td colspan="4">Belum ada kelas untuk tahun ajaran ini.</x-admin.td></tr>
                    @endforelse
                </x-admin.table>

                @foreach ($classes as $class)
                    <x-admin.dialog :id="'ubah-kelas-'.$class->id" :title="'Ubah kelas '.$class->name">
                        <form method="POST" action="{{ route('admin.peserta-kelas.classes.update', [$school, $class]) }}" class="flex flex-col gap-4" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_bag" value="editClass">
                            <x-admin.field label="Nama kelas" :error="$err($editClassBag, 'name')">
                                <input name="name" required maxlength="50" value="{{ $class->name }}" class="admin-control">
                            </x-admin.field>
                            <x-admin.field label="Tingkat">
                                <select name="grade" class="admin-control" required>
                                    @for ($i = 1; $i <= 6; $i++)<option value="{{ $i }}" @selected($class->grade === $i)>Kelas {{ $i }}</option>@endfor
                                </select>
                            </x-admin.field>
                            <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                                <x-admin.button data-dialog-close>Batal</x-admin.button>
                                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                            </div>
                        </form>
                    </x-admin.dialog>

                    @if ($class->enrollments_count === 0)
                        <x-admin.dialog :id="'hapus-kelas-'.$class->id" :title="'Hapus kelas '.$class->name.'?'" :sheet="false">
                            <form method="POST" action="{{ route('admin.peserta-kelas.classes.destroy', [$school, $class]) }}" class="flex flex-col gap-5">
                                @csrf
                                @method('DELETE')
                                <p class="text-[14px] leading-relaxed">Kelas ini belum memiliki siswa.</p>
                                <div class="flex items-center justify-end gap-3 max-md:grid max-md:grid-cols-2">
                                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                                    <x-admin.button type="submit" variant="danger">Hapus</x-admin.button>
                                </div>
                            </form>
                        </x-admin.dialog>
                    @endif
                @endforeach
            @else
                <form method="GET" class="flex flex-col gap-3 md:flex-row md:items-end">
                    <input type="hidden" name="sekolah" value="{{ $school->id }}">
                    <input type="hidden" name="tahun" value="{{ $year }}">
                    <input type="hidden" name="tab" value="siswa">
                    <div class="grid grid-cols-2 gap-3 md:contents">
                        <x-admin.field label="Kelas" class="md:w-[180px]">
                            <select name="kelas" class="admin-control">
                                <option value="">Semua</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" @selected((string) $classFilter === (string) $class->id)>{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </x-admin.field>
                        <x-admin.field label="Status" class="md:w-[200px]">
                            <select name="status" class="admin-control">
                                <option value="">Semua</option>
                                @foreach ($statuses as $case)
                                    <option value="{{ $case->value }}" @selected($statusFilter === $case->value)>{{ $case->label() }}</option>
                                @endforeach
                            </select>
                        </x-admin.field>
                    </div>
                    <x-admin.button type="submit" class="max-md:w-full md:shrink-0">Terapkan</x-admin.button>
                </form>

                @if ($changeBag->any())
                    <x-admin.alert type="danger">{{ $changeBag->first() }}</x-admin.alert>
                @endif

                <x-admin.table :heads="['Nama', 'Kelas', 'Mulai ikut', 'Status', 'Aksi']">
                    @forelse ($students as $enrollment)
                        <tr class="align-top">
                            <x-admin.td label="Nama" strong lead>{{ $enrollment->student->name }}</x-admin.td>
                            <x-admin.td label="Kelas">{{ $enrollment->schoolClass->name }}</x-admin.td>
                            <x-admin.td label="Mulai ikut" class="whitespace-nowrap tabular-nums">{{ Format::date($enrollment->started_on, short: true) }}</x-admin.td>
                            <x-admin.td label="Status">
                                <div class="max-md:text-right">
                                    <x-admin.status :tone="$enrollment->status->tone()">{{ $enrollment->status->label() }}</x-admin.status>
                                    @if ($enrollment->withdrawn_on)<div class="text-[13px] text-muted">sejak {{ Format::date($enrollment->withdrawn_on, short: true) }}</div>@endif
                                </div>
                            </x-admin.td>
                            <x-admin.td label="Aksi" actions>
                                {{-- Perubahan keikutsertaan (AC-ADM-02.13, 02.17). --}}
                                <x-admin.button variant="link" data-dialog-open="ubah-siswa-{{ $enrollment->id }}" commandfor="ubah-siswa-{{ $enrollment->id }}" command="show-modal">Ubah</x-admin.button>
                                @if ($enrollment->status === EnrollmentStatus::Withdrawn)
                                    <x-admin.button variant="link" data-dialog-open="aktifkan-{{ $enrollment->id }}" commandfor="aktifkan-{{ $enrollment->id }}" command="show-modal">Aktifkan kembali</x-admin.button>
                                @else
                                    <x-admin.button variant="link" data-dialog-open="pindah-{{ $enrollment->id }}" commandfor="pindah-{{ $enrollment->id }}" command="show-modal">Pindah kelas</x-admin.button>
                                    <x-admin.button variant="link-danger" data-dialog-open="keluar-{{ $enrollment->id }}" commandfor="keluar-{{ $enrollment->id }}" command="show-modal">Catat keluar</x-admin.button>
                                @endif
                            </x-admin.td>
                        </tr>
                    @empty
                        <tr><x-admin.td colspan="5">{{ $classFilter || $statusFilter ? 'Tidak ada siswa yang cocok.' : 'Belum ada siswa untuk tahun ajaran ini.' }}</x-admin.td></tr>
                    @endforelse
                </x-admin.table>

                @if ($students->total() > 0)
                    <x-admin.pager :paginator="$students" />
                @endif

                {{-- Dialog per siswa. Tanggal berlaku boleh mundur dan sumber konfirmasi sekolah wajib diisi (AC-ADM-02.13, 02.17). --}}
                @foreach ($students as $enrollment)
                    @php $isEditing = $editBag->any() && (int) old('_enrollment') === $enrollment->id; @endphp
                    <x-admin.dialog :id="'ubah-siswa-'.$enrollment->id" title="Ubah data siswa" :open-on-load="$isEditing">
                        <form method="POST" action="{{ route('admin.peserta-kelas.enrollments.update-student', $enrollment) }}" class="flex flex-col gap-4" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_enrollment" value="{{ $enrollment->id }}">
                            {{-- NIS dan NISN tidak tampil lagi, tetapi nilai tersimpan dikirim ulang agar tidak terhapus oleh updateIdentity. --}}
                            <input type="hidden" name="nis" value="{{ $enrollment->nis ?? $enrollment->student->nis }}">
                            <input type="hidden" name="nisn" value="{{ $enrollment->student->nisn }}">
                            <x-admin.field label="Nama siswa" :error="$isEditing ? $err($editBag, 'name') : null">
                                <input name="name" required maxlength="150" value="{{ $isEditing ? old('name') : $enrollment->student->name }}" class="admin-control">
                            </x-admin.field>
                            <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                                <x-admin.button data-dialog-close>Batal</x-admin.button>
                                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                            </div>
                        </form>
                    </x-admin.dialog>

                    @if ($enrollment->status === EnrollmentStatus::Withdrawn)
                        <x-admin.dialog :id="'aktifkan-'.$enrollment->id" :title="'Aktifkan kembali '.$enrollment->student->name">
                            <form method="POST" action="{{ route('admin.peserta-kelas.enrollments.reactivate', $enrollment) }}" class="flex flex-col gap-4" novalidate>
                                @csrf
                                <input type="hidden" name="_bag" value="change">
                                <x-admin.field label="Tanggal berlaku"><input type="date" name="effective_from" required class="admin-control tabular-nums"></x-admin.field>
                                <x-admin.field label="Sumber konfirmasi sekolah"><input name="confirmation_source" required minlength="3" maxlength="255" class="admin-control"></x-admin.field>
                                <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                                    <x-admin.button type="submit" variant="primary">Aktifkan</x-admin.button>
                                </div>
                            </form>
                        </x-admin.dialog>
                    @else
                        <x-admin.dialog :id="'pindah-'.$enrollment->id" :title="'Pindah kelas '.$enrollment->student->name">
                            <form method="POST" action="{{ route('admin.peserta-kelas.enrollments.transfer', $enrollment) }}" class="flex flex-col gap-4" novalidate>
                                @csrf
                                <input type="hidden" name="_bag" value="change">
                                <div class="flex flex-col gap-1">
                                    <span class="text-[13px] text-muted">Kelas asal</span>
                                    <span class="text-[14px] font-medium">{{ $enrollment->schoolClass->name }}</span>
                                </div>
                                <x-admin.field label="Kelas tujuan">
                                    <select name="to_class_id" class="admin-control" required>
                                        @foreach ($classes->where('id', '!=', $enrollment->school_class_id) as $target)
                                            <option value="{{ $target->id }}">{{ $target->name }}</option>
                                        @endforeach
                                    </select>
                                </x-admin.field>
                                <x-admin.field label="Tanggal berlaku"><input type="date" name="effective_from" required class="admin-control tabular-nums"></x-admin.field>
                                <x-admin.field label="Sumber konfirmasi sekolah"><input name="confirmation_source" required minlength="3" maxlength="255" class="admin-control"></x-admin.field>
                                <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                                    <x-admin.button type="submit" variant="primary">Pindahkan</x-admin.button>
                                </div>
                            </form>
                        </x-admin.dialog>

                        <x-admin.dialog :id="'keluar-'.$enrollment->id" :title="'Catat '.$enrollment->student->name.' keluar'">
                            <form method="POST" action="{{ route('admin.peserta-kelas.enrollments.withdraw', $enrollment) }}" class="flex flex-col gap-4" novalidate>
                                @csrf
                                <input type="hidden" name="_bag" value="change">
                                <x-admin.field label="Tanggal berlaku"><input type="date" name="effective_from" required class="admin-control tabular-nums"></x-admin.field>
                                <x-admin.field label="Alasan"><input name="reason" required minlength="3" maxlength="255" class="admin-control"></x-admin.field>
                                <x-admin.field label="Sumber konfirmasi sekolah"><input name="confirmation_source" required minlength="3" maxlength="255" class="admin-control"></x-admin.field>
                                <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                                    <x-admin.button type="submit" variant="danger">Catat keluar</x-admin.button>
                                </div>
                            </form>
                        </x-admin.dialog>
                    @endif
                @endforeach
            @endif

            {{-- Dialog: tambah kelas --}}
            <x-admin.dialog id="tambah-kelas" title="Tambah kelas" :open-on-load="$classBag->any()">
                <form method="POST" action="{{ route('admin.peserta-kelas.classes.store', $school) }}" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <input type="hidden" name="_bag" value="class">
                    <x-admin.field label="Tahun ajaran" :error="$err($classBag, 'academic_year')">
                        <input name="academic_year" required placeholder="2026/2027" value="{{ $classBag->any() ? old('academic_year') : $year }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <x-admin.field label="Nama kelas" :error="$err($classBag, 'name')">
                        <input name="name" required maxlength="50" placeholder="4A" value="{{ $classBag->any() ? old('name') : '' }}" class="admin-control">
                    </x-admin.field>
                    <x-admin.field label="Tingkat" :error="$err($classBag, 'grade')">
                        <select name="grade" class="admin-control" required>
                            @for ($i = 1; $i <= 6; $i++)<option value="{{ $i }}" @selected($classBag->any() && (int) old('grade') === $i)>Kelas {{ $i }}</option>@endfor
                        </select>
                    </x-admin.field>
                    <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>

            {{-- Dialog: catat formulir (termasuk formulir perbaikan) --}}
            <x-admin.dialog id="tambah-formulir" title="Catat formulir peserta" :width="560" tall :open-on-load="$formBag->any()">
                <form method="POST" action="{{ route('admin.peserta-kelas.forms.store', $school) }}" enctype="multipart/form-data" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <input type="hidden" name="_bag" value="form">
                    <input type="hidden" name="academic_year" value="{{ $year }}">
                    <x-admin.field label="Tanggal penerimaan" :error="$err($formBag, 'received_at')">
                        <input type="date" name="received_at" required value="{{ $formBag->any() ? old('received_at') : '' }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <fieldset class="flex flex-col gap-1.5">
                        <legend class="text-[13px] font-semibold">Kelas yang ikut</legend>
                        <div class="mt-1 grid grid-cols-2 gap-1">
                            @foreach ($classes as $class)
                                <label class="flex min-h-[44px] items-center gap-2.5 text-[14px]">
                                    <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked($formBag->any() && in_array((string) $class->id, (array) old('class_ids', []), true)) class="size-4 rounded border-line text-royal focus:ring-royal">
                                    {{ $class->name }}
                                </label>
                            @endforeach
                        </div>
                        @if ($formBag->has('class_ids'))<span class="text-[13px] text-danger">{{ $formBag->first('class_ids') }}</span>@endif
                    </fieldset>
                    <x-admin.field label="Formulir yang diperbaiki (opsional)">
                        <select name="supersedes_id" class="admin-control">
                            <option value="">Bukan formulir perbaikan</option>
                            @foreach ($forms as $existing)
                                <option value="{{ $existing->id }}" @selected($formBag->any() && (int) old('supersedes_id') === $existing->id)>
                                    {{ $existing->reference ? $existing->reference.' (' : 'Diterima ' }}{{ Format::date($existing->received_at, short: true) }}{{ $existing->reference ? ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </x-admin.field>
                    <x-admin.field label="Referensi formulir" :error="$err($formBag, 'reference')">
                        <input name="reference" maxlength="255" value="{{ $formBag->any() ? old('reference') : '' }}" class="admin-control">
                    </x-admin.field>
                    <x-admin.field label="Berkas formulir" :error="$err($formBag, 'form_file')">
                        <input type="file" name="form_file" accept=".pdf,.jpg,.jpeg,.png,.csv" class="{{ $fileClass }}">
                    </x-admin.field>
                    <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>

            {{-- Dialog: tambah siswa. Bila identitasnya bertabrakan, siswa lama ditampilkan berdampingan (AC-AD-02.3, 02.4). NIS dan NISN tidak ditampilkan. --}}
            @php
                $old = fn (string $field) => $studentBag->any() ? old($field) : '';
                $clash = $studentMatch['reason'] ?? null;
                $existing = $studentMatch['student'] ?? null;
                $selectedClass = $classes->firstWhere('id', (int) old('school_class_id'))?->name;
                $compare = [
                    ['Nama', $old('name'), $existing['name'] ?? null, $clash === 'possible_duplicate'],
                    ['Kelas', $selectedClass, $studentMatch['class'] ?? ($clash === 'possible_duplicate' ? $selectedClass : null), in_array($clash, ['possible_duplicate', 'class_mismatch'], true)],
                ];
            @endphp
            <x-admin.dialog id="tambah-siswa" title="Tambah siswa" :width="560" :open-on-load="$studentBag->any()">
                <form method="POST" action="{{ route('admin.peserta-kelas.students.store', [$school, old('school_class_id', $classes->first()?->id ?? 0)]) }}" class="flex flex-col gap-4" novalidate id="form-siswa">
                    @csrf
                    <input type="hidden" name="_bag" value="student">
                    <input type="hidden" name="academic_year" value="{{ $year }}">

                    @if ($studentMatch)
                        <div class="rounded-[8px] border border-warning/40 bg-white p-4">
                            <p class="text-[14px] font-semibold text-warning">{{ $studentMatch['title'] }}</p>
                            <p class="mt-0.5 text-[13px] text-muted">{{ $studentMatch['explanation'] }}</p>
                            <table class="mt-3 w-full text-left text-[13px]">
                                <thead><tr class="text-muted">
                                    <th scope="col" class="w-16 py-1.5 font-medium"></th>
                                    <th scope="col" class="py-1.5 font-medium">Data yang Anda isi</th>
                                    <th scope="col" class="py-1.5 font-medium">Siswa yang sudah terdaftar</th>
                                </tr></thead>
                                <tbody>
                                    @foreach ($compare as [$label, $mine, $theirs, $isCause])
                                        <tr @class(['border-t border-line', 'font-semibold text-warning' => $isCause])>
                                            <th scope="row" class="py-1.5 pr-2 font-medium">{{ $label }}</th>
                                            <td class="py-1.5 pr-2">{{ filled($mine) ? $mine : '—' }}</td>
                                            <td class="py-1.5">{{ filled($theirs) ? $theirs : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @if ($studentBag->has('decision'))<p class="mt-2 text-[13px] text-danger">{{ $studentBag->first('decision') }}</p>@endif
                        </div>
                    @endif

                    <x-admin.field label="Nama siswa" :error="$err($studentBag, 'name')">
                        <input name="name" required maxlength="150" value="{{ $old('name') }}" class="admin-control">
                    </x-admin.field>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <x-admin.field label="Kelas" :error="$err($studentBag, 'school_class_id')">
                            {{-- Kelas menentukan URL kiriman, jadi form diarahkan ulang saat pilihan berubah. --}}
                            <select name="school_class_id" class="admin-control" required
                                    data-action-template="{{ route('admin.peserta-kelas.students.store', [$school, '__CLASS__']) }}"
                                    onchange="document.getElementById('form-siswa').action = this.dataset.actionTemplate.replace('__CLASS__', this.value)">
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" @selected($studentBag->any() && (int) old('school_class_id') === $class->id)>{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </x-admin.field>
                        <x-admin.field label="Tanggal mulai ikut" :error="$err($studentBag, 'started_on')">
                            <input type="date" name="started_on" required value="{{ $old('started_on') }}" class="admin-control tabular-nums">
                        </x-admin.field>
                    </div>
                    @if ($studentMatch['decidable'] ?? false)
                        <x-admin.field label="Sumber konfirmasi sekolah" :error="$err($studentBag, 'confirmation_source')">
                            <input name="confirmation_source" maxlength="255" required value="{{ $old('confirmation_source') }}" class="admin-control">
                        </x-admin.field>
                    @endif

                    <div class="flex flex-col-reverse gap-3 pt-1 md:flex-row md:items-center md:justify-end">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        @if ($studentMatch['decidable'] ?? false)
                            @if ($studentMatch['allows_new'])
                                <x-admin.button type="submit" name="decision" value="create_new">Simpan sebagai siswa baru</x-admin.button>
                            @endif
                            <x-admin.button type="submit" variant="primary" name="decision" value="use_existing">Pakai data siswa yang ada</x-admin.button>
                        @else
                            <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                        @endif
                    </div>
                </form>
            </x-admin.dialog>

            {{-- Dialog: unggah berkas CSV (AC-AD-02.5). --}}
            <x-admin.dialog id="unggah-siswa" title="Unggah berkas siswa" :width="560" :open-on-load="$importBag->any()">
                <form method="POST" action="{{ route('admin.peserta-kelas.students.import', $school) }}" enctype="multipart/form-data" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <input type="hidden" name="_bag" value="import">
                    <input type="hidden" name="academic_year" value="{{ $year }}">
                    <div class="flex flex-col gap-1">
                        <span class="text-[13px] font-semibold">Unduh templat</span>
                        <a href="{{ route('admin.peserta-kelas.students.template') }}" class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline">templat-siswa.csv</a>
                    </div>
                    <x-admin.field label="Berkas CSV" :error="$importBag->any() ? $importBag->first() : null">
                        <input type="file" name="file" accept=".csv,text/csv" required class="{{ $fileClass }}">
                    </x-admin.field>
                    <div class="flex items-center justify-end gap-3 pt-1 max-md:grid max-md:grid-cols-2">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary" data-pending-label="Mengunggah…">Unggah dan simpan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endif
    </div>
</x-layouts.admin>
