@php
    $programBag = $errors->getBag('program');
@endphp
<x-layouts.admin title="Modul Siswa">
    <div class="flex flex-col gap-6">
        <x-admin.tabs label="Kategori Modul Siswa" :tabs="['daftar-modul' => 'Daftar modul', 'pemantauan-target' => 'Pemantauan target']" />

        {{-- Daftar modul --}}
        <section id="daftar-modul" data-tab-panel="daftar-modul" aria-label="Daftar modul" class="flex flex-col gap-6">
            @if ($programBag->any())
                <x-admin.alert type="danger">{{ $programBag->first() }}</x-admin.alert>
            @endif

            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <form method="GET" action="#daftar-modul" class="flex flex-col gap-3 md:flex-row md:items-end">
                    <x-admin.field label="Status" class="md:w-[240px]">
                        <select name="status" class="admin-control">
                            @foreach (['all' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif'] as $value => $label)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-admin.field>
                    <x-admin.button type="submit">Terapkan</x-admin.button>
                </form>
                <x-admin.button variant="primary" data-dialog-open="tambah-program" commandfor="tambah-program" command="show-modal">Tambah modul</x-admin.button>
            </div>

            <x-admin.table :heads="['Kode', 'Nama modul', 'Kelas', 'Pertemuan per semester', 'Dipakai', 'Status', '']">
                @forelse ($programs as $program)
                    <tr>
                        <x-admin.td label="Kode" strong class="tabular-nums whitespace-nowrap">{{ $program->code }}</x-admin.td>
                        <x-admin.td label="Nama modul">{{ $program->name }}</x-admin.td>
                        <x-admin.td label="Kelas" class="whitespace-nowrap">{{ $program->gradeLabel() }}</x-admin.td>
                        <x-admin.td label="Pertemuan per semester" class="tabular-nums">{{ $program->planned_meetings }}</x-admin.td>
                        <x-admin.td label="Dipakai" class="tabular-nums">{{ $program->usage_count }}×</x-admin.td>
                        <x-admin.td label="Status">
                            <x-admin.status :tone="$program->is_active ? 'success' : 'neutral'">{{ $program->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.status>
                        </x-admin.td>
                        <x-admin.td label="Aksi" actions>
                            <x-admin.button variant="link" data-dialog-open="ubah-program-{{ $program->id }}" commandfor="ubah-program-{{ $program->id }}" command="show-modal">Ubah</x-admin.button>

                            @if ($program->is_active)
                                <form method="POST" action="{{ route('admin.program.deactivate', $program) }}">
                                    @csrf
                                    <x-admin.button type="submit" variant="link-danger">Nonaktifkan</x-admin.button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.program.activate', $program) }}">
                                    @csrf
                                    <x-admin.button type="submit" variant="link">Aktifkan</x-admin.button>
                                </form>
                            @endif

                            {{-- Modul yang sudah dipakai hanya dapat dinonaktifkan (AC-AD-03.2). --}}
                            @if ($program->usage_count === 0)
                                <x-admin.button variant="link-danger" data-dialog-open="hapus-program-{{ $program->id }}" commandfor="hapus-program-{{ $program->id }}" command="show-modal">Hapus</x-admin.button>
                            @endif
                        </x-admin.td>
                    </tr>
                @empty
                    <tr><x-admin.td colspan="7" class="py-10 text-center text-muted">Belum ada modul.</x-admin.td></tr>
                @endforelse
            </x-admin.table>
        </section>

        {{-- Pemantauan target per kelompok × modul (AC-AD-03.4, 03.5). --}}
        <section id="pemantauan-target" data-tab-panel="pemantauan-target" aria-label="Pemantauan target" class="flex flex-col gap-6">
            <form method="GET" action="#pemantauan-target" class="flex flex-col gap-3 md:flex-row md:items-end">
                <input type="hidden" name="status" value="{{ $status }}">
                <x-admin.field label="Sekolah" class="md:min-w-0 md:flex-1">
                    <select name="sekolah" class="admin-control" @disabled($schools->isEmpty())>
                        @forelse ($schools as $option)
                            <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                        @empty
                            <option value="">Belum ada sekolah aktif</option>
                        @endforelse
                    </select>
                </x-admin.field>
                <div class="grid grid-cols-2 gap-3 md:contents">
                    <x-admin.field label="Tahun ajaran" class="md:w-[200px]">
                        <input name="tahun" value="{{ $year }}" placeholder="2026/2027" class="admin-control tabular-nums">
                    </x-admin.field>
                    <x-admin.field label="Semester" class="md:w-[180px]">
                        <select name="semester" class="admin-control">
                            @foreach ($semesters as $option)
                                <option value="{{ $option->value }}" @selected($semester === $option)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    </x-admin.field>
                </div>
                <x-admin.button type="submit">Tampilkan</x-admin.button>
            </form>

            @if ($school === null)
                <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">Belum ada sekolah aktif.</p>
            @elseif ($targets['agreement'] === null)
                <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">
                    Belum ada kesepakatan jadwal {{ $school->name }} untuk {{ $year }} · {{ $semester->label() }}.
                </p>
            @else
                {{-- Merah hanya untuk kekurangan nyata (jadwal Terbit); sebelum terbit kuning agar tidak menyesatkan. --}}
                @php($live = ($targets['schedule']['status'] ?? null) === 'published')
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 text-[14px]">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 font-semibold">
                        @if ($targets['schedule'] === null)
                            <x-admin.status tone="neutral">Jadwal belum disusun</x-admin.status>
                        @else
                            <x-admin.status :tone="$live ? 'neutral' : 'warning'" class="{{ $live ? 'text-ink' : '' }}">Jadwal {{ $targets['schedule']['status_label'] }}</x-admin.status>
                        @endif
                        @if ($targets['unmet_count'] > 0 && $live)
                            <x-admin.status tone="danger">{{ $targets['unmet_count'] }} Target Belum Terpenuhi</x-admin.status>
                        @elseif ($targets['unmet_count'] > 0)
                            <x-admin.status tone="warning">{{ $targets['unmet_count'] }} target belum tercapai · jadwal belum terbit</x-admin.status>
                        @else
                            <x-admin.status tone="success">Semua target terpenuhi</x-admin.status>
                        @endif
                    </div>
                    <x-admin.button variant="link" :href="route('admin.jadwal', ['sekolah' => $school->id, 'tahun' => $year, 'semester' => $semester->value])" class="!text-[14px]">Buka halaman Jadwal</x-admin.button>
                </div>

                <x-admin.table :heads="['Kelompok', 'Modul siswa', 'Target', 'Terbit', 'Terlaksana', 'Peringatan']">
                    @forelse ($targets['rows'] as $row)
                        <tr>
                            <x-admin.td label="Kelompok" strong class="whitespace-nowrap">{{ $row['group'] }}</x-admin.td>
                            <x-admin.td label="Modul siswa">{{ $row['program'] }} <span class="text-muted">· {{ $row['program_name'] }}</span>
                                @if ($c = $curricula->get($row['program_id']))<div><a class="font-medium text-royal hover:underline" href="{{ route('admin.program.kurikulum', $c->id) }}">Kurikulum v{{ $c->version }}</a></div>@endif</x-admin.td>
                            <x-admin.td label="Target" class="tabular-nums">{{ $row['target'] }}</x-admin.td>
                            <x-admin.td label="Terbit" class="tabular-nums">{{ $row['published'] }}</x-admin.td>
                            <x-admin.td label="Terlaksana" class="tabular-nums" title="Pertemuan dengan laporan Terlaksana dari tentor">{{ $row['completed'] }}</x-admin.td>
                            <x-admin.td label="Peringatan">@include('admin.partials.target-warning', ['row' => $row, 'live' => $live])</x-admin.td>
                        </tr>
                    @empty
                        <tr><x-admin.td colspan="6" class="py-10 text-center text-muted">Kesepakatan belum memiliki baris jadwal.</x-admin.td></tr>
                    @endforelse
                </x-admin.table>
                <p class="text-[13px] text-muted">Terlaksana menunggu laporan pertemuan dari tentor. Tautan kurikulum menuju versi terbaru yang diunggah tentor.</p>
            @endif
        </section>
    </div>

    {{-- Dialog ubah dan hapus modul. --}}
    @php($editProgramBag = $errors->getBag('editProgram'))
    @foreach ($programs as $program)
        <x-admin.dialog :id="'ubah-program-'.$program->id" :title="'Ubah modul '.$program->code">
            <form method="POST" action="{{ route('admin.program.update', $program) }}" class="flex flex-col gap-5" novalidate>
                @csrf
                @method('PATCH')
                <input type="hidden" name="_bag" value="editProgram">
                <div class="flex flex-col gap-4">
                    <x-admin.field label="Kode modul" :error="$editProgramBag->first('code')">
                        <input name="code" required maxlength="30" value="{{ $program->code }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <x-admin.field label="Nama modul" :error="$editProgramBag->first('name')">
                        <input name="name" required maxlength="150" value="{{ $program->name }}" class="admin-control">
                    </x-admin.field>
                    <x-admin.field label="Pertemuan per semester" :error="$editProgramBag->first('planned_meetings')">
                        <input name="planned_meetings" required inputmode="numeric" value="{{ $program->planned_meetings }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <div class="grid grid-cols-2 gap-3">
                        <x-admin.field label="Kelas minimum" :error="$editProgramBag->first('min_grade')">
                            <select name="min_grade" class="admin-control" required>
                                @for ($i = 1; $i <= 6; $i++)
                                    <option value="{{ $i }}" @selected($program->min_grade === $i)>Kelas {{ $i }}</option>
                                @endfor
                            </select>
                        </x-admin.field>
                        <x-admin.field label="Kelas maksimum">
                            <select name="max_grade" class="admin-control" required>
                                @for ($i = 1; $i <= 6; $i++)
                                    <option value="{{ $i }}" @selected($program->max_grade === $i)>Kelas {{ $i }}</option>
                                @endfor
                            </select>
                        </x-admin.field>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 max-md:grid max-md:grid-cols-2">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>

        @if ($program->usage_count === 0)
            <x-admin.dialog :id="'hapus-program-'.$program->id" :title="'Hapus modul '.$program->code.'?'">
                <form method="POST" action="{{ route('admin.program.destroy', $program) }}" class="flex flex-col gap-5">
                    @csrf
                    @method('DELETE')
                    <p class="text-[14px] leading-relaxed">Modul ini belum dipakai.</p>
                    <div class="flex items-center justify-end gap-3 max-md:grid max-md:grid-cols-2">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="danger">Hapus</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endif
    @endforeach

    <x-admin.dialog id="tambah-program" title="Tambah modul" :open-on-load="$programBag->any()">
        <form method="POST" action="{{ route('admin.program.store') }}" class="flex flex-col gap-5" novalidate>
            @csrf
            <input type="hidden" name="_bag" value="program">
            <div class="flex flex-col gap-4">
                <x-admin.field label="Kode modul" :error="$programBag->first('code')">
                    <input name="code" required maxlength="30" placeholder="Contoh: MS-7" value="{{ $programBag->any() ? old('code') : '' }}" class="admin-control tabular-nums">
                </x-admin.field>
                <x-admin.field label="Nama modul" :error="$programBag->first('name')">
                    <input name="name" required maxlength="150" placeholder="Contoh: Modul Siswa Kelas 6 Lanjutan" value="{{ $programBag->any() ? old('name') : '' }}" class="admin-control">
                </x-admin.field>
                <x-admin.field label="Pertemuan per semester" :error="$programBag->first('planned_meetings')">
                    <input name="planned_meetings" required inputmode="numeric" placeholder="16" value="{{ $programBag->any() ? old('planned_meetings') : '16' }}" class="admin-control tabular-nums">
                </x-admin.field>
                <div class="grid grid-cols-2 gap-3">
                    <x-admin.field label="Kelas minimum" :error="$programBag->first('min_grade')">
                        <select name="min_grade" class="admin-control" required>
                            @for ($i = 1; $i <= 6; $i++)
                                <option value="{{ $i }}" @selected($programBag->any() ? (int) old('min_grade') === $i : $i === 1)>Kelas {{ $i }}</option>
                            @endfor
                        </select>
                    </x-admin.field>
                    <x-admin.field label="Kelas maksimum" :error="$programBag->first('max_grade')">
                        <select name="max_grade" class="admin-control" required>
                            @for ($i = 1; $i <= 6; $i++)
                                <option value="{{ $i }}" @selected($programBag->any() ? (int) old('max_grade') === $i : $i === 1)>Kelas {{ $i }}</option>
                            @endfor
                        </select>
                    </x-admin.field>
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 max-md:grid max-md:grid-cols-2">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
</x-layouts.admin>
