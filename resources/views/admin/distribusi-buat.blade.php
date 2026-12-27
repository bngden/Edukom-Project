<x-layouts.admin title="Buat penugasan distribusi">
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.distribusi.create') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Jenis</span>
            <select name="kind" class="field" onchange="this.form.submit()">
                @foreach ($kinds as $k)
                    <option value="{{ $k->value }}" @selected($kind === $k)>{{ $k->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Sekolah</span>
            <select name="school_id" class="field" onchange="this.form.submit()">
                <option value="">Pilih sekolah</option>
                @foreach ($schools as $s)
                    <option value="{{ $s->id }}" @selected($schoolId === $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </label>
        <noscript><button class="btn btn-secondary" type="submit">Muat</button></noscript>
    </form>

    @if ($schoolId)
        <form method="GET" action="{{ route('admin.distribusi.create') }}" class="mt-5 flex flex-col gap-3">
            <input type="hidden" name="kind" value="{{ $kind->value }}">
            <input type="hidden" name="school_id" value="{{ $schoolId }}">
            <fieldset class="flex flex-col gap-2 rounded-card border border-line p-4">
                <legend class="px-1 text-caption text-muted">Pertemuan terkait (terbit, mulai hari ini)</legend>
                @forelse ($meetings as $m)
                    <label class="flex items-center gap-3">
                        <input type="checkbox" name="meeting_ids[]" value="{{ $m->id }}" @checked(in_array($m->id, $meetingIds, true))>
                        <span>{{ $m->date->format('d/m/Y') }} {{ substr($m->starts_at, 0, 5) }}–{{ substr($m->ends_at, 0, 5) }} · {{ $m->group?->name }}</span>
                    </label>
                @empty
                    <p class="text-muted">Belum ada Pertemuan terbit di sekolah ini.</p>
                @endforelse
            </fieldset>
            <div><button type="submit" class="btn btn-secondary">Tampilkan unit yang tersedia</button></div>
        </form>

        <form method="POST" action="{{ route('admin.distribusi.store') }}" class="mt-5 flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="kind" value="{{ $kind->value }}">
            <input type="hidden" name="school_id" value="{{ $schoolId }}">
            @if ($issueId)
                <input type="hidden" name="source_issue_id" value="{{ $issueId }}">
            @endif
            @foreach ($meetingIds as $id)
                <input type="hidden" name="meeting_ids[]" value="{{ $id }}">
            @endforeach

            <fieldset class="flex flex-col gap-2 rounded-card border border-line p-4">
                <legend class="px-1 text-caption text-muted">Unit perangkat ({{ $kind->isDelivery() ? 'Tersedia' : 'Terdistribusi di sekolah ini' }})</legend>
                @forelse ($devices as $d)
                    <label class="flex items-center gap-3">
                        <input type="checkbox" name="device_ids[]" value="{{ $d->id }}" @checked(in_array($d->id, array_map('intval', (array) old('device_ids')), true))>
                        <span>{{ $d->asset_code }} · {{ $d->type?->name }} {{ $d->brand }} {{ $d->model_name }}</span>
                    </label>
                @empty
                    <p class="text-muted">{{ $meetingIds || ! $kind->isDelivery() ? 'Tidak ada unit yang memenuhi syarat.' : 'Pilih Pertemuan lalu tampilkan unit.' }}</p>
                @endforelse
            </fieldset>

            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Kurir</span>
                <select name="courier_id" required class="field">
                    @foreach ($couriers as $c)
                        <option value="{{ $c->id }}" @selected((int) old('courier_id') === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Waktu tugas</span>
                <input type="datetime-local" name="scheduled_at_input" class="field" required oninput="this.form.scheduled_at.value=this.value.replace('T',' ')">
                <input type="hidden" name="scheduled_at" value="{{ old('scheduled_at') }}">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
                <textarea name="note" rows="2" maxlength="1000" class="field">{{ old('note') }}</textarea>
            </label>
            <div class="flex gap-3">
                <a href="{{ route('admin.distribusi') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Tugaskan</button>
            </div>
        </form>
    @endif
</x-layouts.admin>
