@php
    use App\Enums\DistributionStatus;
    use App\Enums\DistributionUnitStatus;
@endphp
<x-layouts.admin :title="$a->number">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <h2 class="text-[18px] leading-[26px] font-semibold">{{ $a->kind->label() }} · {{ $a->school->name }}</h2>
        <x-chip :tone="$a->status->tone()">{{ $a->status->label() }}</x-chip>
    </div>
    <p class="mt-1 text-muted">{{ $a->scheduled_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} · Kurir {{ $a->courier->name }}{{ $a->note ? ' · '.$a->note : '' }}</p>
    @if ($a->cancel_reason)
        <p class="mt-1 text-caption text-muted">Alasan batal: {{ $a->cancel_reason }}</p>
    @endif

    @if ($a->schedule_changed_at)
        <x-admin.alert tone="warning" class="mt-4">
            {{ $a->schedule_change_note }} Sesuaikan penugasan (ubah waktu atau Kurir) atau tandai sudah ditinjau.
            <form method="POST" action="{{ route('admin.distribusi.schedule', $a) }}" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-secondary h-9 px-3">Tandai sudah ditinjau</button>
            </form>
        </x-admin.alert>
    @endif

    <h3 class="mt-6 font-medium">Pertemuan</h3>
    <ul class="mt-2 list-disc pl-5 text-muted">
        @foreach ($a->meetings as $m)
            <li>{{ $m->date->format('d/m/Y') }} {{ substr($m->starts_at, 0, 5) }}–{{ substr($m->ends_at, 0, 5) }} · {{ $m->group?->name }}{{ $m->status->value === 'cancelled' ? ' (dibatalkan)' : '' }}</li>
        @endforeach
    </ul>

    <h3 class="mt-6 font-medium">Unit ({{ $a->units->where('status', DistributionUnitStatus::Scanned)->count() }}/{{ $a->units->where('status', '!=', DistributionUnitStatus::Removed)->count() }} dipindai)</h3>
    <ul class="mt-2 divide-y divide-line rounded-card border border-line">
        @foreach ($a->units as $u)
            <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
                <div class="min-w-0 flex-1">
                    <p class="font-medium">{{ $u->device->asset_code }} · {{ $u->device->type?->name }}</p>
                    <p class="text-caption text-muted">
                        {{ $u->status->label() }}{{ $u->scanned_at ? ' · '.$u->scanned_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : '' }}{{ $u->photo_path ? ' · ada foto' : '' }}{{ $u->location_ok === false ? ' · lokasi tidak sesuai' : '' }}{{ $u->check_note ? ' · '.$u->check_note : '' }}{{ $u->lost_confirmed_at ? ' · dinyatakan hilang' : '' }}
                    </p>
                </div>
                @if ($a->status->isActive() && $u->status === DistributionUnitStatus::Pending)
                    <form method="POST" action="{{ route('admin.distribusi.units.remove', [$a, $u]) }}">
                        @csrf
                        <button type="submit" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Keluarkan</button>
                    </form>
                @endif
                @if ($u->status === DistributionUnitStatus::NotFound && ! $u->lost_confirmed_at)
                    <form method="POST" action="{{ route('admin.distribusi.units.lost', [$a, $u]) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="text" name="reason" required maxlength="500" placeholder="Alasan hilang" class="field">
                        <button type="submit" class="btn h-9 px-3 text-muted hover:bg-quiet hover:text-ink">Nyatakan hilang</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($a->status->isActive())
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <form method="POST" action="{{ route('admin.distribusi.courier', $a) }}" class="flex flex-col gap-2 rounded-card border border-line p-4">
                @csrf
                <span class="font-medium">Ganti Kurir</span>
                <select name="courier_id" class="field">
                    @foreach ($couriers as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $a->courier_id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="reason" maxlength="500" placeholder="Alasan (opsional)" class="field">
                <button type="submit" class="btn btn-secondary">Ganti</button>
            </form>
            @if ($a->status === DistributionStatus::Assigned)
                <form method="POST" action="{{ route('admin.distribusi.cancel', $a) }}" class="flex flex-col gap-2 rounded-card border border-line p-4">
                    @csrf
                    <span class="font-medium">Batalkan penugasan</span>
                    <input type="text" name="reason" required maxlength="500" placeholder="Alasan pembatalan" class="field">
                    <button type="submit" class="btn btn-secondary">Batalkan</button>
                </form>
            @endif
        </div>
    @endif
    <p class="mt-6"><a class="underline" href="{{ route('admin.distribusi') }}">Kembali ke daftar</a></p>
    @include('admin.partials.history', ['type' => 'distribution_assignment', 'id' => $a->id])
</x-layouts.admin>
