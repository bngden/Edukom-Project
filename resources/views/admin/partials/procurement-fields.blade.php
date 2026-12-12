@php($rows = $request ? $request->items : collect([null]))
@foreach ($rows as $n => $item)
    <fieldset class="flex flex-col gap-3 rounded-card border border-line p-4">
        <legend class="px-1 text-caption text-muted">Kebutuhan {{ $loop->iteration }}</legend>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Jenis perangkat</span>
            <select name="items[{{ $n }}][device_type_id]" required class="field">
                @foreach ($types as $t)
                    <option value="{{ $t->id }}" @selected((int) old("items.$n.device_type_id", $item?->device_type_id) === $t->id)>{{ $t->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Jumlah</span>
            <input type="number" min="1" max="10000" name="items[{{ $n }}][quantity]" required value="{{ old("items.$n.quantity", $item?->quantity) }}" class="field">
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Alasan atau kondisi stok</span>
            <textarea name="items[{{ $n }}][reason]" rows="2" required maxlength="1000" class="field">{{ old("items.$n.reason", $item?->reason) }}</textarea>
        </label>
    </fieldset>
@endforeach
<label class="flex flex-col gap-1.5">
    <span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
    <textarea name="note" rows="2" maxlength="1000" class="field">{{ old('note', $request?->note) }}</textarea>
</label>
<label class="flex flex-col gap-1.5">
    <span class="font-medium">Lampiran <span class="font-normal text-muted">(PDF/JPG/PNG, maks. 5 berkas @ 5 MB)</span></span>
    <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="field">
</label>
