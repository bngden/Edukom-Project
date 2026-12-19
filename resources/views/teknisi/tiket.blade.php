<x-layouts.lapangan title="Tiket Perbaikan" active="tiket" heading="Tiket perbaikan">
    <div class="flex flex-col gap-4">
        <form method="GET" action="{{ route('teknisi.tiket') }}" class="grid grid-cols-2 gap-3 rounded-card border border-line bg-white p-4">
            <label class="col-span-2 flex flex-col gap-1.5">
                <span class="font-medium">Status</span>
                <select name="status" class="field">
                    <option value="" @selected(! $filters['status'])>Perlu ditangani</option>
                    <option value="all" @selected($filters['status'] === 'all')>Semua</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-span-2 flex flex-col gap-1.5">
                <span class="font-medium">Perangkat</span>
                <input type="search" name="device" value="{{ $filters['device'] }}" maxlength="60" placeholder="Kode aset atau jenis" class="field">
            </label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Dari</span><input type="date" name="from" value="{{ $filters['from'] }}" class="field"></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Sampai</span><input type="date" name="to" value="{{ $filters['to'] }}" class="field"></label>
            @error('to')<p role="alert" class="col-span-2 text-caption text-danger">{{ $message }}</p>@enderror
            <div class="col-span-2 flex gap-2">
                <button class="btn btn-primary min-h-11 flex-1 justify-center">Terapkan</button>
                <a href="{{ route('teknisi.tiket') }}" class="btn btn-secondary min-h-11 justify-center">Atur ulang</a>
            </div>
        </form>

        <section aria-labelledby="daftar" class="flex flex-col gap-3">
            <h2 id="daftar" class="flex items-center gap-2 text-[16px] leading-6 font-extrabold tracking-tight"><span class="size-2 rounded-[2px] bg-royal" aria-hidden="true"></span>{{ $tickets->total() }} tiket</h2>
            @forelse ($tickets as $t)
                @include('teknisi.partials.kartu-tiket', ['t' => $t])
            @empty
                <p class="rounded-card border border-line bg-white px-4 py-4 text-muted">{{ ($filters['status'] ?? null) ? 'Tidak ada tiket yang cocok dengan filter.' : 'Tidak ada tiket yang perlu ditangani.' }}</p>
            @endforelse
            {{ $tickets->links() }}
        </section>
    </div>
</x-layouts.lapangan>
