<x-layouts.admin title="Laporan Kendala">
    <p class="max-w-[72ch] text-muted">
        Verifikasi laporan kerusakan atau kendala perangkat dari Tentor dan Kurir. Perangkat yang dilaporkan berstatus Rusak sampai laporan diputuskan.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.laporan-kendala') }}" class="mt-5 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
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
            <span class="font-medium">Sekolah</span>
            <select name="school_id" class="field">
                <option value="">Semua</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}" @selected((int) $filters['school_id'] === $school->id)>{{ $school->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Dari tanggal</span>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="field">
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Sampai tanggal</span>
            <input type="date" name="to" value="{{ $filters['to'] }}" class="field">
        </label>
        <label class="flex items-center gap-2 max-sm:col-span-2">
            <input type="checkbox" name="priority" value="1" @checked($filters['priority'])>
            <span>Lewat batas verifikasi</span>
        </label>
        <button type="submit" class="btn btn-secondary max-sm:col-span-2">Saring</button>
    </form>

    @if ($reports->isEmpty())
        <p class="mt-6 rounded-card border border-line px-6 py-12 text-center text-muted">{{ array_filter($filters) ? 'Tidak ada laporan yang cocok.' : 'Belum ada laporan kendala.' }}</p>
    @else
        <ul class="mt-6 divide-y divide-line rounded-card border border-line">
            @foreach ($reports as $r)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.laporan-kendala.show', $r) }}" class="font-semibold text-primary">{{ $r->number }}</a>
                        <p class="text-muted">{{ $r->device->asset_code }} · {{ $r->category->name }} · {{ $r->school?->name ?? 'Kantor Edukom' }}</p>
                        <p class="text-muted">Dilaporkan {{ $r->reported_at->translatedFormat('j M Y H:i') }} oleh {{ $r->reporter->name }}</p>
                    </div>
                    <x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip>
                    @if (\App\Domain\Inventory\DeviceIssues::isOverdue($r))
                        <x-chip tone="danger">Lewat batas verifikasi</x-chip>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $reports->links() }}</div>
    @endif

    <h2 class="mt-10 text-lg font-semibold">Buat laporan</h2>
    <form method="POST" action="{{ route('admin.laporan-kendala.store') }}" enctype="multipart/form-data" class="mt-3 grid max-w-xl gap-3">
        @csrf
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Perangkat</span>
            <select name="device_id" class="field" required>
                <option value="">Pilih perangkat</option>
                @foreach ($devices as $d)
                    <option value="{{ $d->id }}">{{ $d->asset_code }} — {{ $d->brand }} {{ $d->model_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Kategori</span>
            <select name="category_id" class="field" required>
                <option value="">Pilih kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Uraian</span>
            <textarea name="description" rows="3" class="field" required maxlength="2000"></textarea>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Foto (opsional, JPG/PNG maks. 5 MB)</span>
            <input type="file" name="photo" accept="image/jpeg,image/png" class="field">
        </label>
        <div><button type="submit" class="btn btn-primary">Kirim laporan</button></div>
    </form>
</x-layouts.admin>
