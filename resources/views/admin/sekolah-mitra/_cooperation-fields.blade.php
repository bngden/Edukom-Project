{{-- Isian catatan kerja sama (AC-AD-01.5, AC-AD-01.8), desain v2; dipakai dialog tambah dan ubah.
     Variabel: $bag (MessageBag form tambah, atau null untuk ubah), $cooperation (null untuk tambah), $academicYears. --}}
@php
    $value = fn (string $field, mixed $current = '') => $bag?->any() ? old($field) : $current;
    $years = $academicYears;
    if ($cooperation && ! isset($years[$cooperation->academic_year])) {
        $years = [$cooperation->academic_year => null] + $years;
    }
    $selectedYear = $value('academic_year', $cooperation?->academic_year ?? '');
    $error = fn (string $field) => $bag?->has($field) ? $bag->first($field) : null;
@endphp
<x-admin.field label="Tahun ajaran" :error="$error('academic_year')">
    <select name="academic_year" data-academic-year required class="admin-control">
        @unless ($cooperation)
            <option value="" disabled @selected($selectedYear === '')>Pilih tahun ajaran</option>
        @endunless
        @foreach ($years as $label => $bounds)
            <option value="{{ $label }}" @if ($bounds) data-start="{{ $bounds['start'] }}" data-end="{{ $bounds['end'] }}" @endif @selected($selectedYear === $label)>{{ $label }}</option>
        @endforeach
    </select>
</x-admin.field>
<x-admin.field label="Sumber perangkat" :error="$error('device_source')">
    <select name="device_source" required class="admin-control">
        @unless ($cooperation)
            <option value="" disabled @selected($value('device_source') === '' || $value('device_source') === null)>Pilih sumber perangkat</option>
        @endunless
        @foreach (\App\Enums\DeviceSource::cases() as $case)
            <option value="{{ $case->value }}" @selected($value('device_source', $cooperation?->device_source->value) === $case->value)>{{ $case->label() }}</option>
        @endforeach
    </select>
</x-admin.field>
<div class="grid grid-cols-2 gap-3">
    <x-admin.field label="Tanggal mulai" :error="$error('start_date')">
        <input type="date" name="start_date" required value="{{ $value('start_date', $cooperation?->start_date->toDateString() ?? '') }}" class="admin-control min-w-0 tabular-nums">
    </x-admin.field>
    <x-admin.field label="Tanggal akhir" :error="$error('end_date')">
        <input type="date" name="end_date" required value="{{ $value('end_date', $cooperation?->end_date->toDateString() ?? '') }}" class="admin-control min-w-0 tabular-nums">
    </x-admin.field>
</div>
<x-admin.field label="Nomor dokumen (opsional)" :error="$error('document_number')">
    <input name="document_number" maxlength="100" value="{{ $value('document_number', $cooperation?->document_number ?? '') }}" class="admin-control">
</x-admin.field>
<x-admin.field label="Catatan (opsional)" :error="$error('note')">
    <input name="note" maxlength="255" value="{{ $value('note', $cooperation?->note ?? '') }}" class="admin-control">
</x-admin.field>
