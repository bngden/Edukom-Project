<x-layouts.admin title="Tinjau Sanggahan">
    <a class="underline" href="{{ route('admin.sanggahan') }}">← Kembali ke daftar</a>
    <h2 class="mt-3 text-xl font-semibold">{{ $o->tutor->name }} · {{ $o->period->starts_on->translatedFormat('F Y') }}</h2>
    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <div class="mt-3 flex flex-wrap gap-2">
        <x-chip :tone="$o->status->tone()">{{ $o->status->label() }}</x-chip>
        <x-chip tone="neutral">{{ $o->subject->label() }}</x-chip>
        @if ($overdue)<x-chip tone="danger">Lewat batas tanggapan</x-chip>@endif
    </div>
    <dl class="mt-4 grid gap-2">
        <div><dt class="font-medium">Alasan</dt><dd>{{ $o->reason }}</dd></div>
        <div><dt class="font-medium">Bukti</dt><dd>{{ $o->evidence_note ?? '—' }}</dd></div>
        @if ($o->extra_info)<div><dt class="font-medium">Informasi tambahan dari tentor</dt><dd>{{ $o->extra_info }}</dd></div>@endif
        <div><dt class="font-medium">Slip yang disanggah</dt><dd>Versi {{ $o->slip->version }} · Rp{{ number_format($o->slip->total, 0, ',', '.') }}</dd></div>
        <div><dt class="font-medium">Batas tanggapan</dt><dd>{{ $o->due_at->format('d/m/Y') }}</dd></div>
        @if ($o->decision_note)<div><dt class="font-medium">Catatan Admin</dt><dd>{{ $o->decision_note }}</dd></div>@endif
        @if ($o->proposed_amount !== null)<div><dt class="font-medium">Usulan penyesuaian</dt><dd>Rp{{ number_format($o->proposed_amount, 0, ',', '.') }} pada periode {{ $o->targetPeriod->starts_on->translatedFormat('F Y') }}</dd></div>@endif
    </dl>
    @if (in_array($o->status->value, ['pending', 'info_requested'], true))
        <form method="POST" action="{{ route('admin.sanggahan.respond', $o) }}" class="mt-6 flex max-w-xl flex-col gap-3">
            @csrf
            <label class="flex flex-col gap-1.5"><span class="font-medium">Tanggapan</span>
                <select name="decision" class="field"><option value="request_info">Minta informasi tambahan</option><option value="reject">Tolak</option><option value="accept">Terima dan usulkan penyesuaian kepada Owner</option></select></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Nominal usulan (rupiah, hanya bila diterima)</span><input type="number" name="amount" class="field"></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Catatan</span><textarea name="note" rows="3" class="field" required maxlength="2000"></textarea></label>
            <button type="submit" class="btn btn-primary">Simpan tanggapan</button>
        </form>
    @endif
</x-layouts.admin>
