@php
    use App\Enums\DistributionStatus;
    use App\Enums\DistributionUnitStatus;
@endphp
<x-layouts.admin :title="$a->number">
    <a href="{{ route('admin.distribusi') }}" class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline">&larr; Kembali ke daftar</a>

    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <h2 class="text-[20px] leading-7 font-semibold">{{ $a->kind->label() }} · {{ $a->school->name }}</h2>
        <x-admin.status :tone="$a->status->tone()">{{ $a->status->label() }}</x-admin.status>
    </div>
    <p class="mt-1 text-muted tabular-nums">{{ $a->scheduled_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} · Kurir {{ $a->courier->name }}{{ $a->note ? ' · '.$a->note : '' }}</p>
    @if ($a->cancel_reason)
        <p class="mt-1 text-[13px] text-muted">Alasan batal: {{ $a->cancel_reason }}</p>
    @endif

    @if ($a->schedule_changed_at)
        <x-admin.alert tone="warning" class="mt-4">
            {{ $a->schedule_change_note }} Sesuaikan penugasan (ubah waktu atau Kurir) atau tandai sudah ditinjau.
            <form method="POST" action="{{ route('admin.distribusi.schedule', $a) }}" class="mt-2">
                @csrf
                <x-admin.button type="submit">Tandai sudah ditinjau</x-admin.button>
            </form>
        </x-admin.alert>
    @endif

    <div class="mt-5 flex flex-col gap-5">
        <x-admin.card title="Pertemuan">
            <ul class="divide-y divide-line">
                @foreach ($a->meetings as $m)
                    <li class="py-2 tabular-nums">{{ $m->date->format('d/m/Y') }} {{ substr($m->starts_at, 0, 5) }}–{{ substr($m->ends_at, 0, 5) }} · {{ $m->group?->label() }}{{ $m->status->value === 'cancelled' ? ' (dibatalkan)' : '' }}</li>
                @endforeach
            </ul>
        </x-admin.card>

        <x-admin.card :title="'Unit ('.$a->units->where('status', DistributionUnitStatus::Scanned)->count().'/'.$a->units->where('status', '!=', DistributionUnitStatus::Removed)->count().' dipindai)'">
            <ul class="divide-y divide-line">
                @foreach ($a->units as $u)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium tabular-nums">{{ $u->device->asset_code }} · {{ $u->device->type?->name }}</p>
                            <p class="text-[13px] text-muted">
                                {{ $u->status->label() }}{{ $u->scanned_at ? ' · '.$u->scanned_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : '' }}{{ $u->photo_path ? ' · ada foto' : '' }}{{ $u->location_ok === false ? ' · lokasi tidak sesuai' : '' }}{{ $u->check_note ? ' · '.$u->check_note : '' }}{{ $u->lost_confirmed_at ? ' · dinyatakan hilang' : '' }}
                            </p>
                        </div>
                        @if ($a->status->isActive() && $u->status === DistributionUnitStatus::Pending)
                            <form method="POST" action="{{ route('admin.distribusi.units.remove', [$a, $u]) }}">
                                @csrf
                                <x-admin.button type="submit" variant="link-danger" class="min-h-[44px]">Keluarkan</x-admin.button>
                            </form>
                        @endif
                        @if ($u->status === DistributionUnitStatus::NotFound && ! $u->lost_confirmed_at)
                            <form method="POST" action="{{ route('admin.distribusi.units.lost', [$a, $u]) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="text" name="reason" required maxlength="500" placeholder="Alasan hilang" class="admin-control" aria-label="Alasan hilang">
                                <x-admin.button type="submit" variant="link-danger" class="min-h-[44px]">Nyatakan hilang</x-admin.button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-admin.card>

        @if ($a->status->isActive())
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.card title="Ganti Kurir">
                    <form method="POST" action="{{ route('admin.distribusi.courier', $a) }}" class="flex flex-col gap-3">
                        @csrf
                        <select name="courier_id" class="admin-control" aria-label="Kurir">@foreach ($couriers as $c)<option value="{{ $c->id }}" @selected($c->id === $a->courier_id)>{{ $c->name }}</option>@endforeach</select>
                        <input type="text" name="reason" maxlength="500" placeholder="Alasan (opsional)" class="admin-control" aria-label="Alasan">
                        <x-admin.button type="submit">Ganti</x-admin.button>
                    </form>
                </x-admin.card>
                @if ($a->status === DistributionStatus::Assigned)
                    <x-admin.card title="Batalkan penugasan">
                        <form method="POST" action="{{ route('admin.distribusi.cancel', $a) }}" class="flex flex-col gap-3">
                            @csrf
                            <input type="text" name="reason" required maxlength="500" placeholder="Alasan pembatalan" class="admin-control" aria-label="Alasan pembatalan">
                            <x-admin.button type="submit" variant="danger">Batalkan</x-admin.button>
                        </form>
                    </x-admin.card>
                @endif
            </div>
        @endif
    </div>
    @include('admin.partials.history', ['type' => 'distribution_assignment', 'id' => $a->id])
</x-layouts.admin>
