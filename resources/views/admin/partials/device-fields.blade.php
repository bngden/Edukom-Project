@php($d = $device)
<label class="flex flex-col gap-1.5">
    <span class="font-medium">Jenis perangkat</span>
    <select name="device_type_id" required class="field">
        @foreach ($types as $t)
            <option value="{{ $t->id }}" @selected((int) old('device_type_id', $d?->device_type_id) === $t->id)>{{ $t->name }}</option>
        @endforeach
        @if ($d && ! $types->contains('id', $d->device_type_id))
            <option value="{{ $d->device_type_id }}" selected>{{ $d->type->name }} (nonaktif)</option>
        @endif
    </select>
</label>
<div class="grid grid-cols-2 gap-3">
    <label class="flex flex-col gap-1.5">
        <span class="font-medium">Merek</span>
        <input name="brand" required maxlength="100" value="{{ old('brand', $d?->brand) }}" class="field">
    </label>
    <label class="flex flex-col gap-1.5">
        <span class="font-medium">Tipe</span>
        <input name="model_name" required maxlength="100" value="{{ old('model_name', $d?->model_name) }}" class="field">
    </label>
</div>
<label class="flex flex-col gap-1.5">
    <span class="font-medium">Nomor seri</span>
    <input name="serial_number" required maxlength="100" value="{{ old('serial_number', $d?->serial_number) }}" class="field">
</label>
<div class="grid grid-cols-2 gap-3">
    <label class="flex flex-col gap-1.5">
        <span class="font-medium">Tanggal perolehan</span>
        <input type="date" name="acquired_on" value="{{ old('acquired_on', $d?->acquired_on?->toDateString()) }}" class="field">
    </label>
    <label class="flex flex-col gap-1.5">
        <span class="font-medium">Kondisi</span>
        <select name="condition" class="field">
            @foreach ($conditions as $c)
                <option value="{{ $c->value }}" @selected(old('condition', $d?->condition?->value ?? 'good') === $c->value)>{{ $c->label() }}</option>
            @endforeach
        </select>
    </label>
</div>
<label class="flex flex-col gap-1.5">
    <span class="font-medium">Lokasi</span>
    <select name="school_id" class="field">
        <option value="">Kantor Edukom</option>
        @foreach ($schools as $school)
            <option value="{{ $school->id }}" @selected((int) old('school_id', $d?->school_id) === $school->id)>{{ $school->name }}</option>
        @endforeach
    </select>
</label>
<label class="flex flex-col gap-1.5">
    <span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
    <textarea name="notes" rows="2" maxlength="1000" class="field">{{ old('notes', $d?->notes) }}</textarea>
</label>
@unless ($d)
    @php($receivable = \App\Domain\Procurement\ProcurementDecisions::receivableItems())
    @if ($receivable->isNotEmpty())
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Pengajuan asal <span class="font-normal text-muted">(opsional)</span></span>
            <select name="procurement_request_item_id" class="field">
                <option value="">Bukan dari pengajuan</option>
                @foreach ($receivable as $item)
                    <option value="{{ $item->id }}" @selected((int) old('procurement_request_item_id') === $item->id)>{{ $item->request->number }} · {{ $item->type->name }} (diterima {{ $item->devices_count }} dari {{ $item->approved_quantity }})</option>
                @endforeach
            </select>
            <span class="text-caption text-muted">Jenis perangkat harus sama dengan item pengajuan.</span>
        </label>
    @endif
@endunless
