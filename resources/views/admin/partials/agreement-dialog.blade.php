{{--
    Dialog kesepakatan jadwal, dipakai untuk tambah dan untuk ubah. Ubah tidak menimpa: menyimpan
    kesepakatan baru yang merujuk kesepakatan lama (AC-AD-06.2). Isian lama terisi dari kesepakatan
    yang diubah, atau dari old() bila validasi gagal pada dialog ini.
--}}
@php
    use App\Domain\Calendar\ClockTime;

    $openOnLoad ??= $bag->any() && $agreement === null;
    $useOld = $openOnLoad;
    $value = fn (string $key, $default = null) => $useOld ? old($key, $default) : $default;

    $slots = $useOld
        ? collect(old('slots', []))
        : ($agreement?->slots->map(fn ($s) => ['weekday' => $s->weekday->value, 'starts_at' => ClockTime::format($s->starts_at)]) ?? collect());
    $slots = $slots->values()->concat(array_fill(0, max(0, 4 - $slots->count()), ['weekday' => '', 'starts_at' => '']));
    $checked = array_map('intval', (array) ($useOld ? old('class_ids', []) : ($agreement?->classes->modelKeys() ?? [])));
@endphp
<dialog id="{{ $id }}" aria-labelledby="judul-{{ $id }}" @if ($openOnLoad) data-open-on-load @endif
        class="m-auto w-[min(600px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
    <form method="POST" action="{{ $action }}" class="flex flex-col gap-5 p-6" novalidate>
        @csrf
        <input type="hidden" name="_bag" value="{{ $bagName }}">
        @if ($agreement)
            <input type="hidden" name="agreement_id" value="{{ $agreement->id }}">
        @else
            <input type="hidden" name="academic_year" value="{{ $year }}">
            <input type="hidden" name="semester" value="{{ $semester->value }}">
        @endif

        <div>
            <h2 id="judul-{{ $id }}" class="text-[18px] leading-[26px] font-semibold">{{ $title }}</h2>
            <p class="text-caption text-muted">
                {{ $school->name }} · {{ $year }} {{ $semester->label() }}
                @if ($agreement) · kesepakatan lama tetap tersimpan @endif
            </p>
        </div>

        @if ($openOnLoad && $bag->has('general'))<x-alert>{{ $bag->first('general') }}</x-alert>@endif

        <div class="grid gap-4 sm:grid-cols-3">
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Tanggal kesepakatan</span>
                <input type="date" name="agreed_on" required value="{{ $value('agreed_on', $agreement ? today()->toDateString() : null) }}" class="field">
                @if ($openOnLoad && $bag->has('agreed_on'))<span class="text-caption text-danger">{{ $bag->first('agreed_on') }}</span>@endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Perwakilan sekolah</span>
                <input name="school_representative" required maxlength="150" value="{{ $value('school_representative', $agreement?->school_representative) }}" class="field">
                @if ($openOnLoad && $bag->has('school_representative'))<span class="text-caption text-danger">{{ $bag->first('school_representative') }}</span>@endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Perwakilan Edukom</span>
                <input name="edukom_representative" required maxlength="150" value="{{ $value('edukom_representative', $agreement?->edukom_representative ?? auth()->user()->name) }}" class="field">
                @if ($openOnLoad && $bag->has('edukom_representative'))<span class="text-caption text-danger">{{ $bag->first('edukom_representative') }}</span>@endif
            </label>
        </div>

        <fieldset class="flex flex-col gap-2">
            <legend class="mb-1 font-medium">Hari dan jam mulai</legend>
            <p class="text-caption text-muted">
                Jam selesai dihitung dari durasi sesi{{ $sessionMinutes ? " ({$sessionMinutes} menit)" : '' }}. Kosongkan baris yang tidak dipakai.
            </p>
            @foreach ($slots as $i => $slot)
                <div class="flex gap-2">
                    <select name="slots[{{ $i }}][weekday]" class="field h-10" aria-label="Hari {{ $i + 1 }}">
                        <option value="">—</option>
                        @foreach ($weekdays as $day)
                            <option value="{{ $day->value }}" @selected((string) ($slot['weekday'] ?? '') === (string) $day->value)>{{ $day->label() }}</option>
                        @endforeach
                    </select>
                    <input name="slots[{{ $i }}][starts_at]" value="{{ $slot['starts_at'] ?? '' }}" placeholder="07.30" inputmode="numeric" class="field h-10 w-24" aria-label="Jam mulai {{ $i + 1 }}">
                    @if ($openOnLoad && $bag->has("slots.$i.starts_at"))<span class="self-center text-caption text-danger">{{ $bag->first("slots.$i.starts_at") }}</span>@endif
                </div>
            @endforeach
            @if ($openOnLoad && $bag->has('slots'))<span class="text-caption text-danger">{{ $bag->first('slots') }}</span>@endif
        </fieldset>

        <fieldset class="flex flex-col gap-2">
            <legend class="mb-1 font-medium">Kelas yang dijadwalkan</legend>
            <div class="flex flex-wrap gap-2">
                @forelse ($classes as $class)
                    @php
                        $inForm = in_array($class->id, $participating, true);
                    @endphp
                    <label @class(['inline-flex items-center gap-1.5 rounded-full border border-line px-3 py-1 text-caption', 'opacity-50' => ! $inForm])
                           @unless ($inForm) title="Tidak termasuk kelas pada formulir sekolah" @endunless>
                        <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, $checked, true)) @disabled(! $inForm) class="size-3.5 rounded text-royal">Kelas {{ $class->name }}
                    </label>
                @empty
                    <span class="text-caption text-muted">Belum ada kelas pada {{ $year }}.</span>
                @endforelse
            </div>
            <p class="text-caption text-muted">Hanya kelas yang ikut pada formulir sekolah yang dapat dipilih.</p>
            @if ($openOnLoad && ($e = $bag->first('class_ids') ?: $bag->first('class_ids.*')))<span class="text-caption text-danger">{{ $e }}</span>@endif
        </fieldset>

        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
            <input name="note" maxlength="255" value="{{ $value('note') }}" placeholder="{{ $agreement ? 'Alasan perubahan' : '' }}" class="field">
        </label>

        <div class="flex justify-end gap-2">
            <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
            <button type="submit" class="btn btn-primary">{{ $agreement ? 'Simpan sebagai kesepakatan baru' : 'Simpan' }}</button>
        </div>
    </form>
</dialog>
