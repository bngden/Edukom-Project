<x-layouts.admin title="Distribusi">
    <p class="max-w-[72ch] text-muted">
        Tugaskan Kurir mengantar atau menjemput perangkat ke sekolah, lalu pantau serah terimanya unit demi unit.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.distribusi') }}" class="mt-5 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Status</span>
            <select name="status" class="field">
                <option value="">Semua</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Jenis</span>
            <select name="kind" class="field">
                <option value="">Semua</option>
                @foreach ($kinds as $k)
                    <option value="{{ $k->value }}" @selected($filters['kind'] === $k->value)>{{ $k->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Sekolah</span>
            <select name="school_id" class="field">
                <option value="">Semua</option>
                @foreach ($schools as $s)
                    <option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Kurir</span>
            <select name="courier_id" class="field">
                <option value="">Semua</option>
                @foreach ($couriers as $c)
                    <option value="{{ $c->id }}" @selected((int) $filters['courier_id'] === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Dari</span>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="field">
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Sampai</span>
            <input type="date" name="to" value="{{ $filters['to'] }}" class="field">
        </label>
        <button type="submit" class="btn btn-secondary max-sm:col-span-2">Saring</button>
    </form>

    <div class="mt-4">
        <a href="{{ route('admin.distribusi.create') }}" class="btn btn-primary">Buat penugasan</a>
    </div>

    @if ($assignments->isEmpty())
        <p class="mt-6 rounded-card border border-line px-6 py-12 text-center text-muted">{{ array_filter($filters) ? 'Tidak ada penugasan yang cocok.' : 'Belum ada penugasan distribusi.' }}</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-card border border-line">
            @foreach ($assignments as $a)
                <li>
                    <a href="{{ route('admin.distribusi.show', $a) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 hover:bg-quiet">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $a->number }} · {{ $a->kind->label() }} · {{ $a->school->name }}</p>
                            <p class="text-caption text-muted">
                                {{ $a->scheduled_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} · Kurir {{ $a->courier->name }} · {{ $a->units_scanned }}/{{ $a->units_total }} unit dipindai
                            </p>
                        </div>
                        @if ($a->schedule_changed_at)
                            <x-chip tone="warning">Jadwal berubah</x-chip>
                        @endif
                        <x-chip :tone="$a->status->tone()">{{ $a->status->label() }}</x-chip>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $assignments->links() }}</div>
    @endif
</x-layouts.admin>
