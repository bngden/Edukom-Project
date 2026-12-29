@php
    use App\Domain\Grouping\GroupDivisions;

    $divisionBag = $errors->getBag('division');
    $basicsBag = $errors->getBag('basics');
    $draftBag = $errors->getBag('draft');
    $finalizeBag = $errors->getBag('finalize');
    $membershipBag = $errors->getBag('membership');
    $renameBag = $errors->getBag('rename');
    $planBag = $errors->getBag('plan');
    $result = $plan?->result;
    $inputs = $plan?->inputs;
@endphp
<x-layouts.admin title="Kelompok">
    <div class="flex flex-col gap-6">
        <form method="GET" class="grid grid-cols-2 gap-3 md:flex md:items-end">
            <x-admin.field label="Sekolah" class="col-span-2 md:w-[320px]">
                <select name="sekolah" class="admin-control" onchange="this.form.submit()" @disabled($schools->isEmpty())>
                    @forelse ($schools as $option)
                        <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                    @empty
                        <option value="">Belum ada sekolah aktif</option>
                    @endforelse
                </select>
            </x-admin.field>
            <x-admin.field label="Tahun ajaran" class="md:w-[180px]">
                <input name="tahun" value="{{ $year }}" placeholder="2026/2027" class="admin-control" onchange="this.form.submit()">
            </x-admin.field>
            <x-admin.field label="Semester" class="md:w-[180px]">
                <select name="semester" class="admin-control" onchange="this.form.submit()">
                    @foreach ($semesters as $option)
                        <option value="{{ $option->value }}" @selected($semester === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <noscript><x-admin.button type="submit">Tampilkan</x-admin.button></noscript>
        </form>

        @if ($school === null)
            <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">
                Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a> terlebih dahulu.
            </p>
        @else
            {{-- Daftar pembagian per cakupan --}}
            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between md:border-b md:border-line">
                <nav aria-label="Pembagian kelompok" class="flex items-center gap-6 overflow-x-auto border-b border-line md:border-b-0">
                    @foreach ($divisions as $item)
                        <a href="{{ route('admin.kelompok', [...$query, 'pembagian' => $item->id]) }}"
                           @if ($division?->id === $item->id) aria-current="page" @endif
                           @class([
                               'inline-flex min-h-[44px] shrink-0 items-center whitespace-nowrap border-b-2 text-[14px] font-medium',
                               'border-royal font-semibold text-royal' => $division?->id === $item->id,
                               'border-transparent text-muted hover:text-ink' => $division?->id !== $item->id,
                           ])>{{ $item->scopeLabel() }}, {{ $item->status->label() }}</a>
                    @endforeach
                </nav>
                <div class="pb-2 max-md:[&>*]:w-full">
                    <x-admin.button variant="primary" data-dialog-open="tambah-pembagian" commandfor="tambah-pembagian" command="show-modal" :disabled="$freeClasses->isEmpty()">Bagi kelompok</x-admin.button>
                </div>
            </div>

            @if ($division === null)
                <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">
                    @if ($freeClasses->isEmpty())
                        Belum ada kelas pada {{ $year }}. Tambahkan kelas di <a href="{{ route('admin.peserta-kelas', ['sekolah' => $school->id, 'tahun' => $year, 'tab' => 'kelas']) }}" class="link">Peserta &amp; Kelas</a>.
                    @else
                        Belum ada pembagian kelompok untuk {{ $year }}. Pilih <strong>Bagi kelompok</strong> untuk mulai.
                    @endif
                </p>
            @else
                @php
                    $groups = $division->groups;
                    $final = $division->isFinal();
                    $problems = GroupDivisions::problemMessages($check);
                    $countBy = collect($check['groups'])->keyBy('id');
                @endphp

                <div class="grid items-start gap-6 xl:grid-cols-[340px_minmax(0,1fr)]">
                    {{-- Data dasar --}}
                    <x-admin.card title="Data dasar" id="data-dasar">
                        <form method="POST" action="{{ route('admin.kelompok.update', [$school, $division]) }}" class="flex flex-col gap-4" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_bag" value="basics">
                            @foreach ([
                                'laptops_per_group' => $schoolComputers ? 'Komputer sekolah per kelompok' : 'Laptop per kelompok',
                                'students_per_laptop' => 'Siswa per laptop',
                                'max_members' => 'Batas peserta per kelompok',
                            ] as $field => $label)
                                <x-admin.field :label="$label" :error="$basicsBag->has($field) ? $basicsBag->first($field) : null">
                                    <input type="number" min="1" name="{{ $field }}" required value="{{ $basicsBag->any() ? old($field) : $division->{$field} }}" class="admin-control tabular-nums" @disabled($final)>
                                </x-admin.field>
                            @endforeach
                            <dl class="flex flex-col divide-y divide-line border-y border-line text-[14px]">
                                <div class="flex items-center justify-between py-3"><dt class="text-muted">Kapasitas</dt><dd class="font-semibold tabular-nums">{{ $check['capacity'] }} siswa</dd></div>
                                <div class="flex items-center justify-between py-3"><dt class="text-muted">Siswa tervalidasi</dt><dd class="font-semibold tabular-nums">{{ $check['students'] }}</dd></div>
                                <div class="flex items-center justify-between py-3"><dt class="text-muted">Minimal kelompok</dt><dd class="font-semibold tabular-nums">{{ $check['minimum_groups'] }}</dd></div>
                            </dl>
                            @unless ($final)
                                <label class="flex min-h-[44px] items-center gap-2.5 text-[14px]">
                                    <input type="checkbox" name="repropose" value="1" class="size-4 rounded text-royal">
                                    Hitung ulang usulan kelompok
                                </label>
                                <x-admin.button type="submit" class="w-full">Simpan data dasar</x-admin.button>
                            @endunless
                        </form>
                    </x-admin.card>

                    {{-- Penempatan anggota --}}
                    <section aria-labelledby="penempatan" class="flex min-w-0 flex-col gap-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 id="penempatan" class="text-[16px] font-semibold">Penempatan</h2>
                            <x-admin.status :tone="$division->status->tone()">{{ $division->status->label() }}</x-admin.status>
                            @if ($final)
                                <span class="text-[13px] text-muted">Berlaku sejak {{ \App\Support\Format::date($division->finalized_on, short: true) }} · tampilan per hari ini</span>
                            @endif
                        </div>

                        <ul class="grid divide-x divide-line overflow-hidden rounded-card border border-line bg-white" style="grid-template-columns: repeat({{ max(1, min($groups->count(), 2)) }}, minmax(0, 1fr))">
                            @foreach ($groups as $group)
                                @php
                                    $members = $countBy[$group->id]['members'] ?? 0;
                                    $over = in_array($group->id, $check['over_capacity'], true);
                                @endphp
                                <li @class(['flex items-center justify-between gap-3 px-5 py-3.5', 'border-t border-line' => $loop->index >= 2])>
                                    <div class="min-w-0">
                                        <p class="font-semibold">{{ $group->label() }}</p>
                                        <p @class(['text-[13px] tabular-nums', 'text-danger' => $over, 'text-muted' => ! $over])>{{ $members }} dari {{ $check['capacity'] }} siswa @if ($over)(melebihi kapasitas)@endif</p>
                                    </div>
                                    <x-admin.button variant="link" data-dialog-open="ganti-nama-{{ $group->id }}" commandfor="ganti-nama-{{ $group->id }}" command="show-modal">Ubah nama</x-admin.button>
                                </li>
                            @endforeach
                        </ul>

                        @if ($problems !== [])
                            <x-admin.alert type="warning" role="status">{{ implode(' ', $problems) }}</x-admin.alert>
                        @endif
                        @if ($finalizeBag->any())<x-admin.alert>{{ $finalizeBag->first('status') ?: $finalizeBag->first('general') ?: $finalizeBag->first('effective_from') }}</x-admin.alert>@endif
                        @if ($draftBag->any())<x-admin.alert>{{ $draftBag->first('placements') ?: $draftBag->first('general') }}</x-admin.alert>@endif

                        @if ($students->isEmpty())
                            <p class="rounded-card border border-line bg-white px-5 py-6 text-muted">Belum ada siswa tervalidasi pada kelas dalam cakupan.</p>
                        @elseif ($final)
                            {{-- Final: baca saja; perubahan lewat dialog bertanggal berlaku (AC-ADM-04.7). --}}
                            <x-admin.table :heads="['Siswa', 'Kelas', 'Kelompok']">
                                @foreach ($students as $student)
                                    <tr>
                                        <x-admin.td label="Siswa" lead>{{ $student['name'] }}</x-admin.td>
                                        <x-admin.td label="Kelas" class="text-muted">{{ $student['class'] }}</x-admin.td>
                                        <x-admin.td label="Kelompok">
                                            @if ($student['group_ids'] === [])
                                                <x-admin.status tone="warning">Belum Ditempatkan</x-admin.status>
                                            @else
                                                {{ $groups->whereIn('id', $student['group_ids'])->pluck('name')->join(', ') }}
                                            @endif
                                        </x-admin.td>
                                    </tr>
                                @endforeach
                            </x-admin.table>
                            <div class="flex justify-end max-md:[&>*]:w-full">
                                <x-admin.button data-dialog-open="ubah-anggota" commandfor="ubah-anggota" command="show-modal">Ubah keanggotaan</x-admin.button>
                            </div>
                        @else
                            {{-- Draf: satu pilihan kelompok per siswa (pengganti seret-dan-lepas di desain). --}}
                            <form method="POST" action="{{ route('admin.kelompok.draft', [$school, $division]) }}" class="flex flex-col gap-4" novalidate>
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_bag" value="draft">
                                <x-admin.table :heads="['Siswa', 'Kelas', 'Kelompok']">
                                    @foreach ($students as $student)
                                        <tr>
                                            <x-admin.td label="Siswa" lead>{{ $student['name'] }}</x-admin.td>
                                            <x-admin.td label="Kelas" class="text-muted">{{ $student['class'] }}</x-admin.td>
                                            <x-admin.td label="Kelompok" class="md:w-[220px]">
                                                <select name="placement[{{ $student['id'] }}]" class="admin-control" aria-label="Kelompok {{ $student['name'] }}">
                                                    <option value="">Belum Ditempatkan</option>
                                                    @foreach ($groups as $group)
                                                        <option value="{{ $group->id }}" @selected(in_array($group->id, $student['group_ids'], true))>{{ $group->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </x-admin.td>
                                        </tr>
                                    @endforeach
                                </x-admin.table>
                                <div class="flex flex-col gap-2 md:flex-row md:justify-end">
                                    <x-admin.button type="submit">Simpan Draf</x-admin.button>
                                    <x-admin.button variant="primary" data-dialog-open="tetapkan-final" commandfor="tetapkan-final" command="show-modal" :disabled="$problems !== []"
                                            :title="$problems !== [] ? 'Selesaikan dulu: '.implode(' ', $problems) : null">Tetapkan Final</x-admin.button>
                                </div>
                            </form>
                        @endif
                    </section>
                </div>

                {{-- Dialog: tetapkan Final --}}
                <x-admin.dialog id="tetapkan-final" title="Tetapkan Final" :width="440" :open-on-load="$finalizeBag->has('effective_from')">
                    <form method="POST" action="{{ route('admin.kelompok.finalize', [$school, $division]) }}" class="flex flex-col gap-5" novalidate>
                        @csrf
                        <input type="hidden" name="_bag" value="finalize">
                        <p class="text-[14px]">Setelah final, anggota hanya berubah lewat Ubah keanggotaan.</p>
                        <x-admin.field label="Keanggotaan berlaku sejak" :error="$finalizeBag->has('effective_from') ? $finalizeBag->first('effective_from') : null">
                            <input type="date" name="effective_from" required value="{{ old('effective_from', today()->toDateString()) }}" class="admin-control">
                        </x-admin.field>
                        <div class="flex justify-end gap-2 max-md:flex-col-reverse max-md:[&>*]:w-full">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="primary">Tetapkan Final</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>

                {{-- Dialog: ubah keanggotaan (Final) --}}
                @if ($final)
                    <x-admin.dialog id="ubah-anggota" title="Ubah keanggotaan" :open-on-load="$membershipBag->any()">
                        <form method="POST" action="{{ route('admin.kelompok.membership', [$school, $division]) }}" class="flex flex-col gap-5" novalidate>
                            @csrf
                            <input type="hidden" name="_bag" value="membership">
                            @if ($membershipBag->has('general'))<x-admin.alert>{{ $membershipBag->first('general') }}</x-admin.alert>@endif
                            <x-admin.field label="Siswa" :error="$membershipBag->has('student_id') ? $membershipBag->first('student_id') : null">
                                <select name="student_id" class="admin-control" required>
                                    @foreach ($students as $student)
                                        <option value="{{ $student['id'] }}" @selected((int) old('student_id') === $student['id'])>{{ $student['name'] }} ({{ $student['class'] }})</option>
                                    @endforeach
                                </select>
                            </x-admin.field>
                            <x-admin.field label="Kelompok tujuan">
                                <select name="learning_group_id" class="admin-control">
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}" @selected((int) old('learning_group_id') === $group->id)>{{ $group->label() }}</option>
                                    @endforeach
                                    <option value="" @selected($membershipBag->any() && old('learning_group_id') === null)>Keluarkan dari kelompok</option>
                                </select>
                            </x-admin.field>
                            <x-admin.field label="Tanggal berlaku" :error="$membershipBag->has('effective_from') ? $membershipBag->first('effective_from') : null">
                                <input type="date" name="effective_from" required value="{{ $membershipBag->any() ? old('effective_from') : today()->toDateString() }}" class="admin-control">
                            </x-admin.field>
                            <x-admin.field label="Alasan" :error="$membershipBag->has('reason') ? $membershipBag->first('reason') : null">
                                <input name="reason" required maxlength="255" value="{{ $membershipBag->any() ? old('reason') : '' }}" class="admin-control">
                            </x-admin.field>
                            <div class="flex justify-end gap-2 max-md:flex-col-reverse max-md:[&>*]:w-full">
                                <x-admin.button data-dialog-close>Batal</x-admin.button>
                                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                            </div>
                        </form>
                    </x-admin.dialog>
                @endif

                {{-- Dialog: ubah nama kelompok --}}
                @foreach ($groups as $group)
                    <x-admin.dialog :id="'ganti-nama-'.$group->id" title="Ubah nama kelompok" :width="400" :open-on-load="$renameBag->any() && (int) old('group_id') === $group->id">
                        <form method="POST" action="{{ route('admin.kelompok.rename', [$school, $division, $group]) }}" class="flex flex-col gap-5" novalidate>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_bag" value="rename">
                            <input type="hidden" name="group_id" value="{{ $group->id }}">
                            <x-admin.field label="Nama" :error="$renameBag->any() && (int) old('group_id') === $group->id ? ($renameBag->first('name') ?: $renameBag->first('general')) : null">
                                <input name="name" required maxlength="50" value="{{ $renameBag->any() && (int) old('group_id') === $group->id ? old('name') : $group->name }}" class="admin-control">
                            </x-admin.field>
                            <div class="flex justify-end gap-2 max-md:flex-col-reverse max-md:[&>*]:w-full">
                                <x-admin.button data-dialog-close>Batal</x-admin.button>
                                <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                            </div>
                        </form>
                    </x-admin.dialog>
                @endforeach
            @endif

            {{-- Rencana sesi (AC-ADM-04.9–04.11) --}}
            <section id="rencana-sesi" aria-labelledby="judul-rencana" class="flex flex-col gap-4">
                <h2 id="judul-rencana" class="text-[16px] font-semibold">Rencana sesi, {{ $year }} {{ $semester->label() }}</h2>

                <div class="grid items-start gap-6 xl:grid-cols-[340px_minmax(0,1fr)]">
                    <form method="POST" action="{{ route('admin.kelompok.plan', $school) }}" class="flex flex-col gap-4 rounded-card border border-line bg-white p-5" novalidate>
                        @csrf
                        <input type="hidden" name="_bag" value="plan">
                        <input type="hidden" name="academic_year" value="{{ $year }}">
                        <input type="hidden" name="semester" value="{{ $semester->value }}">
                        @if ($planBag->has('general'))<x-admin.alert>{{ $planBag->first('general') }}</x-admin.alert>@endif
                        <x-admin.field label="Tentor tersedia per hari" :error="$planBag->has('tutors_per_day') ? $planBag->first('tutors_per_day') : null">
                            <input type="number" min="0" name="tutors_per_day" readonly value="{{ $autoTutors }}" class="admin-control bg-quiet tabular-nums">
                        </x-admin.field>
                        <fieldset class="flex flex-col gap-1">
                            <legend class="mb-1 text-[13px] font-medium">Tentor per sesi</legend>
                            <div class="flex gap-6">
                                @foreach ([1, 2] as $t)
                                    <label class="flex min-h-[44px] items-center gap-2"><input type="radio" name="tutors_per_session" value="{{ $t }}" @checked((int) ($planBag->any() ? old('tutors_per_session') : ($inputs['tutors_per_session'] ?? 1)) === $t) class="size-4 text-royal">{{ $t }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                        @unless ($schoolComputers)
                            <x-admin.field label="Laptop Edukom layak pakai" :error="$planBag->has('laptops_available') ? $planBag->first('laptops_available') : null">
                                <input type="number" min="0" name="laptops_available" readonly value="{{ $autoLaptops }}" class="admin-control bg-quiet tabular-nums">
                            </x-admin.field>
                        @else
                            <p class="text-[13px] text-muted">Sekolah memakai komputer sendiri: kelompok bersamaan hanya dibatasi tentor.</p>
                        @endunless
                        <x-admin.button type="submit" variant="primary" class="w-full">Hitung usulan</x-admin.button>
                    </form>

                    <div class="flex flex-col gap-3">
                        @if ($result === null)
                            <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">Belum ada rencana sesi untuk semester ini.</p>
                        @else
                            <ul class="grid divide-y divide-line rounded-card border border-line bg-white md:grid-cols-3 md:divide-x md:divide-y-0">
                                <li class="flex items-center justify-between gap-1 px-5 py-4 md:flex-col md:items-start md:justify-start">
                                    <span class="text-[13px] text-muted">Jumlah kelompok</span>
                                    <span class="text-[28px] leading-9 font-semibold tabular-nums">{{ $result['groups'] }}</span>
                                    <span class="text-[13px] text-muted max-md:hidden">{{ $result['parallel'] }} kelompok belajar bersamaan</span>
                                </li>
                                <li class="flex items-center justify-between gap-1 px-5 py-4 md:flex-col md:items-start md:justify-start">
                                    <span class="text-[13px] text-muted">Usulan sesi per pekan</span>
                                    <span class="text-[28px] leading-9 font-semibold tabular-nums">{{ $result['sessions'] ?? '—' }}</span>
                                    <span class="text-[13px] text-muted max-md:hidden">{{ $result['max_sessions_per_day'] ? 'maks '.$result['max_sessions_per_day'].'/hari' : '' }}</span>
                                </li>
                                <li class="flex items-center justify-between gap-1 px-5 py-4 md:flex-col md:items-start md:justify-start">
                                    <span class="text-[13px] text-muted">Hari pelaksanaan</span>
                                    <span class="text-[28px] leading-9 font-semibold tabular-nums">{{ $result['days'] ?? '—' }}</span>
                                    <span class="text-[13px] text-muted max-md:hidden">{{ collect($result['weekdays'])->pluck('label')->join(', ') ?: '—' }}</span>
                                </li>
                            </ul>
                            <p class="text-[13px] text-muted tabular-nums">
                                {{ $result['parallel'] }} kelompok belajar bersamaan · Kebutuhan laptop kelompok terbesar {{ $result['laptop_need_largest'] }} · sisa tentor {{ $result['spare_tutors'] }} ·
                                durasi sesi {{ $inputs['session_minutes'] }} menit · dihitung {{ \App\Support\Format::date($plan->created_at, short: true) }}
                            </p>
                            @foreach ($result['shortages'] as $shortage)
                                <x-admin.alert type="warning">{{ $shortage }}</x-admin.alert>
                            @endforeach
                        @endif
                    </div>
                </div>
            </section>

            {{-- Dialog: buat pembagian --}}
            <x-admin.dialog id="tambah-pembagian" title="Bagi kelompok" :open-on-load="$divisionBag->any()">
                <form method="POST" action="{{ route('admin.kelompok.store', $school) }}" class="flex flex-col gap-5" novalidate>
                    @csrf
                    <input type="hidden" name="_bag" value="division">
                    <input type="hidden" name="academic_year" value="{{ $year }}">
                    @if ($divisionBag->has('general'))<x-admin.alert>{{ $divisionBag->first('general') }}</x-admin.alert>@endif
                    <fieldset class="flex flex-col gap-1">
                        <legend class="mb-1 text-[13px] font-medium">Kelas</legend>
                        @foreach ($freeClasses as $class)
                            <label class="flex min-h-[44px] items-center gap-2.5 text-[14px]">
                                <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, array_map('intval', (array) old('class_ids', [])), true)) class="size-4 rounded text-royal">
                                Kelas {{ $class->name }}, <span class="tabular-nums">{{ $class->enrollments_count }} siswa</span>
                            </label>
                        @endforeach
                        @if ($e = $divisionBag->first('class_ids') ?: $divisionBag->first('class_ids.*'))<span class="text-[13px] text-danger">{{ $e }}</span>@endif
                    </fieldset>
                    @foreach (['laptops_per_group' => $schoolComputers ? 'Komputer per kelompok' : 'Laptop per kelompok', 'students_per_laptop' => 'Siswa per laptop', 'max_members' => 'Batas peserta'] as $field => $label)
                        <x-admin.field :label="$label" :error="$divisionBag->has($field) ? $divisionBag->first($field) : null">
                            <input type="number" min="1" name="{{ $field }}" required value="{{ $divisionBag->any() ? old($field) : '' }}" class="admin-control tabular-nums">
                        </x-admin.field>
                    @endforeach
                    <div class="flex justify-end gap-2 max-md:flex-col-reverse max-md:[&>*]:w-full">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Buat usulan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endif
    </div>
</x-layouts.admin>
