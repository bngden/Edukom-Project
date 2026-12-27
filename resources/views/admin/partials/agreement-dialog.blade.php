{{--
    Dialog kesepakatan jadwal: tambah, lengkapi (Belum Lengkap, diubah langsung), atau versi baru (Lengkap; yang
    lama tetap tersimpan, AC-AD-06.9). Isian terisi dari kesepakatan yang diubah, atau dari old() bila validasi
    gagal pada dialog ini.
--}}
@php
    use App\Domain\Calendar\ClockTime;

    $method ??= 'POST';
    $openOnLoad ??= $bag->any() && $agreement === null;
    $useOld = $openOnLoad;
    $value = fn (string $key, $default = null) => $useOld ? old($key, $default) : $default;
    $error = fn (string $key) => $openOnLoad ? ($bag->first($key) ?: null) : null;

    $rows = $useOld
        ? collect(old('rows', []))
        : ($agreement?->rows->map(fn ($r) => [
            'program_id' => $r->program_id, 'learning_group_id' => $r->learning_group_id,
            'weekday' => $r->weekday->value, 'starts_at' => ClockTime::format($r->starts_at),
        ]) ?? collect());
    $rows = $rows->values()->concat(array_fill(0, max(2, 6 - $rows->count()), []));
@endphp
<dialog id="{{ $id }}" aria-labelledby="judul-{{ $id }}" @if ($openOnLoad) data-open-on-load @endif
        class="m-auto w-[min(760px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="flex flex-col gap-5 p-6" novalidate>
        @csrf
        @if ($method !== 'POST') @method($method) @endif
        <input type="hidden" name="_bag" value="{{ $bagName }}">
        @if ($agreement)
            <input type="hidden" name="agreement_id" value="{{ $agreement->id }}">
        @else
            <input type="hidden" name="academic_year" value="{{ $year }}">
            <input type="hidden" name="semester" value="{{ $semester->value }}">
        @endif

        <div>
            <h2 id="judul-{{ $id }}" class="text-[18px] leading-[26px] font-semibold">{{ $title }}</h2>
            <p class="text-caption text-muted">{{ $school->name }} · {{ $year }} {{ $semester->label() }}{{ $subtitle ?? '' }}</p>
        </div>

        @if ($openOnLoad && ($general = $bag->first('general') ?: $bag->first('academic_year')))<x-admin.alert>{{ $general }}</x-admin.alert>@endif

        <div class="grid gap-4 sm:grid-cols-3">
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Mulai pelaksanaan</span>
                <input type="date" name="starts_on" value="{{ $value('starts_on', $agreement?->starts_on?->toDateString()) }}" class="field">
                @if ($e = $error('starts_on'))<span class="text-caption text-danger">{{ $e }}</span>@endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Akhir pelaksanaan</span>
                <input type="date" name="ends_on" value="{{ $value('ends_on', $agreement?->ends_on?->toDateString()) }}" class="field">
                @if ($e = $error('ends_on'))
                    <span class="text-caption text-danger">{{ $e }}</span>
                @elseif ($cooperationEnd)
                    <span class="text-caption text-muted">Kosongkan untuk memakai akhir kerja sama ({{ \App\Support\Format::date($cooperationEnd, short: true) }}).</span>
                @endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Tanggal kesepakatan</span>
                <input type="date" name="agreed_on" value="{{ $value('agreed_on', $agreement?->agreed_on?->toDateString()) }}" class="field">
                @if ($e = $error('agreed_on'))<span class="text-caption text-danger">{{ $e }}</span>@endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Perwakilan sekolah</span>
                <input name="school_representative" maxlength="150" value="{{ $value('school_representative', $agreement?->school_representative) }}" class="field">
                @if ($e = $error('school_representative'))<span class="text-caption text-danger">{{ $e }}</span>@endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Perwakilan Edukom</span>
                <input name="edukom_representative" maxlength="150" value="{{ $value('edukom_representative', $agreement?->edukom_representative ?? auth()->user()->name) }}" class="field">
                @if ($e = $error('edukom_representative'))<span class="text-caption text-danger">{{ $e }}</span>@endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Berkas blangko</span>
                <input type="file" name="blanko" accept=".pdf,.jpg,.jpeg,.png" class="field py-2 text-caption">
                @if ($e = $error('blanko'))
                    <span class="text-caption text-danger">{{ $e }}</span>
                @elseif ($agreement?->blanko_name)
                    <span class="text-caption text-muted">Tersimpan: {{ $agreement->blanko_name }}</span>
                @else
                    <span class="text-caption text-muted">PDF, JPG, atau PNG, maks. 5 MB.</span>
                @endif
            </label>
        </div>

        <fieldset class="flex flex-col gap-2">
            <legend class="mb-1 font-medium">Baris jadwal</legend>
            <p class="text-caption text-muted">
                Program dari katalog dan kelompok berstatus Final. Jam selesai mengikuti durasi sesi{{ $sessionMinutes ? " ({$sessionMinutes} menit)" : '' }}
                dan harus di dalam jam sekolah. Kosongkan baris yang tidak dipakai.
            </p>
            @if ($groups->isEmpty())
                <p class="text-caption font-medium text-warning">
                    Belum ada kelompok Final pada {{ $year }}. Tetapkan pembagian di
                    <a href="{{ route('admin.kelompok', ['sekolah' => $school->id, 'tahun' => $year]) }}" class="link">Kelompok</a> terlebih dahulu.
                </p>
            @endif
            <div class="overflow-x-auto rounded-card border border-line">
                <table class="w-full min-w-[620px]">
                    <thead class="bg-quiet text-left text-caption text-muted">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Program</th>
                            <th class="px-3 py-2 font-semibold">Kelompok</th>
                            <th class="px-3 py-2 font-semibold">Hari</th>
                            <th class="px-3 py-2 font-semibold">Jam mulai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $i => $row)
                            @php
                                $rowErrors = collect(['program_id', 'learning_group_id', 'weekday', 'starts_at'])->map(fn ($k) => $error("rows.$i.$k"))->filter();
                            @endphp
                            <tr @class(['bg-danger-bg/40' => $rowErrors->isNotEmpty()])>
                                <td class="px-3 py-2">
                                    <select name="rows[{{ $i }}][program_id]" class="field h-10 w-full" aria-label="Program baris {{ $i + 1 }}">
                                        <option value="">—</option>
                                        @foreach ($programs as $program)
                                            <option value="{{ $program->id }}" @selected((string) ($row['program_id'] ?? '') === (string) $program->id)>{{ $program->code }} · {{ $program->name }} ({{ $program->gradeLabel() }})</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <select name="rows[{{ $i }}][learning_group_id]" class="field h-10 w-full" aria-label="Kelompok baris {{ $i + 1 }}">
                                        <option value="">—</option>
                                        @foreach ($groups as $group)
                                            <option value="{{ $group->id }}" @selected((string) ($row['learning_group_id'] ?? '') === (string) $group->id)>{{ $group->name }} · kelas {{ $group->division->grade }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <select name="rows[{{ $i }}][weekday]" class="field h-10" aria-label="Hari baris {{ $i + 1 }}">
                                        <option value="">—</option>
                                        @foreach ($weekdays as $day)
                                            <option value="{{ $day->value }}" @selected((string) ($row['weekday'] ?? '') === (string) $day->value)>{{ $day->label() }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <input name="rows[{{ $i }}][starts_at]" value="{{ $row['starts_at'] ?? '' }}" placeholder="07.30" inputmode="numeric" class="field h-10 w-24" aria-label="Jam mulai baris {{ $i + 1 }}">
                                </td>
                            </tr>
                            @if ($rowErrors->isNotEmpty())
                                <tr><td colspan="4" class="px-3 pb-2 text-caption text-danger">{{ $rowErrors->join(' ') }}</td></tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </fieldset>

        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
            <input name="note" maxlength="255" value="{{ $value('note', $method === 'PATCH' ? $agreement?->note : null) }}" placeholder="{{ $agreement && $method === 'POST' ? 'Alasan perubahan' : '' }}" class="field">
        </label>

        <p class="text-caption text-muted">Kesepakatan berstatus Lengkap bila semua isian, berkas blangko, dan minimal satu baris jadwal terisi. Belum Lengkap boleh disimpan dan dilengkapi kemudian.</p>

        <div class="flex justify-end gap-2">
            <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
            <button type="submit" class="btn btn-primary">{{ $submit ?? 'Simpan' }}</button>
        </div>
    </form>
</dialog>
