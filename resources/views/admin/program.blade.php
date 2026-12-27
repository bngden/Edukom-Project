@php
    $programBag = $errors->getBag('program');
@endphp
<x-layouts.admin title="Modul Siswa">
    <p class="text-muted">Katalog Modul Siswa Edukom. Modul dipilih dari katalog saat mencatat baris kesepakatan jadwal, tidak diketik ulang.</p>

    <section aria-labelledby="katalog" class="mt-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="katalog" class="text-[16px] leading-6 font-semibold">Katalog Modul Siswa</h2>
                <p class="mt-1 text-caption text-muted">Program yang sudah dipilih pada kesepakatan hanya dapat dinonaktifkan.</p>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <form method="GET">
                    <label class="flex flex-col gap-1.5">
                        <span class="text-caption font-medium">Status</span>
                        <select name="status" class="field" onchange="this.form.submit()">
                            @foreach (['all' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif'] as $value => $label)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </form>
                <button type="button" data-dialog-open="tambah-program" commandfor="tambah-program" command="show-modal" class="btn btn-primary">Tambah program</button>
            </div>
        </div>

        @if ($programBag->any())
            <x-admin.alert type="danger" class="mt-4">{{ $programBag->first() }}</x-admin.alert>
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
                                <button type="button" data-dialog-open="ubah-program-{{ $program->id }}" commandfor="ubah-program-{{ $program->id }}" command="show-modal"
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

                                {{-- Program yang sudah dipakai hanya dapat dinonaktifkan (AC-AD-03.2). --}}
                                @if ($program->usage_count === 0)
                                    <button type="button" data-dialog-open="hapus-program-{{ $program->id }}" commandfor="hapus-program-{{ $program->id }}" command="show-modal"
                                            class="btn h-9 px-3 text-caption text-danger hover:bg-danger-bg">Hapus</button>
                                @else
                                    <button type="button" disabled title="Program sudah dipakai pada kesepakatan atau jadwal"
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

    {{-- Pemantauan target per kelompok × program (AC-AD-03.4, 03.5). --}}
    <section aria-labelledby="pemantauan-target" class="mt-12">
        <div>
            <h2 id="pemantauan-target" class="text-[16px] leading-6 font-semibold">Pemantauan Target</h2>
            <p class="mt-1 text-caption text-muted">Target dibanding Pertemuan berstatus Terbit untuk setiap kelompok dan program pada kesepakatan terbaru. Pertemuan Dibatalkan tidak dihitung.</p>
        </div>

        <form method="GET" action="#pemantauan-target" class="mt-4 flex flex-wrap items-end gap-3">
            <input type="hidden" name="status" value="{{ $status }}">
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Sekolah</span>
                <select name="sekolah" class="field min-w-[220px]" onchange="this.form.submit()" @disabled($schools->isEmpty())>
                    @forelse ($schools as $option)
                        <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                    @empty
                        <option value="">Belum ada sekolah aktif</option>
                    @endforelse
                </select>
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Tahun ajaran</span>
                <input name="tahun" value="{{ $year }}" placeholder="2026/2027" class="field w-32" onchange="this.form.submit()">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Semester</span>
                <select name="semester" class="field" onchange="this.form.submit()">
                    @foreach ($semesters as $option)
                        <option value="{{ $option->value }}" @selected($semester === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </label>
            <noscript><button type="submit" class="btn btn-secondary">Tampilkan</button></noscript>
        </form>

        @if ($school === null)
            <p class="mt-4 rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada sekolah aktif.</p>
        @elseif ($targets['agreement'] === null)
            <p class="mt-4 rounded-card border border-line px-5 py-8 text-center text-muted">
                Belum ada kesepakatan jadwal {{ $school->name }} untuk {{ $year }} · {{ $semester->label() }}.
            </p>
        @else
            {{-- Merah hanya untuk kekurangan nyata (jadwal Terbit); sebelum terbit kuning agar tidak menyesatkan. --}}
            @php($live = ($targets['schedule']['status'] ?? null) === 'published')
            <div class="mt-4 flex flex-wrap items-center gap-3">
                @if ($targets['schedule'] === null)
                    <x-chip tone="neutral">Jadwal belum disusun</x-chip>
                @else
                    <x-chip :tone="$targets['schedule']['status'] === 'published' ? 'info' : 'warning'">Jadwal {{ $targets['schedule']['status_label'] }}</x-chip>
                @endif
                @if ($targets['unmet_count'] > 0 && $live)
                    <x-chip tone="danger">{{ $targets['unmet_count'] }} Target Belum Terpenuhi</x-chip>
                @elseif ($targets['unmet_count'] > 0)
                    <x-chip tone="warning">{{ $targets['unmet_count'] }} target belum tercapai · jadwal belum terbit</x-chip>
                @else
                    <x-chip tone="success">Semua target terpenuhi</x-chip>
                @endif
                <a href="{{ route('admin.jadwal', ['sekolah' => $school->id, 'tahun' => $year, 'semester' => $semester->value]) }}" class="link text-caption">Buka halaman Jadwal</a>
            </div>

            <div class="mt-4 overflow-x-auto rounded-card border border-line">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-quiet/40">
                        <tr class="text-caption text-muted">
                            <th class="px-3 py-3 sm:px-5 font-medium">Kelompok</th>
                            <th class="px-3 py-3 sm:px-5 font-medium max-sm:hidden">Program</th>
                            <th class="px-3 py-3 sm:px-5 font-medium text-right">Target</th>
                            <th class="px-3 py-3 sm:px-5 font-medium text-right">Terbit</th>
                            <th class="px-3 py-3 sm:px-5 font-medium text-right max-sm:hidden">Terlaksana</th>
                            <th class="px-3 py-3 sm:px-5 font-medium max-sm:hidden">Peringatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($targets['rows'] as $row)
                            <tr class="border-b border-line last:border-0 transition-colors hover:bg-royal-50">
                                <td class="px-3 py-3 sm:px-5 font-medium">
                                    {{ $row['group'] }}
                                    <div class="mt-0.5 text-caption font-normal text-muted sm:hidden">{{ $row['program'] }}</div>
                                    <div class="mt-1.5 sm:hidden">@include('admin.partials.target-warning', ['row' => $row, 'live' => $live, 'short' => true])</div>
                                </td>
                                <td class="px-3 py-3 sm:px-5 max-sm:hidden">{{ $row['program'] }} <span class="text-muted max-md:hidden">· {{ $row['program_name'] }}</span>
                                    @if ($c = $curricula->get($row['program_id']))<div><a class="underline" href="{{ route('admin.program.kurikulum', $c->id) }}">Kurikulum v{{ $c->version }}</a></div>@endif</td>
                                <td class="px-3 py-3 sm:px-5 tabular-nums text-right">{{ $row['target'] }}</td>
                                <td class="px-3 py-3 sm:px-5 tabular-nums text-right">{{ $row['published'] }}</td>
                                <td class="px-3 py-3 sm:px-5 tabular-nums text-right max-sm:hidden" title="Pertemuan dengan laporan Terlaksana dari tentor">{{ $row['completed'] }}</td>
                                <td class="px-3 py-3 sm:px-5 max-sm:hidden">@include('admin.partials.target-warning', ['row' => $row, 'live' => $live])</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 sm:px-5 py-10 text-center text-muted">Kesepakatan belum memiliki baris jadwal.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-caption text-muted">Terlaksana menunggu laporan Pertemuan dari tentor; tautan kurikulum menuju versi terbaru yang diunggah tentor.</p>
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
                    <p class="text-muted">Program ini belum pernah dipakai pada kesepakatan atau jadwal, jadi dapat dihapus permanen.</p>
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
</x-layouts.admin>
