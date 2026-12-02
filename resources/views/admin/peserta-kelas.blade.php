@php
    use App\Enums\EnrollmentStatus;

    $classBag = $errors->getBag('class');
    $formBag = $errors->getBag('form');
    $studentBag = $errors->getBag('student');
    $changeBag = $errors->getBag('change');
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
            <button type="button" data-dialog-open="tambah-kelas" class="btn btn-primary mt-4">Tambah kelas</button>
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
                    <button type="button" data-dialog-open="tambah-formulir" class="btn btn-primary" @disabled($classes->isEmpty())>Catat formulir</button>
                @elseif ($tab === 'kelas')
                    <button type="button" data-dialog-open="tambah-kelas" class="btn btn-primary">Tambah kelas</button>
                @else
                    <button type="button" data-dialog-open="tambah-siswa" class="btn btn-primary" @disabled($classes->isEmpty())>Tambah siswa</button>
                @endif
            </div>
        </div>

        @if ($studentBag->has('held'))
            <x-alert type="warning" class="mt-5">
                <p class="font-semibold">Baris ditahan, perlu keputusan Anda</p>
                <p class="mt-1">{{ $studentBag->first('held') }}</p>
                <p class="mt-2 text-caption">Buka kembali "Tambah siswa", pilih tindakan, dan isi sumber konfirmasi sekolah.</p>
            </x-alert>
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
                                    <button type="button" data-dialog-open="ubah-kelas-{{ $class->id }}"
                                            class="btn h-9 px-3 text-caption text-muted hover:bg-quiet hover:text-ink">Ubah</button>
                                    {{-- Kelas yang sudah punya siswa tidak dapat dihapus. --}}
                                    @if ($class->enrollments_count === 0)
                                        <button type="button" data-dialog-open="hapus-kelas-{{ $class->id }}"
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
            @php($editClassBag = $errors->getBag('editClass'))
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
                                    @if ($enrollment->status === EnrollmentStatus::Withdrawn)
                                        <button type="button" data-dialog-open="aktifkan-{{ $enrollment->id }}"
                                                class="btn h-9 px-3 text-caption text-royal hover:bg-royal-50">Aktifkan kembali</button>
                                    @else
                                        <button type="button" data-dialog-open="pindah-{{ $enrollment->id }}"
                                                class="btn h-9 px-3 text-caption text-muted hover:bg-quiet hover:text-ink">Pindah kelas</button>
                                        <button type="button" data-dialog-open="keluar-{{ $enrollment->id }}"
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
                <x-alert type="danger" class="mt-4">{{ $changeBag->first() }}</x-alert>
            @endif

            {{--
                Dialog perubahan keikutsertaan per siswa. Tanggal berlaku boleh mundur dan sumber
                konfirmasi sekolah wajib diisi (AC-ADM-02.13, 02.17).
            --}}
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

        {{-- Dialog: tambah siswa, termasuk keputusan atas baris yang ditahan --}}
        <dialog id="tambah-siswa" aria-labelledby="judul-siswa" @if ($studentBag->any()) data-open-on-load @endif
                class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.peserta-kelas.students.store', [$school, $classes->first()?->id ?? 0]) }}"
                  class="flex flex-col gap-4 p-6" novalidate id="form-siswa">
                @csrf
                <input type="hidden" name="_bag" value="student">
                <input type="hidden" name="academic_year" value="{{ $year }}">
                <h2 id="judul-siswa" class="text-[18px] leading-[26px] font-semibold">Tambah siswa</h2>

                @if ($studentBag->has('held'))
                    <x-alert type="warning">{{ $studentBag->first('held') }}</x-alert>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Nama siswa</span>
                            <input name="name" required maxlength="150" value="{{ $studentBag->any() ? old('name') : '' }}" class="field">
                            @if ($studentBag->has('name'))<span class="text-caption text-danger">{{ $studentBag->first('name') }}</span>@endif
                        </label>
                    </div>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Kelas</span>
                        {{-- Kelas menentukan URL kiriman, jadi form diarahkan ulang saat pilihan berubah. --}}
                        <select name="school_class_id" class="field" required
                                onchange="document.getElementById('form-siswa').action = '{{ route('admin.peserta-kelas', ['sekolah' => $school->id]) }}/siswa/' + this.value">
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected($studentBag->any() && (int) old('school_class_id') === $class->id)>{{ $class->name }}</option>
                            @endforeach
                        </select>
                        @if ($studentBag->has('school_class_id'))<span class="text-caption text-danger">{{ $studentBag->first('school_class_id') }}</span>@endif
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tanggal mulai ikut</span>
                        <input type="date" name="started_on" value="{{ $studentBag->any() ? old('started_on') : '' }}" class="field">
                        <span class="text-caption text-muted">Kosongkan untuk hari ini.</span>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">NIS <span class="font-normal text-muted">(opsional)</span></span>
                        <input name="nis" maxlength="30" value="{{ $studentBag->any() ? old('nis') : '' }}" class="field">
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">NISN <span class="font-normal text-muted">(opsional)</span></span>
                        <input name="nisn" maxlength="30" value="{{ $studentBag->any() ? old('nisn') : '' }}" class="field">
                    </label>

                    @if ($studentBag->has('held'))
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Tindakan</span>
                            <select name="decision" class="field">
                                <option value="use_existing">Pakai siswa yang sudah ada</option>
                                <option value="create_new">Buat siswa baru</option>
                            </select>
                        </label>

                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Sumber konfirmasi sekolah</span>
                            <input name="confirmation_source" maxlength="255" required
                                   placeholder="Contoh: konfirmasi WA PIC sekolah 5 Jul 2026" class="field">
                            @if ($studentBag->has('confirmation_source'))<span class="text-caption text-danger">{{ $studentBag->first('confirmation_source') }}</span>@endif
                        </label>
                    @endif
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </dialog>
    @endif
</x-layouts.admin>
