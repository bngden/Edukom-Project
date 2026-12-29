@php
    use App\Enums\ObjectionStatus;
    use App\Support\Format;

    $open = $o->status === ObjectionStatus::Proposed;
@endphp
<x-layouts.owner :title="'Usulan penyesuaian '.$o->tutor->name">
    <a href="{{ route('owner.penyesuaian') }}" class="inline-flex items-center gap-1 text-muted hover:text-ink"><x-icon name="chevron_left" class="size-4" /> Kembali ke daftar</a>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <h2 class="text-[20px] leading-7 font-semibold">{{ $o->tutor->name }} · {{ $o->period->starts_on->translatedFormat('F Y') }}</h2>
        <x-chip :tone="$o->status->tone()">{{ $o->status->label() }}</x-chip>
        <x-chip tone="neutral">{{ $o->subject->label() }}</x-chip>
    </div>

    <dl class="mt-4 grid gap-3">
        <div><dt class="font-medium">Alasan sanggahan tentor</dt><dd>{{ $o->reason }}</dd></div>
        <div><dt class="font-medium">Bukti</dt><dd>{{ $o->evidence_note ?? '—' }}</dd></div>
        @if ($o->extra_info)<div><dt class="font-medium">Informasi tambahan dari tentor</dt><dd>{{ $o->extra_info }}</dd></div>@endif
        <div><dt class="font-medium">Tanggapan Admin</dt><dd>{{ $o->decision_note ?? '—' }}</dd></div>
        <div><dt class="font-medium">Slip yang disanggah</dt><dd>Versi {{ $o->slip->version }} · {{ Format::rupiah((int) $o->slip->total) }}</dd></div>
        <div><dt class="font-medium">Usulan penyesuaian</dt><dd><strong>{{ Format::rupiah((int) $o->proposed_amount) }}</strong> ({{ $o->proposed_amount >= 0 ? 'penambahan' : 'pengurangan' }}), dicatat pada periode {{ $o->targetPeriod?->starts_on->translatedFormat('F Y') }}</dd></div>
        @if ($o->owner_decided_at)<div><dt class="font-medium">Keputusan Owner</dt><dd>{{ $o->status->label() }} {{ Format::dateTime($o->owner_decided_at) }}@if ($o->owner_note) — {{ $o->owner_note }}@endif</dd></div>@endif
    </dl>

    @if ($open)
        <form method="POST" action="{{ route('owner.penyesuaian.decide', $o) }}" class="mt-6 flex max-w-xl flex-col gap-3" novalidate>
            @csrf
            <label class="flex flex-col gap-1.5"><span class="font-medium">Keputusan</span>
                <select name="decision" class="field"><option value="approve">Setujui usulan</option><option value="reject">Tolak usulan</option></select></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Alasan</span>
                <textarea name="note" required rows="3" maxlength="2000" class="field">{{ old('note') }}</textarea></label>
            <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Simpan keputusan</button>
        </form>
    @endif
</x-layouts.owner>
