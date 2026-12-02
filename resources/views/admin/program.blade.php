@php
    use App\Enums\Semester;

    $programBag = $errors->getBag('program');
    $assignmentBag = $errors->getBag('assignment');
@endphp
<x-layouts.admin title="Program">
    <p class="text-muted">Katalog program dan penetapannya per sekolah dan semester. Program dipilih dari katalog, tidak diketik ulang.</p>

    <section aria-labelledby="katalog" class="mt-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="katalog" class="text-[16px] leading-6 font-semibold">Katalog program</h2>
                <p class="mt-1 text-caption text-muted">Program yang sudah ditetapkan hanya dapat dinonaktifkan.</p>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <form method="GET">
                    <input type="hidden" name="sekolah" value="{{ $school?->id }}">
                    <label class="flex flex-col gap-1.5">
                        <span class="text-caption font-medium">Status</span>
                        <select name="status" class="field" onchange="this.form.submit()">
                            @foreach (['all' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif'] as $value => $label)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </form>
                <button type="button" data-dialog-open="tambah-program" class="btn btn-primary">Tambah program</button>
            </div>
        </div>

        @if ($programBag->any())
            <x-alert type="danger" class="mt-4">{{ $programBag->first() }}</x-alert>
        @endif

        <div class="mt-4 overflow-hidden rounded-card border border-line">
            <table class="w-full text-left">
                <thead class="border-b border-line bg-quiet/40">
                    <tr class="text-caption text-muted">
                        <th class="px-5 py-3 font-medium">Kode</th>
                        <th class="px-5 py-3 font-medium">Nama program</th>
                        <th class="px-5 py-3 font-medium max-sm:hidden">Tingkat sasaran</th>
                        <th class="px-5 py-3 font-medium max-md:hidden">Pertemuan/semester</th>
                        <th class="px-5 py-3 font-medium max-lg:hidden">Dipakai</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programs as $program)
                        <tr class="border-b border-line last:border-0 transition-colors hover:bg-royal-50">
                            <td class="px-5 py-3 font-medium">{{ $program->code }}</td>
                            <td class="px-5 py-3">{{ $program->name }}</td>
                            <td class="px-5 py-3 max-sm:hidden">{{ $program->gradeLabel() }}</td>
                            <td class="px-5 py-3 tabular-nums max-md:hidden">{{ $program->planned_meetings }}</td>
                            <td class="px-5 py-3 tabular-nums text-muted max-lg:hidden">{{ $program->usage_count }}×</td>
                            <td class="px-5 py-3">
                                <x-chip :tone="$program->is_active ? 'success' : 'neutral'">{{ $program->is_active ? 'Aktif' : 'Nonaktif' }}</x-chip>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <button type="button" data-dialog-open="ubah-program-{{ $program->id }}"
                                        class="btn h-9 px-3 text-caption text-muted hover:bg-quiet hover:text-ink">Ubah</button>

                                @if ($program->is_active)
                                    <form method="POST" action="{{ route('admin.program.deactivate', $program) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn h-9 px-3 text-caption text-muted hover:bg-quiet hover:text-ink">Nonaktifkan</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.program.activate', $program) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn h-9 px-3 text-caption text-royal hover:bg-royal-50">Aktifkan</button>
                                    </form>
                                @endif

                                {{-- Program yang sudah dipakai hanya dapat dinonaktifkan (AC-ADM-03.1). --}}
                                @if ($program->usage_count === 0)
                                    <button type="button" data-dialog-open="hapus-program-{{ $program->id }}"
                                            class="btn h-9 px-3 text-caption text-danger hover:bg-danger-bg">Hapus</button>
                                @else
                                    <button type="button" disabled title="Program sudah dipakai pada penetapan"
                                            class="btn h-9 px-3 text-caption text-muted/50">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-muted">Belum ada program di katalog.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="penetapan" class="mt-10 border-t border-line pt-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="penetapan" class="text-[16px] leading-6 font-semibold">Penetapan program</h2>
                <p class="mt-1 text-caption text-muted">Satu penetapan dipakai bersama seluruh peserta, tanpa input per siswa.</p>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <form method="GET">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <label class="flex flex-col gap-1.5">
                        <span class="text-caption font-medium">Sekolah</span>
                        <select name="sekolah" class="field min-w-[200px]" onchange="this.form.submit()" @disabled($schools->isEmpty())>
                            @forelse ($schools as $option)
                                <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                            @empty
                                <option value="">Belum ada sekolah</option>
                            @endforelse
                        </select>
                    </label>
                </form>

                @if ($school && $activePrograms->isNotEmpty() && $classes->isNotEmpty())
                    <button type="button" data-dialog-open="tetapkan-program" class="btn btn-secondary">Tetapkan program</button>
                @endif
            </div>
        </div>

        @if ($assignmentBag->any())
            <x-alert type="danger" class="mt-4">{{ $assignmentBag->first() }}</x-alert>
        @endif

        @if ($school === null)
            <p class="mt-4 rounded-card border border-line px-5 py-8 text-center text-muted">
                Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a>.
            </p>
        @elseif ($classes->isEmpty())
            <p class="mt-4 rounded-card border border-line px-5 py-8 text-center text-muted">
                Sekolah ini belum punya kelas. Tambahkan lewat <a href="{{ route('admin.peserta-kelas', ['sekolah' => $school->id]) }}" class="link">Peserta &amp; Kelas</a>.
            </p>
        @else
            <div class="mt-4 flex flex-col gap-3">
                @forelse ($assignments as $assignment)
                    @php($assignmentStatus = $assignment->status())
                    <article class="rounded-card border border-line p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h3 class="font-semibold">{{ $assignment->program->code }} · {{ $assignment->program->name }}</h3>
                                    <x-chip :tone="$assignmentStatus->tone()">{{ $assignmentStatus->label() }}</x-chip>
                                </div>
                                <p class="mt-1 text-caption text-muted">
                                    {{ $assignment->periodLabel() }} · {{ $assignment->program->gradeLabel() }}
                                    · target {{ $assignment->program->planned_meetings }} pertemuan
                                </p>
                            </div>

                            <div class="flex items-start gap-4">
                                <div class="text-right">
                                    <p class="text-[26px] leading-8 font-semibold tabular-nums">{{ $participantCounts[$assignment->id] ?? 0 }}</p>
                                    <p class="text-caption text-muted">peserta hari ini</p>
                                </div>
                                <button type="button" data-dialog-open="cakupan-{{ $assignment->id }}" class="btn btn-secondary h-9 px-3 text-caption">Ubah cakupan</button>
                            </div>
                        </div>

                        <div class="mt-4 border-t border-line pt-4">
                            <p class="text-caption font-medium">Cakupan kelas</p>
                            @php($covered = $assignment->classesOn())
                            @if ($covered->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($covered as $class)
                                        <x-chip tone="info">{{ $class->name }}</x-chip>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-2 text-caption text-warning">Belum ada kelas dalam cakupan, jadi penetapan ini belum dapat dipakai menyusun jadwal.</p>
                            @endif

                            @if ($assignment->coordination_note)
                                <p class="mt-3 text-caption text-muted">Hasil koordinasi: {{ $assignment->coordination_note }}</p>
                            @endif
                        </div>
                    </article>

                    {{--
                        Ubah cakupan: kelas yang dilepas ditutup sejak tanggal berlaku, bukan dihapus,
                        sehingga cakupan sebelum tanggal itu tetap terbaca. Tanggal boleh mundur (AC-ADM-03.6).
                    --}}
                    <dialog id="cakupan-{{ $assignment->id }}" aria-labelledby="judul-cakupan-{{ $assignment->id }}"
                            class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                        <form method="POST" action="{{ route('admin.program.assignments.coverage', [$school, $assignment]) }}" class="flex flex-col gap-4 p-6" novalidate>
                            @csrf
                            <input type="hidden" name="_bag" value="coverage">
                            <h2 id="judul-cakupan-{{ $assignment->id }}" class="text-[18px] leading-[26px] font-semibold">
                                Ubah cakupan {{ $assignment->program->code }}
                            </h2>
                            <p class="text-caption text-muted">
                                Hanya kelas dalam tingkat sasaran {{ $assignment->program->gradeLabel() }}. Cakupan lama tetap tersimpan sebagai riwayat.
                            </p>

                            <fieldset class="flex flex-col gap-1.5">
                                <legend class="font-medium">Kelas tercakup</legend>
                                @php($currentIds = $assignment->classesOn()->modelKeys())
                                <div class="mt-1 grid gap-2 sm:grid-cols-3">
                                    @foreach ($classes as $option)
                                        <label class="flex items-center gap-2.5">
                                            <input type="checkbox" name="class_ids[]" value="{{ $option->id }}"
                                                   @checked(in_array($option->id, $currentIds, true))
                                                   class="size-4 rounded border-line text-royal focus:ring-royal">
                                            <span>{{ $option->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Tanggal berlaku</span>
                                <input type="date" name="effective_from" required class="field">
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">Alasan <span class="font-normal text-muted">(opsional)</span></span>
                                <input name="reason" maxlength="255" class="field">
                            </label>

                            <div class="flex justify-end gap-2">
                                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan cakupan</button>
                            </div>
                        </form>
                    </dialog>
                @empty
                    <p class="rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada penetapan program untuk sekolah ini.</p>
                @endforelse
            </div>
        @endif
    </section>

    {{-- Dialog ubah dan hapus program. --}}
    @php($editProgramBag = $errors->getBag('editProgram'))
    @foreach ($programs as $program)
        <dialog id="ubah-program-{{ $program->id }}" aria-labelledby="judul-ubah-program-{{ $program->id }}"
                class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.program.update', $program) }}" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                @method('PATCH')
                <input type="hidden" name="_bag" value="editProgram">
                <h2 id="judul-ubah-program-{{ $program->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah program {{ $program->code }}</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Kode program</span>
                        <input name="code" required maxlength="30" value="{{ $program->code }}" class="field">
                        @if ($editProgramBag->has('code'))<span class="text-caption text-danger">{{ $editProgramBag->first('code') }}</span>@endif
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Pertemuan per semester</span>
                        <input name="planned_meetings" required inputmode="numeric" value="{{ $program->planned_meetings }}" class="field">
                        @if ($editProgramBag->has('planned_meetings'))<span class="text-caption text-danger">{{ $editProgramBag->first('planned_meetings') }}</span>@endif
                    </label>

                    <div class="sm:col-span-2">
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Nama program</span>
                            <input name="name" required maxlength="150" value="{{ $program->name }}" class="field">
                            @if ($editProgramBag->has('name'))<span class="text-caption text-danger">{{ $editProgramBag->first('name') }}</span>@endif
                        </label>
                    </div>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tingkat minimum</span>
                        <select name="min_grade" class="field" required>
                            @for ($i = 1; $i <= 6; $i++)
                                <option value="{{ $i }}" @selected($program->min_grade === $i)>Kelas {{ $i }}</option>
                            @endfor
                        </select>
                        @if ($editProgramBag->has('min_grade'))<span class="text-caption text-danger">{{ $editProgramBag->first('min_grade') }}</span>@endif
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tingkat maksimum</span>
                        <select name="max_grade" class="field" required>
                            @for ($i = 1; $i <= 6; $i++)
                                <option value="{{ $i }}" @selected($program->max_grade === $i)>Kelas {{ $i }}</option>
                            @endfor
                        </select>
                    </label>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </dialog>

        @if ($program->usage_count === 0)
            <dialog id="hapus-program-{{ $program->id }}" aria-labelledby="judul-hapus-program-{{ $program->id }}"
                    class="m-auto w-[min(440px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                <form method="POST" action="{{ route('admin.program.destroy', $program) }}" class="flex flex-col gap-5 p-6">
                    @csrf
                    @method('DELETE')
                    <h2 id="judul-hapus-program-{{ $program->id }}" class="text-[18px] leading-[26px] font-semibold">Hapus program {{ $program->code }}?</h2>
                    <p class="text-muted">Program ini belum pernah dipakai pada penetapan, jadi dapat dihapus permanen.</p>
                    <div class="flex justify-end gap-2">
                        <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endforeach

    <dialog id="tambah-program" aria-labelledby="judul-program" @if ($programBag->any()) data-open-on-load @endif
            class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.program.store') }}" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="program">
            <h2 id="judul-program" class="text-[18px] leading-[26px] font-semibold">Tambah program</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Kode program</span>
                    <input name="code" required maxlength="30" placeholder="PRG-001"
                           value="{{ $programBag->any() ? old('code') : '' }}" class="field">
                    @if ($programBag->has('code'))<span class="text-caption text-danger">{{ $programBag->first('code') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Pertemuan per semester</span>
                    <input name="planned_meetings" required inputmode="numeric" placeholder="16"
                           value="{{ $programBag->any() ? old('planned_meetings') : '' }}" class="field">
                    @if ($programBag->has('planned_meetings'))<span class="text-caption text-danger">{{ $programBag->first('planned_meetings') }}</span>@endif
                </label>

                <div class="sm:col-span-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Nama program</span>
                        <input name="name" required maxlength="150" value="{{ $programBag->any() ? old('name') : '' }}" class="field">
                        @if ($programBag->has('name'))<span class="text-caption text-danger">{{ $programBag->first('name') }}</span>@endif
                    </label>
                </div>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tingkat minimum</span>
                    <select name="min_grade" class="field" required>
                        @for ($i = 1; $i <= 6; $i++)
                            <option value="{{ $i }}" @selected($programBag->any() && (int) old('min_grade') === $i)>Kelas {{ $i }}</option>
                        @endfor
                    </select>
                    @if ($programBag->has('min_grade'))<span class="text-caption text-danger">{{ $programBag->first('min_grade') }}</span>@endif
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tingkat maksimum</span>
                    <select name="max_grade" class="field" required>
                        @for ($i = 1; $i <= 6; $i++)
                            <option value="{{ $i }}" @selected($programBag->any() ? (int) old('max_grade') === $i : $i === 6)>Kelas {{ $i }}</option>
                        @endfor
                    </select>
                    @if ($programBag->has('max_grade'))<span class="text-caption text-danger">{{ $programBag->first('max_grade') }}</span>@endif
                </label>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>

    @if ($school && $activePrograms->isNotEmpty() && $classes->isNotEmpty())
        <dialog id="tetapkan-program" aria-labelledby="judul-tetapkan" @if ($assignmentBag->any()) data-open-on-load @endif
                class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.program.assignments.store', $school) }}" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="assignment">
                <h2 id="judul-tetapkan" class="text-[18px] leading-[26px] font-semibold">Tetapkan program di {{ $school->name }}</h2>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Program</span>
                    <select name="program_id" class="field" required>
                        @foreach ($activePrograms as $option)
                            <option value="{{ $option->id }}" @selected($assignmentBag->any() && (int) old('program_id') === $option->id)>
                                {{ $option->code }} · {{ $option->name }} ({{ $option->gradeLabel() }})
                            </option>
                        @endforeach
                    </select>
                    @if ($assignmentBag->has('program_id'))<span class="text-caption text-danger">{{ $assignmentBag->first('program_id') }}</span>@endif
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tahun ajaran</span>
                        <select name="academic_year" class="field" required>
                            @foreach ($classes->pluck('academic_year')->unique()->sortDesc() as $year)
                                <option value="{{ $year }}" @selected($assignmentBag->any() && old('academic_year') === $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Semester</span>
                        <select name="semester" class="field" required>
                            @foreach (Semester::cases() as $case)
                                <option value="{{ $case->value }}" @selected($assignmentBag->any() && old('semester') === $case->value)>{{ $case->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="font-medium">Cakupan kelas</legend>
                    <span class="text-caption text-muted">Hanya kelas yang tingkatnya termasuk sasaran program dapat dipilih.</span>
                    <div class="mt-1 grid gap-2 sm:grid-cols-3">
                        @foreach ($classes as $class)
                            <label class="flex items-center gap-2.5">
                                <input type="checkbox" name="class_ids[]" value="{{ $class->id }}"
                                       @checked($assignmentBag->any() && in_array((string) $class->id, (array) old('class_ids', []), true))
                                       class="size-4 rounded border-line text-royal focus:ring-royal">
                                <span>{{ $class->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($assignmentBag->has('class_ids'))<span class="text-caption text-danger">{{ $assignmentBag->first('class_ids') }}</span>@endif
                </fieldset>

                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Hasil koordinasi dengan sekolah</span>
                    <textarea name="coordination_note" rows="2" maxlength="1000" class="field">{{ $assignmentBag->any() ? old('coordination_note') : '' }}</textarea>
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Tetapkan</button>
                </div>
            </form>
        </dialog>
    @endif
</x-layouts.admin>
