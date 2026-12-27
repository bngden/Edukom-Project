@php
    use App\Enums\EnrollmentStatus;

    $classBag = $errors->getBag('class');
    $formBag = $errors->getBag('form');
    $studentBag = $errors->getBag('student');
    $changeBag = $errors->getBag('change');
    $importBag = $errors->getBag('import');
    $importResult = session('importResult');
    $studentMatch = session('studentMatch');
    $query = ['sekolah' => $school?->id, 'tahun' => $year];
@endphp
<x-layouts.admin title="Peserta & Kelas">
    <p class="text-muted">Formulir dari sekolah, kelas, dan daftar peserta per tahun ajaran.</p>

    {{-- Pemilih sekolah dan tahun ajaran; keduanya menentukan seluruh isi halaman. --}}
    <form method="GET" class="mt-5 flex flex-wrap items-end gap-3">
        <input type="hidden" name="tab" value="{{ $tab }}">

        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Sekolah</span>
            <select name="sekolah" class="field min-w-[220px]" onchange="this.form.submit()">
                @foreach ($schools as $option)
                    <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Tahun ajaran</span>
            <select name="tahun" class="field" onchange="this.form.submit()" @disabled($years->isEmpty())>
                @forelse ($years as $option)
                    <option value="{{ $option }}" @selected($year === $option)>{{ $option }}</option>
                @empty
                    <option value="">Belum ada</option>
                @endforelse
            </select>
        </label>

        <noscript><button type="submit" class="btn btn-secondary">Tampilkan</button></noscript>
    </form>

    @if ($schools->isEmpty())
        <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">
            Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a> terlebih dahulu.
        </p>
    @elseif ($years->isEmpty())
        <div class="mt-6 rounded-card border border-line px-5 py-8 text-center">
            <p class="text-muted">Belum ada tahun ajaran untuk sekolah ini. Tambahkan kelas pertama untuk memulai.</p>
            <button type="button" data-dialog-open="tambah-kelas" commandfor="tambah-kelas" command="show-modal" class="btn btn-primary mt-4">Tambah kelas</button>
        </div>
    @else
        {{-- Tab Formulir / Kelas / Siswa --}}
        <div class="mt-6 flex flex-wrap items-end justify-between gap-4 border-b border-line">
            <nav aria-label="Bagian" class="flex gap-1">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('admin.peserta-kelas', [...$query, 'tab' => $key]) }}"
                       @if ($tab === $key) aria-current="page" @endif
                       @class([
                           'rounded-t-control px-4 py-2.5 font-medium transition-colors',
                           'border-b-2 border-royal text-royal' => $tab === $key,
                           'text-muted hover:text-ink' => $tab !== $key,
                       ])>
                        {{ $label }}
                        @if ($key === 'kelas') <span class="text-caption tabular-nums">({{ $classes->count() }})</span> @endif
                        @if ($key === 'siswa' && $students) <span class="text-caption tabular-nums">({{ $students->total() }})</span> @endif
                    </a>
                @endforeach
            </nav>

            <div class="flex flex-wrap gap-2 pb-2">
                @if ($tab === 'formulir')
                    <button type="button" data-dialog-open="tambah-formulir" commandfor="tambah-formulir" command="show-modal" class="btn btn-primary" @disabled($classes->isEmpty())>Catat formulir</button>
                @elseif ($tab === 'kelas')
                    <button type="button" data-dialog-open="tambah-kelas" commandfor="tambah-kelas" command="show-modal" class="btn btn-primary">Tambah kelas</button>
                @else
                    <button type="button" data-dialog-open="unggah-siswa" commandfor="unggah-siswa" command="show-modal" class="btn btn-secondary" @disabled($classes->isEmpty())>
                        <x-icon name="upload_file" class="size-[18px]" />Unggah berkas
                    </button>
                    <button type="button" data-dialog-open="tambah-siswa" commandfor="tambah-siswa" command="show-modal" class="btn btn-primary" @disabled($classes->isEmpty())>Tambah siswa</button>
                @endif
            </div>
        </div>

        {{-- Hasil unggah berkas (AC-AD-02.5): baris benar sudah tersimpan, baris ditolak didaftar agar diperbaiki. --}}
        @if ($importResult)
            @php $rejectedCount = count($importResult['rejected']); @endphp
            <section aria-labelledby="hasil-unggah" class="mt-5 rounded-card border {{ $rejectedCount ? 'border-warning/40' : 'border-line' }} p-5">
                <h3 id="hasil-unggah" class="font-semibold">Hasil unggah {{ $importResult['file'] }}</h3>
                <p class="mt-1 text-muted">
                    {{ $importResult['saved'] }} siswa tersimpan.
                    @if ($importResult['already']) {{ $importResult['already'] }} sudah terdaftar sebelumnya dan dilewati. @endif
                    @if ($rejectedCount) {{ $rejectedCount }} baris belum tersimpan. Perbaiki baris di bawah lalu unggah ulang; baris yang sudah tersimpan tidak akan ganda. @endif
                </p>

                @if ($rejectedCount)
                    <div class="mt-4 max-h-[360px] overflow-auto rounded-[12px] border border-line">
                        <table class="w-full text-left">
                            <thead class="sticky top-0 border-b border-line bg-quiet">
                                <tr class="text-caption text-muted">
                                    <th scope="col" class="w-20 px-4 py-2.5 font-medium">Baris</th>
                                    <th scope="col" class="px-4 py-2.5 font-medium">Nama</th>
                                    <th scope="col" class="px-4 py-2.5 font-medium">Alasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($importResult['rejected'] as $row)
                                    <tr class="border-b border-line align-top last:border-0">
                                        <td class="px-4 py-2.5 tabular-nums font-medium">{{ $row['row'] }}</td>
                                        <td class="px-4 py-2.5">{{ $row['name'] ?? '—' }}</td>
                                        <td class="px-4 py-2.5 text-caption">
                                            @foreach ($row['reasons'] as $reason)
                                                <p @class(['mt-1' => ! $loop->first])>{{ $reason }}</p>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif

        @if ($tab === 'formulir')
            <div class="mt-5 flex flex-col gap-3">
                @forelse ($forms as $form)
                    <article class="rounded-card border border-line p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h3 class="font-semibold">Diterima {{ \App\Support\Format::date($form->received_at, short: true) }}</h3>
                                    @if ($form->isCorrection())
                                        <x-chip tone="info">Formulir perbaikan</x-chip>
                                    @endif
                                </div>
                                <p class="mt-1 text-caption text-muted">
                                    {{ $form->classes->pluck('name')->join(', ') ?: 'Tanpa kelas' }}
                                    @if ($form->reference) · {{ $form->reference }}@endif
                                    @if ($form->original_name) · berkas {{ $form->original_name }}@endif
                                </p>
                                @if ($form->supersedes)
                                    <p class="mt-1 text-caption text-muted">
                                        Memperbaiki formulir {{ \App\Support\Format::date($form->supersedes->received_at, short: true) }}
                                        (kelas: {{ $form->supersedes->classes->pluck('name')->join(', ') }})
                                    </p>
                                @endif
                                @if ($form->note)
                                    <p class="mt-2 text-caption">{{ $form->note }}</p>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada formulir untuk tahun ajaran ini.</p>
                @endforelse
            </div>
        @elseif ($tab === 'kelas')
            <div class="mt-5 overflow-hidden rounded-card border border-line">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-quiet/40">
                        <tr class="text-caption text-muted">
                            <th class="px-5 py-3 font-medium">Nama kelas</th>
                            <th class="px-5 py-3 font-medium">Tingkat</th>
                            <th class="px-5 py-3 font-medium">Jumlah siswa</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classes as $class)
                            <tr class="border-b border-line last:border-0 transition-colors hover:bg-royal-50">
                                <td class="px-5 py-3 font-medium">{{ $class->name }}</td>
                                <td class="px-5 py-3">Kelas {{ $class->grade }}</td>
                                <td class="px-5 py-3 tabular-nums">{{ $class->enrollments_count }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <button type="button" data-dialog-open="ubah-kelas-{{ $class->id }}" commandfor="ubah-kelas-{{ $class->id }}" command="show-modal"
                                            class="btn h-9 px-3 text-caption text-muted hover:bg-quiet hover:text-ink">Ubah</button>
                                    {{-- Kelas yang sudah punya siswa tidak dapat dihapus. --}}
                                    @if ($class->enrollments_count === 0)
                                        <button type="button" data-dialog-open="hapus-kelas-{{ $class->id }}" commandfor="hapus-kelas-{{ $class->id }}" command="show-modal"
                                                class="btn h-9 px-3 text-caption text-danger hover:bg-danger-bg">Hapus</button>
                                    @else
                                        <button type="button" disabled title="Kelas sudah memiliki siswa"
                                                class="btn h-9 px-3 text-caption text-muted/50">Hapus</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-muted">Belum ada kelas untuk tahun ajaran ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{-- Dialog ubah dan hapus kelas. --}}
            @php $editClassBag = $errors->getBag('editClass'); @endphp
            @foreach ($classes as $class)
                <dialog id="ubah-kelas-{{ $class->id }}" aria-labelledby="judul-ubah-kelas-{{ $class->id }}"
                        class="m-auto w-[min(440px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                    <form method="POST" action="{{ route('admin.peserta-kelas.classes.update', [$school, $class]) }}" class="flex flex-col gap-4 p-6" novalidate>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_bag" value="editClass">
                        <h2 id="judul-ubah-kelas-{{ $class->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah kelas {{ $class->name }}</h2>

                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Nama kelas</span>
                            <input name="name" required maxlength="50" value="{{ $class->name }}" class="field">
                            @if ($editClassBag->has('name'))<span class="text-caption text-danger">{{ $editClassBag->first('name') }}</span>@endif
                        </label>

                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Tingkat</span>
                            <select name="grade" class="field" required>
                                @for ($i = 1; $i <= 6; $i++)
                                    <option value="{{ $i }}" @selected($class->grade === $i)>Kelas {{ $i }}</option>
                                @endfor
                            </select>
                        </label>

                        <div class="flex justify-end gap-2">
                            <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </dialog>

                @if ($class->enrollments_count === 0)
                    <dialog id="hapus-kelas-{{ $class->id }}" aria-labelledby="judul-hapus-kelas-{{ $class->id }}"
                            class="m-auto w-[min(440px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                        <form method="POST" action="{{ route('admin.peserta-kelas.classes.destroy', [$school, $class]) }}" class="flex flex-col gap-5 p-6">
                            @csrf
                            @method('DELETE')
                            <h2 id="judul-hapus-kelas-{{ $class->id }}" class="text-[18px] leading-[26px] font-semibold">Hapus kelas {{ $class->name }}?</h2>
                            <p class="text-muted">Kelas ini belum memiliki siswa, jadi dapat dihapus permanen.</p>
                            <div class="flex justify-end gap-2">
                                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                                <button type="submit" class="btn btn-danger">Hapus</button>
                            </div>
                        </form>
                    </dialog>
                @endif
            @endforeach
        @else
            <form method="GET" class="mt-5 flex flex-wrap items-end gap-3">
                <input type="hidden" name="sekolah" value="{{ $school->id }}">
                <input type="hidden" name="tahun" value="{{ $year }}">
                <input type="hidden" name="tab" value="siswa">

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Kelas</span>
                    <select name="kelas" class="field">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) $classFilter === (string) $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Status</span>
                    <select name="status" class="field">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $case)
                            <option value="{{ $case->value }}" @selected($statusFilter === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </label>

                <button type="submit" class="btn btn-secondary">Terapkan</button>
            </form>

            <div class="mt-4 overflow-hidden rounded-card border border-line">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-quiet/40">
                        <tr class="text-caption text-muted">
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Kelas</th>
                            <th class="px-5 py-3 font-medium max-md:hidden">NIS</th>
                            <th class="px-5 py-3 font-medium max-lg:hidden">NISN</th>
                            <th class="px-5 py-3 font-medium max-sm:hidden">Mulai ikut</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $enrollment)
                            <tr class="border-b border-line last:border-0 transition-colors hover:bg-royal-50">
                                <td class="px-5 py-3 font-medium">{{ $enrollment->student->name }}</td>
                                <td class="px-5 py-3">{{ $enrollment->schoolClass->name }}</td>
                                <td class="px-5 py-3 tabular-nums text-muted max-md:hidden">{{ $enrollment->nis ?? '—' }}</td>
                                <td class="px-5 py-3 tabular-nums text-muted max-lg:hidden">{{ $enrollment->student->nisn ?? '—' }}</td>
                                <td class="px-5 py-3 max-sm:hidden">{{ \App\Support\Format::date($enrollment->started_on, short: true) }}</td>
                                <td class="px-5 py-3">
                                    <x-chip :tone="$enrollment->status->tone()">{{ $enrollment->status->label() }}</x-chip>
                                    @if ($enrollment->withdrawn_on)
                                        <span class="mt-1 block text-caption text-muted">sejak {{ \App\Support\Format::date($enrollment->withdrawn_on, short: true) }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    {{-- Perubahan keikutsertaan (AC-ADM-02.13, 02.17). --}}
                                    <button type="button" data-dialog-open="ubah-siswa-{{ $enrollment->id }}" commandfor="ubah-siswa-{{ $enrollment->id }}" command="show-modal"
                                            class="btn h-9 px-3 text-caption text-muted hover:bg-quiet hover:text-ink">Ubah</button>
                                    @if ($enrollment->status === EnrollmentStatus::Withdrawn)
                                        <button type="button" data-dialog-open="aktifkan-{{ $enrollment->id }}" commandfor="aktifkan-{{ $enrollment->id }}" command="show-modal"
                                                class="btn h-9 px-3 text-caption text-royal hover:bg-royal-50">Aktifkan kembali</button>
                                    @else
                                        <button type="button" data-dialog-open="pindah-{{ $enrollment->id }}" commandfor="pindah-{{ $enrollment->id }}" command="show-modal"
                                                class="btn h-9 px-3 text-caption text-muted hover:bg-quiet hover:text-ink">Pindah kelas</button>
                                        <button type="button" data-dialog-open="keluar-{{ $enrollment->id }}" commandfor="keluar-{{ $enrollment->id }}" command="show-modal"
                                                class="btn h-9 px-3 text-caption text-muted hover:bg-quiet hover:text-ink">Catat keluar</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-muted">
                                {{ $classFilter || $statusFilter ? 'Tidak ada siswa yang cocok.' : 'Belum ada siswa untuk tahun ajaran ini.' }}
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($students->hasPages())
                <div class="mt-4">{{ $students->links() }}</div>
            @endif

            @if ($changeBag->any())
                <x-admin.alert type="danger" class="mt-4">{{ $changeBag->first() }}</x-admin.alert>
            @endif

            {{--
                Dialog perubahan keikutsertaan per siswa. Tanggal berlaku boleh mundur dan sumber
                konfirmasi sekolah wajib diisi (AC-ADM-02.13, 02.17).
            --}}
            @php $editBag = $errors->getBag('editStudent'); @endphp
            @foreach ($students as $enrollment)
                @php $isEditing = $editBag->any() && (int) old('_enrollment') === $enrollment->id; @endphp
                <dialog id="ubah-siswa-{{ $enrollment->id }}" aria-labelledby="judul-ubah-siswa-{{ $enrollment->id }}" @if ($isEditing) data-open-on-load @endif
                        class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                    <form method="POST" action="{{ route('admin.peserta-kelas.enrollments.update-student', $enrollment) }}" class="flex flex-col gap-4 p-6" novalidate>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_enrollment" value="{{ $enrollment->id }}">
                        <h2 id="judul-ubah-siswa-{{ $enrollment->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah data siswa</h2>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Nama siswa</span>
                            <input name="name" required maxlength="150" value="{{ $isEditing ? old('name') : $enrollment->student->name }}" class="field">
                            @if ($isEditing && $editBag->has('name'))<span class="text-caption text-danger">{{ $editBag->first('name') }}</span>@endif
                        </label>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">NIS</span>
                                <input name="nis" maxlength="30" value="{{ $isEditing ? old('nis') : ($enrollment->nis ?? $enrollment->student->nis) }}" class="field">
                                @if ($isEditing && $editBag->has('nis'))<span class="text-caption text-danger">{{ $editBag->first('nis') }}</span>@endif
                            </label>
                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">NISN</span>
                                <input name="nisn" maxlength="30" value="{{ $isEditing ? old('nisn') : $enrollment->student->nisn }}" class="field">
                                @if ($isEditing && $editBag->has('nisn'))<span class="text-caption text-danger">{{ $editBag->first('nisn') }}</span>@endif
                            </label>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </dialog>
            @endforeach

            @foreach ($students as $enrollment)
                @if ($enrollment->status === EnrollmentStatus::Withdrawn)
                    <dialog id="aktifkan-{{ $enrollment->id }}" aria-labelledby="judul-aktifkan-{{ $enrollment->id }}"
                            class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                        <form method="POST" action="{{ route('admin.peserta-kelas.enrollments.reactivate', $enrollment) }}" class="flex flex-col gap-4 p-6" novalidate>
                            @csrf
                            <input type="hidden" name="_bag" value="change">
                            <h2 id="judul-aktifkan-{{ $enrollment->id }}" class="text-[18px] leading-[26px] font-semibold">Aktifkan kembali {{ $enrollment->student->name }}</h2>
                            <p class="text-caption text-muted">Memakai keikutsertaan yang sama; periode aktif sebelumnya tetap tersimpan sebagai riwayat.</p>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Tanggal berlaku</span>
                                <input type="date" name="effective_from" required class="field">
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Sumber konfirmasi sekolah</span>
                                <input name="confirmation_source" required minlength="3" maxlength="255"
                                       placeholder="Contoh: surat sekolah no. 20/IX/2026" class="field">
                            </label>

                            <div class="flex justify-end gap-2">
                                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                                <button type="submit" class="btn btn-primary">Aktifkan</button>
                            </div>
                        </form>
                    </dialog>
                @else
                    <dialog id="pindah-{{ $enrollment->id }}" aria-labelledby="judul-pindah-{{ $enrollment->id }}"
                            class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                        <form method="POST" action="{{ route('admin.peserta-kelas.enrollments.transfer', $enrollment) }}" class="flex flex-col gap-4 p-6" novalidate>
                            @csrf
                            <input type="hidden" name="_bag" value="change">
                            <h2 id="judul-pindah-{{ $enrollment->id }}" class="text-[18px] leading-[26px] font-semibold">Pindah kelas {{ $enrollment->student->name }}</h2>
                            <p class="text-caption text-muted">
                                Dari kelas {{ $enrollment->schoolClass->name }}. Pertemuan sebelum tanggal berlaku tetap memakai kelas lama.
                            </p>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Kelas tujuan</span>
                                <select name="to_class_id" class="field" required>
                                    @foreach ($classes->where('id', '!=', $enrollment->school_class_id) as $target)
                                        <option value="{{ $target->id }}">{{ $target->name }}</option>
                                    @endforeach
                                </select>
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Tanggal berlaku</span>
                                <input type="date" name="effective_from" required class="field">
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Sumber konfirmasi sekolah</span>
                                <input name="confirmation_source" required minlength="3" maxlength="255" class="field">
                            </label>

                            <div class="flex justify-end gap-2">
                                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                                <button type="submit" class="btn btn-primary">Pindahkan</button>
                            </div>
                        </form>
                    </dialog>

                    <dialog id="keluar-{{ $enrollment->id }}" aria-labelledby="judul-keluar-{{ $enrollment->id }}"
                            class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                        <form method="POST" action="{{ route('admin.peserta-kelas.enrollments.withdraw', $enrollment) }}" class="flex flex-col gap-4 p-6" novalidate>
                            @csrf
                            <input type="hidden" name="_bag" value="change">
                            <h2 id="judul-keluar-{{ $enrollment->id }}" class="text-[18px] leading-[26px] font-semibold">Catat {{ $enrollment->student->name }} keluar</h2>
                            <p class="text-caption text-muted">Data siswa tidak dihapus; ia hanya tidak lagi muncul pada tanggal sejak berlakunya.</p>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Tanggal berlaku</span>
                                <input type="date" name="effective_from" required class="field">
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Alasan</span>
                                <input name="reason" required minlength="3" maxlength="255" placeholder="Contoh: pindah sekolah" class="field">
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Sumber konfirmasi sekolah</span>
                                <input name="confirmation_source" required minlength="3" maxlength="255" class="field">
                            </label>

                            <div class="flex justify-end gap-2">
                                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                                <button type="submit" class="btn btn-danger">Catat keluar</button>
                            </div>
                        </form>
                    </dialog>
                @endif
            @endforeach
        @endif

        {{-- Dialog: tambah kelas --}}
        <dialog id="tambah-kelas" aria-labelledby="judul-kelas" @if ($classBag->any()) data-open-on-load @endif
                class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.peserta-kelas.classes.store', $school) }}" class="flex flex-col gap-5 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="class">
                <h2 id="judul-kelas" class="text-[18px] leading-[26px] font-semibold">Tambah kelas</h2>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tahun ajaran</span>
                    <input name="academic_year" required placeholder="2026/2027"
                           value="{{ $classBag->any() ? old('academic_year') : $year }}" class="field">
                    @if ($classBag->has('academic_year'))<span class="text-caption text-danger">{{ $classBag->first('academic_year') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nama kelas</span>
                    <input name="name" required maxlength="50" placeholder="4A"
                           value="{{ $classBag->any() ? old('name') : '' }}" class="field">
                    @if ($classBag->has('name'))<span class="text-caption text-danger">{{ $classBag->first('name') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tingkat</span>
                    <select name="grade" class="field" required>
                        @for ($i = 1; $i <= 6; $i++)
                            <option value="{{ $i }}" @selected($classBag->any() && (int) old('grade') === $i)>Kelas {{ $i }}</option>
                        @endfor
                    </select>
                    @if ($classBag->has('grade'))<span class="text-caption text-danger">{{ $classBag->first('grade') }}</span>@endif
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </dialog>

        {{-- Dialog: catat formulir (termasuk formulir perbaikan) --}}
        <dialog id="tambah-formulir" aria-labelledby="judul-formulir" @if ($formBag->any()) data-open-on-load @endif
                class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.peserta-kelas.forms.store', $school) }}"
                  enctype="multipart/form-data" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="form">
                <input type="hidden" name="academic_year" value="{{ $year }}">
                <h2 id="judul-formulir" class="text-[18px] leading-[26px] font-semibold">Catat formulir peserta</h2>
                <p class="text-caption text-muted">Wajib memuat berkas atau referensi formulir. Formulir lama tidak pernah ditimpa.</p>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tanggal penerimaan</span>
                    <input type="date" name="received_at" required value="{{ $formBag->any() ? old('received_at') : '' }}" class="field">
                    @if ($formBag->has('received_at'))<span class="text-caption text-danger">{{ $formBag->first('received_at') }}</span>@endif
                </label>

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="font-medium">Kelas yang ikut</legend>
                    <div class="mt-1 grid gap-2 sm:grid-cols-2">
                        @foreach ($classes as $class)
                            <label class="flex items-center gap-2.5">
                                <input type="checkbox" name="class_ids[]" value="{{ $class->id }}"
                                       @checked($formBag->any() && in_array((string) $class->id, (array) old('class_ids', []), true))
                                       class="size-4 rounded border-line text-royal focus:ring-royal">
                                <span>{{ $class->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($formBag->has('class_ids'))<span class="text-caption text-danger">{{ $formBag->first('class_ids') }}</span>@endif
                </fieldset>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Formulir yang diperbaiki <span class="font-normal text-muted">(opsional)</span></span>
                    <select name="supersedes_id" class="field">
                        <option value="">Bukan formulir perbaikan</option>
                        @foreach ($forms as $existing)
                            <option value="{{ $existing->id }}" @selected($formBag->any() && (int) old('supersedes_id') === $existing->id)>
                                Diterima {{ \App\Support\Format::date($existing->received_at, short: true) }}
                            </option>
                        @endforeach
                    </select>
                    <span class="text-caption text-muted">Bila kelas dikeluarkan, siswa aktifnya perlu Anda catat keluar sendiri.</span>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Referensi formulir</span>
                    <input name="reference" maxlength="255" placeholder="Surat sekolah no. 12/VII/2026"
                           value="{{ $formBag->any() ? old('reference') : '' }}" class="field">
                    @if ($formBag->has('reference'))<span class="text-caption text-danger">{{ $formBag->first('reference') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Berkas formulir <span class="font-normal text-muted">(opsional bila referensi diisi)</span></span>
                    <input type="file" name="form_file" accept=".pdf,.jpg,.jpeg,.png,.csv"
                           class="text-caption file:mr-3 file:rounded-control file:border-0 file:bg-quiet file:px-3 file:py-2 file:text-caption file:font-medium">
                    @if ($formBag->has('form_file'))<span class="text-caption text-danger">{{ $formBag->first('form_file') }}</span>@endif
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </dialog>

        {{-- Dialog: tambah siswa. Bila identitasnya bertabrakan, siswa lama ditampilkan berdampingan (AC-AD-02.3, 02.4). --}}
        @php
            $old = fn (string $field) => $studentBag->any() ? old($field) : '';
            $clash = $studentMatch['reason'] ?? null;
            $existing = $studentMatch['student'] ?? null;
            $selectedClass = $classes->firstWhere('id', (int) old('school_class_id'))?->name;
            $compare = [
                ['Nama', $old('name'), $existing['name'] ?? null, $clash === 'possible_duplicate'],
                ['Kelas', $selectedClass, $studentMatch['class'] ?? ($clash === 'possible_duplicate' ? $selectedClass : null), in_array($clash, ['possible_duplicate', 'class_mismatch'], true)],
                ['NIS', $old('nis'), $existing['nis'] ?? null, $clash === 'nis_taken'],
                ['NISN', $old('nisn'), $existing['nisn'] ?? null, $clash === 'nisn_registered'],
            ];
        @endphp
        <dialog id="tambah-siswa" aria-labelledby="judul-siswa" @if ($studentBag->any()) data-open-on-load @endif
                class="m-auto w-[min(600px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.peserta-kelas.students.store', [$school, old('school_class_id', $classes->first()?->id ?? 0)]) }}"
                  class="flex flex-col gap-4 p-6" novalidate id="form-siswa">
                @csrf
                <input type="hidden" name="_bag" value="student">
                <input type="hidden" name="academic_year" value="{{ $year }}">
                <h2 id="judul-siswa" class="text-[18px] leading-[26px] font-semibold">Tambah siswa</h2>

                @if ($studentMatch)
                    <div class="rounded-[12px] border border-warning/40 bg-warning-bg/50 p-4">
                        <p class="font-semibold text-ink">{{ $studentMatch['title'] }}</p>
                        <p class="mt-0.5 text-caption text-muted">{{ $studentMatch['explanation'] }}</p>

                        <table class="mt-3 w-full text-left text-caption">
                            <thead>
                                <tr class="text-muted">
                                    <th scope="col" class="w-16 py-1.5 font-medium"></th>
                                    <th scope="col" class="py-1.5 font-medium">Data yang Anda isi</th>
                                    <th scope="col" class="py-1.5 font-medium">Siswa yang sudah terdaftar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($compare as [$label, $mine, $theirs, $isCause])
                                    <tr @class(['border-t border-warning/20', 'font-semibold text-warning' => $isCause])>
                                        <th scope="row" class="py-1.5 pr-2 font-medium">{{ $label }}</th>
                                        <td class="py-1.5 pr-2">{{ filled($mine) ? $mine : '—' }}</td>
                                        <td class="py-1.5">{{ filled($theirs) ? $theirs : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if ($studentBag->has('decision'))
                            <p class="mt-2 text-caption text-danger">{{ $studentBag->first('decision') }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Nama siswa</span>
                            <input name="name" required maxlength="150" value="{{ $old('name') }}" class="field">
                            @if ($studentBag->has('name'))<span class="text-caption text-danger">{{ $studentBag->first('name') }}</span>@endif
                        </label>
                    </div>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Kelas</span>
                        {{-- Kelas menentukan URL kiriman, jadi form diarahkan ulang saat pilihan berubah. --}}
                        <select name="school_class_id" class="field" required
                                data-action-template="{{ route('admin.peserta-kelas.students.store', [$school, '__CLASS__']) }}"
                                onchange="document.getElementById('form-siswa').action = this.dataset.actionTemplate.replace('__CLASS__', this.value)">
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected($studentBag->any() && (int) old('school_class_id') === $class->id)>{{ $class->name }}</option>
                            @endforeach
                        </select>
                        @if ($studentBag->has('school_class_id'))<span class="text-caption text-danger">{{ $studentBag->first('school_class_id') }}</span>@endif
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tanggal mulai ikut</span>
                        <input type="date" name="started_on" required value="{{ $old('started_on') }}" class="field">
                        @if ($studentBag->has('started_on'))<span class="text-caption text-danger">{{ $studentBag->first('started_on') }}</span>@endif
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">NIS <span class="font-normal text-muted">(opsional)</span></span>
                        <input name="nis" maxlength="30" value="{{ $old('nis') }}" class="field">
                        @if ($studentBag->has('nis'))<span class="text-caption text-danger">{{ $studentBag->first('nis') }}</span>@endif
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">NISN <span class="font-normal text-muted">(opsional)</span></span>
                        <input name="nisn" maxlength="30" value="{{ $old('nisn') }}" class="field">
                        @if ($studentBag->has('nisn'))<span class="text-caption text-danger">{{ $studentBag->first('nisn') }}</span>@endif
                    </label>

                    @if ($studentMatch['decidable'] ?? false)
                        <div class="sm:col-span-2">
                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Sumber konfirmasi sekolah</span>
                                <input name="confirmation_source" maxlength="255" required value="{{ $old('confirmation_source') }}"
                                       placeholder="Contoh: dikonfirmasi PIC sekolah lewat WhatsApp, 5 Juli 2026" class="field">
                                @if ($studentBag->has('confirmation_source'))<span class="text-caption text-danger">{{ $studentBag->first('confirmation_source') }}</span>@endif
                            </label>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    @if ($studentMatch['decidable'] ?? false)
                        @if ($studentMatch['allows_new'])
                            <button type="submit" name="decision" value="create_new" class="btn btn-secondary">Simpan sebagai siswa baru</button>
                        @endif
                        <button type="submit" name="decision" value="use_existing" class="btn btn-primary">Pakai data siswa yang ada</button>
                    @else
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    @endif
                </div>
            </form>
        </dialog>

        {{-- Dialog: unggah berkas CSV sesuai templat (AC-AD-02.5). Langkahnya memang berurutan. --}}
        <dialog id="unggah-siswa" aria-labelledby="judul-unggah" @if ($importBag->any()) data-open-on-load @endif
                class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.peserta-kelas.students.import', $school) }}" enctype="multipart/form-data"
                  class="flex flex-col gap-5 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="import">
                <input type="hidden" name="academic_year" value="{{ $year }}">
                <div>
                    <h2 id="judul-unggah" class="text-[18px] leading-[26px] font-semibold">Unggah berkas siswa</h2>
                    <p class="mt-1 text-caption text-muted">{{ $school->name }}, tahun ajaran {{ $year }}.</p>
                </div>

                <ol class="flex flex-col gap-4">
                    <li class="grid grid-cols-[28px_1fr] gap-3">
                        <span aria-hidden="true" class="grid size-7 place-items-center rounded-full bg-royal-50 text-caption font-semibold text-royal">1</span>
                        <div>
                            <p class="font-medium">Unduh templat</p>
                            <p class="text-caption text-muted">Kolom: nama, kelas, tanggal_mulai, nis, nisn. NIS dan NISN boleh kosong.</p>
                            <a href="{{ route('admin.peserta-kelas.students.template') }}" class="link mt-1 inline-flex items-center gap-1.5 text-caption font-medium">
                                <x-icon name="download" class="size-4" />templat-siswa.csv
                            </a>
                        </div>
                    </li>
                    <li class="grid grid-cols-[28px_1fr] gap-3">
                        <span aria-hidden="true" class="grid size-7 place-items-center rounded-full bg-royal-50 text-caption font-semibold text-royal">2</span>
                        <div>
                            <p class="font-medium">Isi satu siswa per baris</p>
                            <p class="text-caption text-muted">
                                Nama kelas harus sama dengan kelas di tab Kelas ({{ $classes->pluck('name')->join(', ') }}).
                                Tanggal ditulis 2026-07-13 atau 13/07/2026. Simpan sebagai CSV.
                            </p>
                        </div>
                    </li>
                    <li class="grid grid-cols-[28px_1fr] gap-3">
                        <span aria-hidden="true" class="grid size-7 place-items-center rounded-full bg-royal-50 text-caption font-semibold text-royal">3</span>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Pilih berkas</span>
                            <input type="file" name="file" accept=".csv,text/csv" required
                                   class="text-caption file:mr-3 file:rounded-control file:border-0 file:bg-quiet file:px-3 file:py-2 file:text-caption file:font-medium">
                            <span class="text-caption text-muted">Maksimal {{ \App\Domain\Enrollment\StudentImport::MAX_ROWS }} baris, 2 MB.</span>
                            @if ($importBag->any())<span class="text-caption text-danger">{{ $importBag->first() }}</span>@endif
                        </label>
                    </li>
                </ol>

                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary" data-pending-label="Mengunggah…">Unggah dan simpan</button>
                </div>
            </form>
        </dialog>
    @endif
</x-layouts.admin>
