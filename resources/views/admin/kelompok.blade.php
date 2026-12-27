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
    <p class="text-muted">Bagi siswa ke dalam kelompok belajar berdasarkan rasio perangkat, lalu hitung rencana sesi dan hari pelaksanaan.</p>

    <form method="GET" class="mt-5 flex flex-wrap items-end gap-3">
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
            <span class="font-medium">Semester (rencana sesi)</span>
            <select name="semester" class="field" onchange="this.form.submit()">
                @foreach ($semesters as $option)
                    <option value="{{ $option->value }}" @selected($semester === $option)>{{ $option->label() }}</option>
                @endforeach
            </select>
        </label>
        <noscript><button type="submit" class="btn btn-secondary">Tampilkan</button></noscript>
    </form>

    @if ($school === null)
        <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">
            Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a> terlebih dahulu.
        </p>
    @else
        {{-- Daftar pembagian per cakupan --}}
        <div class="mt-6 flex flex-wrap items-end justify-between gap-4 border-b border-line">
            <nav aria-label="Pembagian kelompok" class="flex flex-wrap gap-1">
                @foreach ($divisions as $item)
                    <a href="{{ route('admin.kelompok', [...$query, 'pembagian' => $item->id]) }}"
                       @if ($division?->id === $item->id) aria-current="page" @endif
                       @class([
                           'rounded-t-control px-4 py-2.5 font-medium transition-colors',
                           'border-b-2 border-royal text-royal' => $division?->id === $item->id,
                           'text-muted hover:text-ink' => $division?->id !== $item->id,
                       ])>{{ $item->scopeLabel() }} <span class="text-caption">· {{ $item->status->label() }}</span></a>
                @endforeach
            </nav>
            <div class="pb-2">
                <button type="button" data-dialog-open="tambah-pembagian" commandfor="tambah-pembagian" command="show-modal" class="btn btn-primary" @disabled($freeClasses->isEmpty())>
                    <x-icon name="add" class="size-[18px]" />Bagi kelompok
                </button>
            </div>
        </div>

        @if ($division === null)
            <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">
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

            <div class="mt-6 grid gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
                {{-- Data dasar --}}
                <section aria-labelledby="data-dasar" class="rounded-card border border-line p-5">
                    <h2 id="data-dasar" class="font-semibold">Data dasar</h2>
                    <p class="text-caption text-muted">{{ $division->scopeLabel() }} · {{ $division->academic_year }}</p>

                    <form method="POST" action="{{ route('admin.kelompok.update', [$school, $division]) }}" class="mt-4 flex flex-col gap-4" novalidate>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_bag" value="basics">
                        @foreach ([
                            'laptops_per_group' => [$schoolComputers ? 'Komputer sekolah per kelompok' : 'Laptop per kelompok', 'Maks. unit per sesi'],
                            'students_per_laptop' => ['Siswa per laptop', '1 = satu siswa satu laptop'],
                            'max_members' => ['Batas peserta per kelompok', 'Diisi Admin; kapasitas dihitung dari ketiganya'],
                        ] as $field => [$label, $hint])
                            <label class="flex flex-col gap-1.5">
                                <span class="font-medium">{{ $label }}</span>
                                <input type="number" min="1" name="{{ $field }}" required value="{{ $basicsBag->any() ? old($field) : $division->{$field} }}" class="field" @disabled($final)>
                                <span class="text-caption text-muted">{{ $hint }}</span>
                                @if ($basicsBag->has($field))<span class="text-caption text-danger">{{ $basicsBag->first($field) }}</span>@endif
                            </label>
                        @endforeach
                        <p class="rounded-control bg-quiet px-3.5 py-2.5 text-caption">
                            Kapasitas C = min({{ $division->laptops_per_group }} × {{ $division->students_per_laptop }}, {{ $division->max_members }}) = <strong>{{ $check['capacity'] }}</strong> siswa ·
                            {{ $check['students'] }} siswa tervalidasi → minimal <strong>{{ $check['minimum_groups'] }}</strong> kelompok
                        </p>
                        @unless ($final)
                            <label class="flex items-start gap-2.5 text-caption">
                                <input type="checkbox" name="repropose" value="1" class="mt-0.5 size-4 rounded text-royal">
                                Hitung ulang usulan kelompok (penempatan saat ini diganti)
                            </label>
                            <button type="submit" class="btn btn-secondary">Simpan data dasar</button>
                        @endunless
                    </form>
                </section>

                {{-- Penempatan anggota --}}
                <section aria-labelledby="penempatan" class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 id="penempatan" class="font-semibold">Penempatan</h2>
                        <x-chip :tone="$division->status->tone()">{{ $division->status->label() }}</x-chip>
                        @if ($final)
                            <span class="text-caption text-muted">Berlaku sejak {{ \App\Support\Format::date($division->finalized_on, short: true) }} · tampilan per hari ini</span>
                        @endif
                    </div>

                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($groups as $group)
                            @php
                                $members = $countBy[$group->id]['members'] ?? 0;
                                $over = in_array($group->id, $check['over_capacity'], true);
                            @endphp
                            <li @class(['rounded-control border px-3 py-1.5 text-caption', 'border-danger bg-danger-bg text-danger' => $over, 'border-line' => ! $over])>
                                <span class="font-medium">{{ $group->name }}</span> · {{ $members }}/{{ $check['capacity'] }}@if ($over) (melebihi kapasitas)@endif
                                <button type="button" data-dialog-open="ganti-nama-{{ $group->id }}" commandfor="ganti-nama-{{ $group->id }}" command="show-modal" class="link ml-1">ubah nama</button>
                            </li>
                        @endforeach
                    </ul>

                    @if ($problems !== [])
                        <p role="status" class="mt-3 rounded-control bg-warning-bg px-3.5 py-2.5 text-caption font-medium text-warning">{{ implode(' ', $problems) }}</p>
                    @endif
                    @if ($finalizeBag->any())<div class="mt-3"><x-admin.alert>{{ $finalizeBag->first('status') ?: $finalizeBag->first('general') ?: $finalizeBag->first('effective_from') }}</x-admin.alert></div>@endif
                    @if ($draftBag->any())<div class="mt-3"><x-admin.alert>{{ $draftBag->first('placements') ?: $draftBag->first('general') }}</x-admin.alert></div>@endif

                    @if ($students->isEmpty())
                        <p class="mt-4 rounded-card border border-line px-5 py-6 text-muted">Belum ada siswa tervalidasi pada kelas dalam cakupan.</p>
                    @elseif ($final)
                        {{-- Final: baca saja; perubahan lewat dialog bertanggal berlaku (AC-ADM-04.7). --}}
                        <div class="mt-4 overflow-hidden rounded-card border border-line">
                            <table class="w-full">
                                <thead class="bg-quiet text-left text-caption text-muted">
                                    <tr><th class="px-4 py-2.5 font-semibold">Siswa</th><th class="px-4 py-2.5 font-semibold">Kelas</th><th class="px-4 py-2.5 font-semibold">Kelompok</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($students as $student)
                                        <tr>
                                            <td class="px-4 py-2">{{ $student['name'] }}</td>
                                            <td class="px-4 py-2 text-muted">{{ $student['class'] }}</td>
                                            <td class="px-4 py-2">
                                                @if ($student['group_ids'] === [])
                                                    <span class="font-medium text-warning">Belum Ditempatkan</span>
                                                @else
                                                    {{ $groups->whereIn('id', $student['group_ids'])->pluck('name')->join(', ') }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4 flex justify-end">
                            <button type="button" data-dialog-open="ubah-anggota" commandfor="ubah-anggota" command="show-modal" class="btn btn-secondary">Ubah keanggotaan</button>
                        </div>
                    @else
                        {{-- Draf: satu pilihan kelompok per siswa (pengganti seret-dan-lepas di desain). --}}
                        <form method="POST" action="{{ route('admin.kelompok.draft', [$school, $division]) }}" novalidate>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_bag" value="draft">
                            <div class="mt-4 overflow-hidden rounded-card border border-line">
                                <table class="w-full">
                                    <thead class="bg-quiet text-left text-caption text-muted">
                                        <tr><th class="px-4 py-2.5 font-semibold">Siswa</th><th class="px-4 py-2.5 font-semibold">Kelas</th><th class="px-4 py-2.5 font-semibold">Kelompok</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($students as $student)
                                            <tr @class(['bg-warning-bg' => $student['group_ids'] === []])>
                                                <td class="px-4 py-2">{{ $student['name'] }}</td>
                                                <td class="px-4 py-2 text-muted">{{ $student['class'] }}</td>
                                                <td class="px-4 py-2">
                                                    <select name="placement[{{ $student['id'] }}]" class="field h-9" aria-label="Kelompok {{ $student['name'] }}">
                                                        <option value="">Belum Ditempatkan</option>
                                                        @foreach ($groups as $group)
                                                            <option value="{{ $group->id }}" @selected(in_array($group->id, $student['group_ids'], true))>{{ $group->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                                <button type="submit" class="btn btn-secondary">Simpan Draf</button>
                                <button type="button" data-dialog-open="tetapkan-final" commandfor="tetapkan-final" command="show-modal" class="btn btn-primary" @disabled($problems !== [])
                                        @if ($problems !== []) title="Selesaikan dulu: {{ implode(' ', $problems) }}" @endif>Tetapkan Final</button>
                            </div>
                        </form>
                    @endif
                </section>
            </div>

            {{-- Dialog: tetapkan Final --}}
            <dialog id="tetapkan-final" aria-labelledby="judul-final" @if ($finalizeBag->has('effective_from')) data-open-on-load @endif
                    class="m-auto w-[min(440px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                <form method="POST" action="{{ route('admin.kelompok.finalize', [$school, $division]) }}" class="flex flex-col gap-5 p-6" novalidate>
                    @csrf
                    <input type="hidden" name="_bag" value="finalize">
                    <h2 id="judul-final" class="text-[18px] leading-[26px] font-semibold">Tetapkan Final</h2>
                    <p class="text-muted">Simpan Draf terlebih dahulu bila ada perubahan. Setelah Final, anggota hanya berubah lewat perubahan keanggotaan bertanggal berlaku.</p>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Keanggotaan berlaku sejak</span>
                        <input type="date" name="effective_from" required value="{{ old('effective_from', today()->toDateString()) }}" class="field">
                        @if ($finalizeBag->has('effective_from'))<span class="text-caption text-danger">{{ $finalizeBag->first('effective_from') }}</span>@endif
                    </label>
                    <div class="flex justify-end gap-2">
                        <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Tetapkan Final</button>
                    </div>
                </form>
            </dialog>

            {{-- Dialog: ubah keanggotaan (Final) --}}
            @if ($final)
                <dialog id="ubah-anggota" aria-labelledby="judul-anggota" @if ($membershipBag->any()) data-open-on-load @endif
                        class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                    <form method="POST" action="{{ route('admin.kelompok.membership', [$school, $division]) }}" class="flex flex-col gap-5 p-6" novalidate>
                        @csrf
                        <input type="hidden" name="_bag" value="membership">
                        <h2 id="judul-anggota" class="text-[18px] leading-[26px] font-semibold">Ubah keanggotaan</h2>
                        @if ($membershipBag->has('general'))<x-admin.alert>{{ $membershipBag->first('general') }}</x-admin.alert>@endif
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Siswa</span>
                            <select name="student_id" class="field" required>
                                @foreach ($students as $student)
                                    <option value="{{ $student['id'] }}" @selected((int) old('student_id') === $student['id'])>{{ $student['name'] }} ({{ $student['class'] }})</option>
                                @endforeach
                            </select>
                            @if ($membershipBag->has('student_id'))<span class="text-caption text-danger">{{ $membershipBag->first('student_id') }}</span>@endif
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Kelompok tujuan</span>
                            <select name="learning_group_id" class="field">
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}" @selected((int) old('learning_group_id') === $group->id)>{{ $group->name }}</option>
                                @endforeach
                                <option value="" @selected($membershipBag->any() && old('learning_group_id') === null)>Keluarkan dari kelompok</option>
                            </select>
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Tanggal berlaku</span>
                            <input type="date" name="effective_from" required value="{{ $membershipBag->any() ? old('effective_from') : today()->toDateString() }}" class="field">
                            <span class="text-caption text-muted">Boleh mundur; Pertemuan sebelum tanggal ini tetap memakai keanggotaan lama.</span>
                            @if ($membershipBag->has('effective_from'))<span class="text-caption text-danger">{{ $membershipBag->first('effective_from') }}</span>@endif
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Alasan</span>
                            <input name="reason" required maxlength="255" value="{{ $membershipBag->any() ? old('reason') : '' }}" class="field">
                            @if ($membershipBag->has('reason'))<span class="text-caption text-danger">{{ $membershipBag->first('reason') }}</span>@endif
                        </label>
                        <div class="flex justify-end gap-2">
                            <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </dialog>
            @endif

            {{-- Dialog: ubah nama kelompok --}}
            @foreach ($groups as $group)
                <dialog id="ganti-nama-{{ $group->id }}" aria-labelledby="judul-nama-{{ $group->id }}"
                        @if ($renameBag->any() && (int) old('group_id') === $group->id) data-open-on-load @endif
                        class="m-auto w-[min(400px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                    <form method="POST" action="{{ route('admin.kelompok.rename', [$school, $division, $group]) }}" class="flex flex-col gap-5 p-6" novalidate>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_bag" value="rename">
                        <input type="hidden" name="group_id" value="{{ $group->id }}">
                        <h2 id="judul-nama-{{ $group->id }}" class="text-[18px] leading-[26px] font-semibold">Ubah nama kelompok</h2>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Nama</span>
                            <input name="name" required maxlength="50" value="{{ $renameBag->any() && (int) old('group_id') === $group->id ? old('name') : $group->name }}" class="field">
                            @if ($renameBag->any() && (int) old('group_id') === $group->id && ($e = $renameBag->first('name') ?: $renameBag->first('general')))<span class="text-caption text-danger">{{ $e }}</span>@endif
                        </label>
                        <div class="flex justify-end gap-2">
                            <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </dialog>
            @endforeach
        @endif

        {{-- Rencana sesi (AC-ADM-04.9–04.11) --}}
        <section id="rencana-sesi" aria-labelledby="judul-rencana" class="mt-10 border-t border-line pt-6">
            <h2 id="judul-rencana" class="text-[16px] leading-6 font-semibold">Rencana sesi · {{ $year }} {{ $semester->label() }}</h2>
            <p class="text-caption text-muted">Dihitung dari kelompok Final, jam sekolah, dan durasi sesi. Rencana tidak membentuk jadwal; dipakai saat menyusun jadwal.</p>

            <div class="mt-4 grid gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
                <form method="POST" action="{{ route('admin.kelompok.plan', $school) }}" class="flex flex-col gap-4 rounded-card border border-line p-5" novalidate>
                    @csrf
                    <input type="hidden" name="_bag" value="plan">
                    <input type="hidden" name="academic_year" value="{{ $year }}">
                    <input type="hidden" name="semester" value="{{ $semester->value }}">
                    @if ($planBag->has('general'))<x-admin.alert>{{ $planBag->first('general') }}</x-admin.alert>@endif
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tentor tersedia per hari</span>
                        <input type="number" min="0" name="tutors_per_day" readonly value="{{ $autoTutors }}" class="field bg-quiet" aria-describedby="hint-tentor">
                        <span id="hint-tentor" class="text-caption text-muted">Terisi otomatis dari ketersediaan tentor aktif (angka terkecil di hari sekolah). Ubah lewat menu Tentor.</span>
                        @if ($planBag->has('tutors_per_day'))<span class="text-caption text-danger">{{ $planBag->first('tutors_per_day') }}</span>@endif
                    </label>
                    <fieldset class="flex flex-col gap-1.5">
                        <legend class="mb-1 font-medium">Tentor per sesi</legend>
                        <div class="flex gap-4">
                            @foreach ([1, 2] as $t)
                                <label class="flex items-center gap-2"><input type="radio" name="tutors_per_session" value="{{ $t }}" @checked((int) ($planBag->any() ? old('tutors_per_session') : ($inputs['tutors_per_session'] ?? 1)) === $t) class="size-4 text-royal">{{ $t }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    @unless ($schoolComputers)
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Laptop Edukom layak pakai</span>
                            <input type="number" min="0" name="laptops_available" readonly value="{{ $autoLaptops }}" class="field bg-quiet" aria-describedby="hint-laptop">
                            <span id="hint-laptop" class="text-caption text-muted">Terisi otomatis dari inventaris: laptop berstatus Tersedia/Terdistribusi dengan kondisi Baik/Cukup. Ubah lewat menu Inventaris.</span>
                            @if ($planBag->has('laptops_available'))<span class="text-caption text-danger">{{ $planBag->first('laptops_available') }}</span>@endif
                        </label>
                    @else
                        <p class="text-caption text-muted">Sekolah memakai komputer sendiri: kelompok bersamaan hanya dibatasi tentor.</p>
                    @endunless
                    <button type="submit" class="btn btn-secondary">Hitung usulan</button>
                </form>

                <div>
                    @if ($result === null)
                        <p class="rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada rencana sesi untuk semester ini.</p>
                    @else
                        <ul class="grid gap-3 sm:grid-cols-3">
                            <li class="rounded-card border border-line px-5 py-4">
                                <span class="text-caption text-muted">Jumlah kelompok</span>
                                <span class="mt-1 block text-[28px] leading-9 font-semibold tabular-nums">{{ $result['groups'] }}</span>
                                <span class="text-caption text-muted">{{ $result['parallel'] }} kelompok belajar bersamaan</span>
                            </li>
                            <li class="rounded-card border border-line px-5 py-4">
                                <span class="text-caption text-muted">Usulan sesi</span>
                                <span class="mt-1 block text-[28px] leading-9 font-semibold tabular-nums">{{ $result['sessions'] ?? '—' }}</span>
                                <span class="text-caption text-muted">sesi per pekan {{ $result['max_sessions_per_day'] ? '· maks '.$result['max_sessions_per_day'].'/hari' : '' }}</span>
                            </li>
                            <li class="rounded-card border border-line px-5 py-4">
                                <span class="text-caption text-muted">Hari pelaksanaan per pekan</span>
                                <span class="mt-1 block text-[28px] leading-9 font-semibold tabular-nums">{{ $result['days'] ?? '—' }}</span>
                                <span class="text-caption text-muted">{{ collect($result['weekdays'])->pluck('label')->join(', ') ?: '—' }}</span>
                            </li>
                        </ul>
                        <p class="mt-3 text-caption text-muted">
                            Kebutuhan laptop kelompok terbesar {{ $result['laptop_need_largest'] }} · sisa tentor {{ $result['spare_tutors'] }} ·
                            durasi sesi {{ $inputs['session_minutes'] }} menit · dihitung {{ \App\Support\Format::date($plan->created_at, short: true) }}
                        </p>
                        @foreach ($result['shortages'] as $shortage)
                            <p class="mt-2 rounded-control bg-warning-bg px-3.5 py-2.5 text-caption font-medium text-warning">{{ $shortage }}</p>
                        @endforeach
                    @endif
                </div>
            </div>
        </section>

        {{-- Dialog: buat pembagian --}}
        <dialog id="tambah-pembagian" aria-labelledby="judul-pembagian" @if ($divisionBag->any()) data-open-on-load @endif
                class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.kelompok.store', $school) }}" class="flex flex-col gap-5 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="division">
                <input type="hidden" name="academic_year" value="{{ $year }}">
                <h2 id="judul-pembagian" class="text-[18px] leading-[26px] font-semibold">Bagi kelompok</h2>
                @if ($divisionBag->has('general'))<x-admin.alert>{{ $divisionBag->first('general') }}</x-admin.alert>@endif
                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-1 font-medium">Cakupan</legend>
                    <p class="text-caption text-muted">Satu kelas, atau gabungan beberapa kelas bertingkat sama.</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($freeClasses as $class)
                            <label class="inline-flex items-center gap-1.5 rounded-full border border-line px-3 py-1 text-caption">
                                <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, array_map('intval', (array) old('class_ids', [])), true)) class="size-3.5 rounded text-royal">
                                Kelas {{ $class->name }} <span class="text-muted">({{ $class->enrollments_count }} siswa)</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($e = $divisionBag->first('class_ids') ?: $divisionBag->first('class_ids.*'))<span class="text-caption text-danger">{{ $e }}</span>@endif
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach (['laptops_per_group' => $schoolComputers ? 'Komputer/kelompok' : 'Laptop/kelompok', 'students_per_laptop' => 'Siswa/laptop', 'max_members' => 'Batas peserta'] as $field => $label)
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">{{ $label }}</span>
                            <input type="number" min="1" name="{{ $field }}" required value="{{ $divisionBag->any() ? old($field) : '' }}" class="field">
                            @if ($divisionBag->has($field))<span class="text-caption text-danger">{{ $divisionBag->first($field) }}</span>@endif
                        </label>
                    @endforeach
                </div>
                <p class="text-caption text-muted">Sistem langsung mengusulkan jumlah kelompok dan pembagian merata. Hasilnya tersimpan sebagai Draf.</p>
                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Buat usulan</button>
                </div>
            </form>
        </dialog>
    @endif
</x-layouts.admin>
