@php
    use App\Enums\PayrollPeriodStatus;
    use App\Support\Format;

    $awaiting = $period->status === PayrollPeriodStatus::AwaitingApproval;
    $deciding = in_array($period->status, [PayrollPeriodStatus::AwaitingApproval, PayrollPeriodStatus::PartiallyApproved], true);
    $total = (int) $summary['rows']->sum('total');
@endphp
<x-layouts.owner :title="'Honorarium '.$period->starts_on->translatedFormat('F Y')">
    <a href="{{ route('owner.honorarium') }}" class="inline-flex items-center gap-1 text-muted hover:text-ink"><x-icon name="chevron_left" class="size-4" /> Kembali ke daftar</a>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <h2 class="text-[20px] leading-7 font-semibold">{{ $period->starts_on->translatedFormat('F Y') }}</h2>
        <x-chip :tone="$deciding ? 'warning' : ($period->status === PayrollPeriodStatus::Rejected ? 'danger' : 'success')">{{ $period->status->label() }}</x-chip>
    </div>
    <p class="text-muted">Diajukan {{ Format::dateTime($run->submitted_at) }} · {{ $summary['rows']->count() }} tentor · total <strong class="text-ink">{{ Format::rupiah($total) }}</strong></p>

    @if ($run->decided_at && $period->status === PayrollPeriodStatus::Approved)
        <p class="mt-2">Seluruh tentor disetujui {{ Format::dateTime($run->decided_at) }}@if ($run->decider) oleh {{ $run->decider->name }}@endif. Slip sudah diterbitkan kepada tentor.</p>
    @endif
    @if ($period->status === PayrollPeriodStatus::Rejected && $run->rejection_reason)
        <x-admin.alert class="mt-4">Ditolak: {{ $run->rejection_reason }}</x-admin.alert>
    @endif

    <h3 class="mt-6 font-semibold">Ringkasan per tentor</h3>
    <p class="text-caption text-muted">Nilai tidak dapat diubah Owner. Bila ada yang keliru, tolak dengan alasan agar Admin memperbaikinya.</p>
    <form id="pilih" method="POST" action="{{ route('owner.honorarium.approve-tutors', $month) }}">@csrf</form>
    <x-admin.table class="mt-3" :heads="['Tentor', 'Komponen', 'Penyesuaian', 'Total', 'Peringatan', 'Keputusan']" :right="[2,3]">
                @foreach ($summary['rows'] as $r)
                    @php $ok = in_array($r['tutor_id'], $approved, true); @endphp
                    <tr>
                        <x-admin.td label="Tentor" lead strong><span class="inline-flex items-center gap-3">@if ($deciding) @unless ($ok)<input class="size-5 accent-royal" type="checkbox" form="pilih" name="tutor_ids[]" value="{{ $r['tutor_id'] }}" aria-label="Pilih {{ $r['tutor'] }}">@endunless @endif <a class="font-semibold text-royal hover:underline" href="{{ route('owner.honorarium.tutor', [$month, $r['tutor_id']]) }}">{{ $r['tutor'] }}</a></span></x-admin.td>
                        <x-admin.td label="Komponen">@foreach ($r['components'] as $c)<span class="block md:whitespace-nowrap">{{ $c['name'] }} ×{{ $c['quantity'] }} <span class="text-muted">({{ Format::rupiah($c['amount']) }})</span></span>@endforeach</x-admin.td>
                        <x-admin.td label="Penyesuaian" class="md:text-right">{{ Format::rupiah($r['adjustments']) }}</x-admin.td>
                        <x-admin.td label="Total" class="md:text-right" strong>{{ Format::rupiah($r['total']) }}</x-admin.td>
                        <x-admin.td label="Peringatan">@forelse ($r['warnings'] as $w)<x-chip tone="warning">{{ $w }}</x-chip> @empty — @endforelse</x-admin.td>
                        <x-admin.td label="Keputusan">@if ($ok)<x-chip tone="success">Disetujui</x-chip>@if (! in_array($r['tutor_id'], $paid, true))<button type="button" class="ml-2 inline-flex min-h-[44px] items-center text-[13px] font-medium text-danger hover:underline" data-dialog-open="batal-{{ $r['tutor_id'] }}" commandfor="batal-{{ $r['tutor_id'] }}" command="show-modal">Batalkan</button>@endif @elseif ($period->status === PayrollPeriodStatus::Rejected)<x-chip tone="danger">Dikembalikan</x-chip>@else<x-chip tone="warning">Menunggu</x-chip>@endif</x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>

    @if ($deciding)
        <div class="mt-6 flex flex-wrap gap-3">
            <button type="submit" form="pilih" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-pending-label="Menyimpan…">Setujui tentor terpilih</button>
            <form method="POST" action="{{ route('owner.honorarium.approve', $month) }}">@csrf<button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Setujui {{ $awaiting ? 'semua' : 'sisanya' }}</button></form>
            @if ($awaiting)<button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-dialog-open="tolak" commandfor="tolak" command="show-modal">Tolak</button>@endif
        </div>
    @endif
    @if ($awaiting)
        <dialog id="tolak" aria-labelledby="judul-tolak" class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-card border border-line bg-white p-0 backdrop:bg-ink/50 max-md:mb-0 max-md:w-full max-md:max-w-none max-md:rounded-b-none">
            <form method="POST" action="{{ route('owner.honorarium.reject', $month) }}" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                <h2 id="judul-tolak" class="text-[18px] leading-[26px] font-semibold">Tolak honorarium</h2>
                <p class="text-muted">Honorarium dikembalikan kepada Admin untuk diperbaiki dan diajukan ulang.</p>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan penolakan</span>
                    <textarea name="reason" required rows="3" maxlength="2000" class="field"></textarea></label>
                <div class="flex justify-end gap-3">
                    <button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-dialog-close>Batal</button>
                    <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Tolak</button>
                </div>
            </form>
        </dialog>
    @endif
    @foreach ($summary['rows'] as $r)
        @if (in_array($r['tutor_id'], $approved, true) && ! in_array($r['tutor_id'], $paid, true))
            <dialog id="batal-{{ $r['tutor_id'] }}" aria-labelledby="judul-batal-{{ $r['tutor_id'] }}" class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-card border border-line bg-white p-0 backdrop:bg-ink/50 max-md:mb-0 max-md:w-full max-md:max-w-none max-md:rounded-b-none">
                <form method="POST" action="{{ route('owner.honorarium.revoke', [$month, $r['tutor_id']]) }}" class="flex flex-col gap-4 p-6" novalidate>
                    @csrf
                    <h2 id="judul-batal-{{ $r['tutor_id'] }}" class="text-[18px] leading-[26px] font-semibold">Batalkan persetujuan {{ $r['tutor'] }}</h2>
                    <p class="text-muted">Slip yang sudah terbit ditarik dan honorarium kembali menunggu keputusan. Tidak dapat dibatalkan bila sudah ada pembayaran tercatat.</p>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan pembatalan</span>
                        <textarea name="reason" required rows="3" maxlength="2000" class="field"></textarea></label>
                    <div class="flex justify-end gap-3">
                        <button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-dialog-close>Tutup</button>
                        <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Batalkan persetujuan</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endforeach
</x-layouts.owner>
