@php
    use App\Enums\ProcurementStatus;
    use App\Support\Format;

    $open = $r->isOpen();
    $decided = in_array($r->status, [ProcurementStatus::Approved, ProcurementStatus::Rejected], true);
@endphp
<x-layouts.owner :title="'Pengajuan '.$r->number">
    <a href="{{ route('owner.pengadaan') }}" class="inline-flex items-center gap-1 text-muted hover:text-ink"><x-icon name="chevron_left" class="size-4" /> Kembali ke daftar</a>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <h2 class="text-[20px] leading-7 font-semibold">{{ $r->number }}</h2>
        <x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip>
        @if ($receipt)
            <x-chip :tone="$receipt['status']->tone()">{{ $receipt['status']->label() }} ({{ $receipt['received'] }} dari {{ $receipt['approved'] }})</x-chip>
        @endif
    </div>
    <p class="text-muted">Diajukan {{ Format::dateTime($r->submitted_at) }}@if ($r->copiedFrom) · salinan dari {{ $r->copiedFrom->number }}@endif</p>
    @if ($r->note)
        <p class="mt-2">Catatan Admin: {{ $r->note }}</p>
    @endif

    @if ($r->attachments->isNotEmpty())
        <p class="mt-2">Lampiran:
            @foreach ($r->attachments as $a)
                <a class="underline" href="{{ route('owner.pengadaan.attachment', [$r, $a->id]) }}">{{ $a->original_name }}</a>{{ $loop->last ? '' : ' · ' }}
            @endforeach
        </p>
    @endif

    @if ($decided)
        <div class="mt-5 rounded-card border border-line bg-white px-5 py-4">
            <p class="font-medium">{{ $r->status->label() }} {{ Format::dateTime($r->decided_at) }}@if ($r->decider) oleh {{ $r->decider->name }}@endif</p>
            @if ($r->decision_note)
                <p class="mt-1">{{ $r->status === ProcurementStatus::Rejected ? 'Alasan penolakan' : 'Catatan' }}: {{ $r->decision_note }}</p>
            @endif
            <button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas mt-3" data-dialog-open="batal-keputusan" commandfor="batal-keputusan" command="show-modal">Batalkan keputusan</button>
        </div>
    @endif

    @if ($open)
        <form method="POST" action="{{ route('owner.pengadaan.approve', $r) }}" class="mt-6" novalidate>
            @csrf
            <h3 class="font-semibold">Kebutuhan dan keputusan</h3>
            <p class="text-caption text-muted">Isi jumlah disetujui (0 untuk tidak disetujui), spesifikasi, dan perkiraan anggaran per item. Penolakan memakai tombol di bawah dan bersifat final.</p>
            <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($r->items as $i)
                    <li class="flex flex-col gap-3 px-5 py-4">
                        <input type="hidden" name="items[{{ $i->id }}][id]" value="{{ $i->id }}">
                        <p><span class="font-medium">{{ $i->type->name }}</span> · diajukan {{ $i->quantity }}</p>
                        <p class="text-caption text-muted">Alasan: {{ $i->reason }}</p>
                        <div class="grid gap-3 sm:grid-cols-[120px_1fr_180px]">
                            <label class="flex flex-col gap-1.5"><span class="font-medium">Disetujui</span>
                                <input type="number" min="0" max="{{ $i->quantity }}" required name="items[{{ $i->id }}][approved_quantity]" value="{{ old("items.{$i->id}.approved_quantity", $i->quantity) }}" class="field"></label>
                            <label class="flex flex-col gap-1.5"><span class="font-medium">Spesifikasi</span>
                                <input maxlength="1000" name="items[{{ $i->id }}][specification]" value="{{ old("items.{$i->id}.specification") }}" placeholder="Mis. Laptop 14 inci, RAM 8 GB" class="field"></label>
                            <label class="flex flex-col gap-1.5"><span class="font-medium">Perkiraan anggaran (Rp)</span>
                                <input inputmode="numeric" name="items[{{ $i->id }}][estimated_budget]" value="{{ old("items.{$i->id}.estimated_budget") }}" class="field"></label>
                        </div>
                    </li>
                @endforeach
            </ul>
            <label class="mt-4 flex flex-col gap-1.5"><span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
                <textarea name="note" rows="2" maxlength="1000" class="field">{{ old('note') }}</textarea></label>
            <div class="mt-4 flex flex-wrap gap-3">
                <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Setujui</button>
                <button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-dialog-open="tolak" commandfor="tolak" command="show-modal">Tolak pengajuan</button>
            </div>
        </form>
    @else
        <h3 class="mt-6 font-semibold">Kebutuhan</h3>
        <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
            @foreach ($r->items as $i)
                <li class="px-5 py-4">
                    <p><span class="font-medium">{{ $i->type->name }}</span> · diajukan {{ $i->quantity }}@if ($r->status === ProcurementStatus::Approved) · disetujui {{ $i->approved_quantity }} · diterima {{ $received[$i->id] ?? 0 }}@endif</p>
                    <p class="text-caption text-muted">Alasan: {{ $i->reason }}</p>
                    @if ($r->status === ProcurementStatus::Approved && $i->approved_quantity)
                        <p class="text-caption">Spesifikasi: {{ $i->specification }}@if ($i->estimated_budget !== null) · Perkiraan anggaran {{ Format::rupiah($i->estimated_budget) }}@endif</p>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($r->status === ProcurementStatus::Approved)
            <p class="mt-3 font-medium">Total perkiraan anggaran: {{ Format::rupiah((int) $r->items->sum('estimated_budget')) }}</p>
        @endif
    @endif

    @if ($open)
        <dialog id="tolak" aria-labelledby="judul-tolak" class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-card border border-line bg-white p-0 backdrop:bg-ink/50 max-md:mb-0 max-md:w-full max-md:max-w-none max-md:rounded-b-none">
            <form method="POST" action="{{ route('owner.pengadaan.reject', $r) }}" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                <h2 id="judul-tolak" class="text-[18px] leading-[26px] font-semibold">Tolak pengajuan</h2>
                <p class="text-muted">Penolakan bersifat final. Admin dapat membuat pengajuan baru atau menyalin pengajuan ini.</p>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan penolakan</span>
                    <textarea name="reason" required rows="3" maxlength="1000" class="field"></textarea></label>
                <div class="flex justify-end gap-3">
                    <button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-dialog-close>Batal</button>
                    <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Tolak</button>
                </div>
            </form>
        </dialog>
    @endif

    @if ($decided)
        <dialog id="batal-keputusan" aria-labelledby="judul-batal" class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-card border border-line bg-white p-0 backdrop:bg-ink/50 max-md:mb-0 max-md:w-full max-md:max-w-none max-md:rounded-b-none">
            <form method="POST" action="{{ route('owner.pengadaan.revoke', $r) }}" class="flex flex-col gap-4 p-6" novalidate>
                @csrf
                <h2 id="judul-batal" class="text-[18px] leading-[26px] font-semibold">Batalkan keputusan</h2>
                <p class="text-muted">Pengajuan kembali berstatus Diajukan dan isian keputusan dikosongkan. Tidak dapat dibatalkan bila perangkat sudah diterima.</p>
                <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan pembatalan</span>
                    <textarea name="reason" required rows="3" maxlength="1000" class="field"></textarea></label>
                <div class="flex justify-end gap-3">
                    <button type="button" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas" data-dialog-close>Tutup</button>
                    <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Batalkan keputusan</button>
                </div>
            </form>
        </dialog>
    @endif
</x-layouts.owner>
