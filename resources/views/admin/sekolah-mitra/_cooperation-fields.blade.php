{{--
    Isian catatan kerja sama (AC-AD-01.5, AC-AD-01.8), dipakai form tambah dan ubah.
    Variabel: $bag (MessageBag form tambah, atau null untuk form ubah), $cooperation (null untuk tambah),
    $academicYears (label => [start, end]).
--}}
@php
    $value = fn (string $field, mixed $current = '') => $bag?->any() ? old($field) : $current;
    $years = $academicYears;
    if ($cooperation && ! isset($years[$cooperation->academic_year])) {
        $years = [$cooperation->academic_year => null] + $years;
    }
    $selectedYear = $value('academic_year', $cooperation?->academic_year ?? '');
    $error = fn (string $field) => $bag?->has($field) ? $bag->first($field) : null;
@endphp
<label class="flex flex-col gap-1.5">
    <span class="font-medium">Tahun ajaran</span>
    <select name="academic_year" data-academic-year required class="field">
        @unless ($cooperation)
            <option value="" disabled @selected($selectedYear === '')>Pilih tahun ajaran</option>
        @endunless
        @foreach ($years as $label => $bounds)
            <option value="{{ $label }}" @if ($bounds) data-start="{{ $bounds['start'] }}" data-end="{{ $bounds['end'] }}" @endif
                    @selected($selectedYear === $label)>{{ $label }}</option>
        @endforeach
    </select>
    @if ($error('academic_year'))<span class="text-caption text-danger">{{ $error('academic_year') }}</span>@endif
</label>

<label class="flex flex-col gap-1.5">
    <span class="font-medium">Sumber perangkat</span>
    <select name="device_source" required class="field">
        @unless ($cooperation)
            <option value="" disabled @selected($value('device_source') === '' || $value('device_source') === null)>Pilih sumber perangkat</option>
        @endunless
        @foreach (\App\Enums\DeviceSource::cases() as $case)
            <option value="{{ $case->value }}" @selected($value('device_source', $cooperation?->device_source->value) === $case->value)>{{ $case->label() }}</option>
        @endforeach
    </select>
    <span class="text-caption text-muted">Komputer Sekolah tidak dihitung dalam kebutuhan laptop dan tidak menghasilkan distribusi perangkat.</span>
    @if ($error('device_source'))<span class="text-caption text-danger">{{ $error('device_source') }}</span>@endif
</label>

<label class="flex flex-col gap-1.5">
    <span class="font-medium">Tanggal mulai</span>
    <input type="date" name="start_date" required value="{{ $value('start_date', $cooperation?->start_date->toDateString() ?? '') }}" class="field">
    @if ($error('start_date'))<span class="text-caption text-danger">{{ $error('start_date') }}</span>@endif
</label>

<label class="flex flex-col gap-1.5">
    <span class="font-medium">Tanggal akhir</span>
    <input type="date" name="end_date" required value="{{ $value('end_date', $cooperation?->end_date->toDateString() ?? '') }}" class="field">
    @if ($error('end_date'))<span class="text-caption text-danger">{{ $error('end_date') }}</span>@endif
</label>

<p class="-mt-2 text-caption text-muted sm:col-span-2">Tanggal terisi otomatis dari tahun ajaran. Ubah bila MoU mencantumkan tanggal berbeda.</p>

<label class="flex flex-col gap-1.5">
    <span class="font-medium">Nomor dokumen <span class="font-normal text-muted">(opsional)</span></span>
    <input name="document_number" maxlength="100" value="{{ $value('document_number', $cooperation?->document_number ?? '') }}" class="field">
    @if ($error('document_number'))<span class="text-caption text-danger">{{ $error('document_number') }}</span>@endif
</label>

<label class="flex flex-col gap-1.5">
    <span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
    <input name="note" maxlength="255" value="{{ $value('note', $cooperation?->note ?? '') }}" class="field">
    @if ($error('note'))<span class="text-caption text-danger">{{ $error('note') }}</span>@endif
</label>
