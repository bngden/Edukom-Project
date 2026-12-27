{{--
    Dialog kesepakatan jadwal (desain v2): tambah, lengkapi (Belum Lengkap, diubah langsung), atau versi baru (Lengkap; yang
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
<x-admin.dialog :id="$id" :title="$title" :width="760" :open-on-load="$openOnLoad">
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="flex flex-col gap-5" novalidate>
        @csrf
        @if ($method !== 'POST') @method($method) @endif
        <input type="hidden" name="_bag" value="{{ $bagName }}">
        @if ($agreement)
            <input type="hidden" name="agreement_id" value="{{ $agreement->id }}">
        @else
            <input type="hidden" name="academic_year" value="{{ $year }}">
            <input type="hidden" name="semester" value="{{ $semester->value }}">
        @endif

        <p class="-mt-3 text-[14px] text-muted">{{ $school->name }}, {{ $year }} {{ $semester->label() }}</p>

        @if ($openOnLoad && ($general = $bag->first('general') ?: $bag->first('academic_year')))<x-admin.alert>{{ $general }}</x-admin.alert>@endif

        <div class="grid gap-4 md:grid-cols-3">
            <x-admin.field label="Mulai pelaksanaan" :error="$error('starts_on')">
                <input type="date" name="starts_on" value="{{ $value('starts_on', $agreement?->starts_on?->toDateString()) }}" class="admin-control">
            </x-admin.field>
            <x-admin.field label="Akhir pelaksanaan" :error="$error('ends_on')">
                <input type="date" name="ends_on" value="{{ $value('ends_on', $agreement?->ends_on?->toDateString()) }}" class="admin-control">
            </x-admin.field>
            <x-admin.field label="Tanggal kesepakatan" :error="$error('agreed_on')">
                <input type="date" name="agreed_on" value="{{ $value('agreed_on', $agreement?->agreed_on?->toDateString()) }}" class="admin-control">
            </x-admin.field>
            <x-admin.field label="Perwakilan sekolah" :error="$error('school_representative')">
                <input name="school_representative" maxlength="150" value="{{ $value('school_representative', $agreement?->school_representative) }}" class="admin-control">
            </x-admin.field>
            <x-admin.field label="Perwakilan Edukom" :error="$error('edukom_representative')">
                <input name="edukom_representative" maxlength="150" value="{{ $value('edukom_representative', $agreement?->edukom_representative ?? auth()->user()->name) }}" class="admin-control">
            </x-admin.field>
            <x-admin.field label="Berkas blangko (PDF atau gambar, maks. 5 MB)" :error="$error('blanko')">
                <input type="file" name="blanko" accept=".pdf,.jpg,.jpeg,.png" class="admin-control py-2 text-[13px]">
                @if (! $error('blanko') && $agreement?->blanko_name)
                    <span class="text-[13px] text-muted">Tersimpan: {{ $agreement->blanko_name }}</span>
                @endif
            </x-admin.field>
        </div>

        <fieldset class="flex flex-col gap-2">
            <legend class="mb-1 text-[13px] font-medium">Baris jadwal</legend>
            @if ($groups->isEmpty())
                <p class="text-[13px] font-medium text-warning">
                    Belum ada kelompok Final pada {{ $year }}. Tetapkan pembagian di
                    <a href="{{ route('admin.kelompok', ['sekolah' => $school->id, 'tahun' => $year]) }}" class="link">Kelompok</a> terlebih dahulu.
                </p>
            @endif
            <div class="overflow-hidden rounded-card border border-line">
                <div class="hidden grid-cols-[1.6fr_1.2fr_1fr_110px] gap-3 border-b border-line px-3 py-3 text-[13px] font-semibold text-muted md:grid" aria-hidden="true">
                    <span>Modul siswa</span><span>Kelompok</span><span>Hari</span><span>Jam mulai</span>
                </div>
                <div class="divide-y divide-line">
                    @foreach ($rows as $i => $row)
                        @php
                            $rowErrors = collect(['program_id', 'learning_group_id', 'weekday', 'starts_at'])->map(fn ($k) => $error("rows.$i.$k"))->filter();
                        @endphp
                        <div @class(['px-3 py-3', 'bg-danger-bg/40' => $rowErrors->isNotEmpty()])>
                            <div class="grid gap-3 md:grid-cols-[1.6fr_1.2fr_1fr_110px]">
                                <label class="flex flex-col gap-1">
                                    <span class="text-[13px] text-muted md:hidden">Modul siswa</span>
                                    <select name="rows[{{ $i }}][program_id]" class="admin-control" aria-label="Modul siswa baris {{ $i + 1 }}">
                                        <option value="">—</option>
                                        @foreach ($programs as $program)
                                            <option value="{{ $program->id }}" @selected((string) ($row['program_id'] ?? '') === (string) $program->id)>{{ $program->code }} · {{ $program->name }} ({{ $program->gradeLabel() }})</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="flex flex-col gap-1">
                                    <span class="text-[13px] text-muted md:hidden">Kelompok</span>
                                    <select name="rows[{{ $i }}][learning_group_id]" class="admin-control" aria-label="Kelompok baris {{ $i + 1 }}">
                                        <option value="">—</option>
                                        @foreach ($groups as $group)
                                            <option value="{{ $group->id }}" @selected((string) ($row['learning_group_id'] ?? '') === (string) $group->id)>{{ $group->name }} · kelas {{ $group->division->grade }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="flex flex-col gap-1">
                                    <span class="text-[13px] text-muted md:hidden">Hari</span>
                                    <select name="rows[{{ $i }}][weekday]" class="admin-control" aria-label="Hari baris {{ $i + 1 }}">
                                        <option value="">—</option>
                                        @foreach ($weekdays as $day)
                                            <option value="{{ $day->value }}" @selected((string) ($row['weekday'] ?? '') === (string) $day->value)>{{ $day->label() }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="flex flex-col gap-1">
                                    <span class="text-[13px] text-muted md:hidden">Jam mulai</span>
                                    <input name="rows[{{ $i }}][starts_at]" value="{{ $row['starts_at'] ?? '' }}" placeholder="07.30" inputmode="numeric" class="admin-control tabular-nums" aria-label="Jam mulai baris {{ $i + 1 }}">
                                </label>
                            </div>
                            @if ($rowErrors->isNotEmpty())
                                <p class="mt-2 text-[13px] text-danger">{{ $rowErrors->join(' ') }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </fieldset>

        <x-admin.field label="Catatan (opsional)">
            <input name="note" maxlength="255" value="{{ $value('note', $method === 'PATCH' ? $agreement?->note : null) }}" placeholder="{{ $agreement && $method === 'POST' ? 'Alasan perubahan' : '' }}" class="admin-control">
        </x-admin.field>

        <div class="flex justify-end gap-2 max-md:flex-col-reverse max-md:[&>*]:w-full">
            <x-admin.button data-dialog-close>Batal</x-admin.button>
            <x-admin.button type="submit" variant="primary">{{ $submit ?? 'Simpan' }}</x-admin.button>
        </div>
    </form>
</x-admin.dialog>
