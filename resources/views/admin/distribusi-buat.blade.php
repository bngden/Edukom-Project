<x-layouts.admin title="Buat penugasan distribusi">
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.distribusi.create') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-admin.field label="Jenis">
            <select name="kind" class="admin-control" onchange="this.form.submit()">@foreach ($kinds as $k)<option value="{{ $k->value }}" @selected($kind === $k)>{{ $k->label() }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Sekolah">
            <select name="school_id" class="admin-control" onchange="this.form.submit()"><option value="">Pilih sekolah</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected($schoolId === $s->id)>{{ $s->name }}</option>@endforeach</select>
        </x-admin.field>
        <noscript><x-admin.button type="submit">Muat</x-admin.button></noscript>
    </form>

    @if ($schoolId)
        <form method="GET" action="{{ route('admin.distribusi.create') }}" class="mt-5 flex flex-col gap-3">
            <input type="hidden" name="kind" value="{{ $kind->value }}">
            <input type="hidden" name="school_id" value="{{ $schoolId }}">
            <x-admin.card title="Pertemuan terkait (terbit, mulai hari ini)">
                <div class="flex flex-col">
                    @forelse ($meetings as $m)
                        <label class="flex min-h-[44px] items-center gap-3">
                            <input type="checkbox" name="meeting_ids[]" value="{{ $m->id }}" @checked(in_array($m->id, $meetingIds, true)) class="size-4 accent-royal">
                            <span class="tabular-nums">{{ $m->date->format('d/m/Y') }} {{ substr($m->starts_at, 0, 5) }}–{{ substr($m->ends_at, 0, 5) }} · {{ $m->group?->label() }}</span>
                        </label>
                    @empty
                        <p class="text-muted">Belum ada Pertemuan terbit di sekolah ini.</p>
                    @endforelse
                </div>
            </x-admin.card>
            <div><x-admin.button type="submit">Tampilkan unit yang tersedia</x-admin.button></div>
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

            <x-admin.card :title="'Unit perangkat ('.($kind->isDelivery() ? 'Tersedia' : 'Terdistribusi di sekolah ini').')'">
                <div class="flex flex-col">
                    @forelse ($devices as $d)
                        <label class="flex min-h-[44px] items-center gap-3">
                            <input type="checkbox" name="device_ids[]" value="{{ $d->id }}" @checked(in_array($d->id, array_map('intval', (array) old('device_ids')), true)) class="size-4 accent-royal">
                            <span>{{ $d->asset_code }} · {{ $d->type?->name }} {{ $d->brand }} {{ $d->model_name }}</span>
                        </label>
                    @empty
                        <p class="text-muted">{{ $meetingIds || ! $kind->isDelivery() ? 'Tidak ada unit yang memenuhi syarat.' : 'Pilih Pertemuan lalu tampilkan unit.' }}</p>
                    @endforelse
                </div>
            </x-admin.card>

            <x-admin.field label="Kurir">
                <select name="courier_id" required class="admin-control">@foreach ($couriers as $c)<option value="{{ $c->id }}" @selected((int) old('courier_id') === $c->id)>{{ $c->name }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.field label="Waktu tugas">
                <input type="datetime-local" name="scheduled_at_input" class="admin-control tabular-nums" required oninput="this.form.scheduled_at.value=this.value.replace('T',' ')">
                <input type="hidden" name="scheduled_at" value="{{ old('scheduled_at') }}">
            </x-admin.field>
            <x-admin.field label="Catatan (opsional)">
                <textarea name="note" rows="2" maxlength="1000" class="admin-control h-auto py-2.5">{{ old('note') }}</textarea>
            </x-admin.field>
            <div class="flex gap-3 max-md:flex-col-reverse">
                <x-admin.button :href="route('admin.distribusi')">Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Tugaskan</x-admin.button>
            </div>
        </form>
    @endif
</x-layouts.admin>
