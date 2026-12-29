@php
    use App\Enums\PayrollPeriodStatus;
    use App\Support\Format;

    $awaiting = $period->status === PayrollPeriodStatus::AwaitingApproval;
    $deciding = in_array($period->status, [PayrollPeriodStatus::AwaitingApproval, PayrollPeriodStatus::PartiallyApproved], true);
    $total = (int) $summary['rows']->sum('total');
    $rowsApproved = $summary['rows']->filter(fn ($x) => in_array($x['tutor_id'], $approved, true));
    $rowsWaiting = $summary['rows']->reject(fn ($x) => in_array($x['tutor_id'], $approved, true));
    $withWarning = $summary['rows']->filter(fn ($x) => count($x['warnings']) > 0)->count();
    $anyWarning = $withWarning > 0;
    $signed = fn (int $v) => ($v < 0 ? '−' : ($v > 0 ? '+' : '')).Format::rupiah(abs($v));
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

    <dl class="mt-6 grid grid-cols-2 gap-3 [&_div]:min-w-0 [&_dt]:min-h-8 [&_dt]:leading-4 lg:grid-cols-4">
        <div class="rounded-card border border-line bg-white p-4">
            <dt class="text-caption text-muted">Total diajukan</dt>
            <dd class="mt-1 text-[17px] leading-7 font-semibold tabular-nums sm:text-[20px]">{{ Format::rupiah($total) }}</dd>
            <dd class="text-caption text-muted tabular-nums">{{ $summary['rows']->count() }} tentor</dd>
        </div>
        <div class="rounded-card border border-line bg-white p-4">
            <dt class="text-caption text-muted">Sudah disetujui</dt>
            <dd class="mt-1 text-[17px] leading-7 font-semibold text-success tabular-nums sm:text-[20px]">{{ Format::rupiah((int) $rowsApproved->sum('total')) }}</dd>
            <dd class="text-caption text-muted tabular-nums">{{ $rowsApproved->count() }} tentor</dd>
        </div>
        <div class="rounded-card border border-line bg-white p-4">
            <dt class="text-caption text-muted">Menunggu keputusan</dt>
            <dd @class(['mt-1 text-[17px] leading-7 font-semibold tabular-nums sm:text-[20px]', 'text-warning' => $rowsWaiting->isNotEmpty()])>{{ Format::rupiah((int) $rowsWaiting->sum('total')) }}</dd>
            <dd class="text-caption text-muted tabular-nums">{{ $rowsWaiting->count() }} tentor</dd>
        </div>
        <div class="rounded-card border border-line bg-white p-4">
            <dt class="text-caption text-muted">Perlu dicek</dt>
            <dd @class(['mt-1 text-[17px] leading-7 font-semibold tabular-nums sm:text-[20px]', 'text-danger' => $anyWarning])>{{ $withWarning }} tentor</dd>
            <dd class="text-caption text-muted">{{ $anyWarning ? 'Ada peringatan pada rinciannya' : 'Tanpa peringatan' }}</dd>
        </div>
    </dl>

    <div class="mt-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
        <div>
            <h3 class="font-semibold">Ringkasan per tentor</h3>
            <p class="text-caption text-muted">Nilai tidak dapat diubah Owner. Bila ada yang keliru, tolak dengan alasan agar Admin memperbaikinya.</p>
        </div>
        @if ($deciding && $rowsWaiting->isNotEmpty())
            <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-[14px] font-medium">
                <input type="checkbox" id="pilih-semua" class="size-5 accent-royal"> Pilih semua yang menunggu
            </label>
        @endif
    </div>
    <form id="pilih" method="POST" action="{{ route('owner.honorarium.approve-tutors', $month) }}">@csrf</form>
    <x-admin.table class="mt-3" :heads="$anyWarning ? ['Tentor', 'Komponen', 'Penyesuaian', 'Total', 'Peringatan', 'Keputusan'] : ['Tentor', 'Komponen', 'Penyesuaian', 'Total', 'Keputusan']" :right="[2,3]">
                @foreach ($summary['rows'] as $r)
                    @php $ok = in_array($r['tutor_id'], $approved, true); @endphp
                    <tr @class(['align-top', 'bg-canvas/60' => ! $ok && $deciding])>
                        <x-admin.td label="Tentor" lead strong class="align-top">
                            <span class="inline-flex items-start gap-3">
                                @if ($deciding)
                                    @unless ($ok)<input type="checkbox" form="pilih" name="tutor_ids[]" value="{{ $r['tutor_id'] }}" aria-label="Pilih {{ $r['tutor'] }}" class="mt-0.5 size-5 shrink-0 accent-royal">@else<span class="size-5 shrink-0" aria-hidden="true"></span>@endunless
                                @endif
                                <a class="font-semibold text-royal hover:underline" href="{{ route('owner.honorarium.tutor', [$month, $r['tutor_id']]) }}">{{ $r['tutor'] }}</a>
                            </span>
                        </x-admin.td>
                        <x-admin.td label="Komponen" class="align-top max-md:flex-col max-md:items-stretch max-md:gap-1.5">
                            <ul class="w-full min-w-[240px] max-md:min-w-0 md:max-w-[340px]">
                                @foreach ($r['components'] as $c)
                                    <li class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-4 py-0.5 text-left tabular-nums">
                                        <span>{{ $c['name'] }} <span class="text-muted">×{{ $c['quantity'] }}</span></span>
                                        <span class="text-right">{{ Format::rupiah($c['amount']) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </x-admin.td>
                        <x-admin.td label="Penyesuaian" class="align-top tabular-nums md:text-right">
                            <span @class(['text-danger' => $r['adjustments'] < 0, 'text-success' => $r['adjustments'] > 0, 'text-muted' => $r['adjustments'] === 0])>{{ $r['adjustments'] === 0 ? '—' : $signed($r['adjustments']) }}</span>
                        </x-admin.td>
                        <x-admin.td label="Total" strong class="align-top text-[15px] tabular-nums md:text-right">{{ Format::rupiah($r['total']) }}</x-admin.td>
                        @if ($anyWarning)
                            <x-admin.td label="Peringatan" class="align-top"><span class="flex flex-wrap gap-1.5">@forelse ($r['warnings'] as $w)<x-chip tone="warning">{{ $w }}</x-chip>@empty<span class="text-muted">—</span>@endforelse</span></x-admin.td>
                        @endif
                        <x-admin.td label="Keputusan" class="align-top">@if ($ok)<x-chip tone="success">Disetujui</x-chip>@if (! in_array($r['tutor_id'], $paid, true))<button type="button" class="ml-2 inline-flex min-h-[44px] items-center text-[13px] font-medium text-danger hover:underline" data-dialog-open="batal-{{ $r['tutor_id'] }}" commandfor="batal-{{ $r['tutor_id'] }}" command="show-modal">Batalkan</button>@endif @elseif ($period->status === PayrollPeriodStatus::Rejected)<x-chip tone="danger">Dikembalikan</x-chip>@else<x-chip tone="warning">Menunggu</x-chip>@endif</x-admin.td>
                    </tr>
                @endforeach
                <tr class="max-md:hidden font-semibold">
                    <x-admin.td label="" strong class="border-t-2 border-line bg-canvas">Jumlah ({{ $summary['rows']->count() }} tentor)</x-admin.td>
                    <x-admin.td label="" class="border-t-2 border-line bg-canvas"></x-admin.td>
                    <x-admin.td label="" class="border-t-2 border-line bg-canvas tabular-nums md:text-right">{{ $signed((int) $summary['rows']->sum('adjustments')) }}</x-admin.td>
                    <x-admin.td label="" strong class="border-t-2 border-line bg-canvas text-[15px] tabular-nums md:text-right">{{ Format::rupiah($total) }}</x-admin.td>
                    @if ($anyWarning)<x-admin.td label="" class="border-t-2 border-line bg-canvas"></x-admin.td>@endif
                    <x-admin.td label="" class="border-t-2 border-line bg-canvas"></x-admin.td>
                </tr>
            </x-admin.table>

    @if ($deciding)
        <div class="sticky bottom-[76px] z-10 mt-4 flex flex-wrap items-center gap-3 rounded-card border border-line bg-white p-3 md:bottom-4">
            <p class="mr-auto px-2 text-[14px] max-md:w-full text-muted tabular-nums"><strong id="jumlah-dipilih" class="text-ink">0</strong> tentor dipilih</p>
            <button type="submit" form="pilih" id="setujui-terpilih" disabled class="max-md:w-full inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-pending-label="Menyimpan…">Setujui tentor terpilih</button>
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
    @if ($deciding)
        <script>
            (() => {
                const boxes = () => [...document.querySelectorAll('input[name="tutor_ids[]"]')];
                const all = document.getElementById('pilih-semua');
                const out = document.getElementById('jumlah-dipilih');
                const sync = () => {
                    const b = boxes(), n = b.filter((x) => x.checked).length;
                    if (out) out.textContent = n;
                    const go = document.getElementById('setujui-terpilih'); if (go) go.disabled = n === 0;
                    if (all) { all.checked = b.length > 0 && n === b.length; all.indeterminate = n > 0 && n < b.length; }
                };
                all?.addEventListener('change', () => { boxes().forEach((x) => { x.checked = all.checked; }); sync(); });
                boxes().forEach((x) => x.addEventListener('change', sync));
                sync();
            })();
        </script>
    @endif
</x-layouts.owner>
