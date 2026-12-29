@php use App\Support\Format; @endphp
<x-layouts.owner title="Persetujuan Honorarium">
    <p class="text-muted">{{ $pending ? "{$pending} periode menunggu keputusan" : 'Tidak ada periode yang menunggu keputusan' }}</p>

    @if ($rows->isEmpty())
        <div class="mt-6 flex flex-col items-center gap-3 rounded-card border border-line bg-white px-6 py-12 text-center">
            <x-icon name="payments" class="size-10 text-muted" />
            <p class="text-muted">Belum ada honorarium yang diajukan Admin.</p>
        </div>
    @else
        <ul class="mt-6 divide-y divide-line rounded-card border border-line bg-white">
            @foreach ($rows as $r)
                <li>
                    <a href="{{ route('owner.honorarium.show', $r['period']->starts_on->format('Y-m')) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 hover:bg-canvas">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $r['period']->starts_on->translatedFormat('F Y') }}</p>
                            <p class="text-caption text-muted">{{ $r['tutors'] }} tentor · total {{ Format::rupiah($r['total']) }}@if ($r['warnings']) · {{ $r['warnings'] }} peringatan @endif</p>
                        </div>
                        <x-chip :tone="$r['period']->status === \App\Enums\PayrollPeriodStatus::AwaitingApproval ? 'warning' : ($r['period']->status === \App\Enums\PayrollPeriodStatus::Rejected ? 'danger' : 'success')">{{ $r['period']->status->label() }}</x-chip>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.owner>
