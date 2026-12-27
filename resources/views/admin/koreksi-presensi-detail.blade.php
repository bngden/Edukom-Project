<x-layouts.admin title="Tinjau Koreksi Presensi">
    <p><a class="underline" href="{{ route('admin.koreksi-presensi') }}">← Kembali</a></p>
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <h2 class="mt-3 font-semibold">{{ $c->tutor->name }} · {{ $c->kind->label() }}</h2>
    <p class="text-muted">{{ $c->meeting->school->name }} · {{ $c->meeting->date->translatedFormat('l, j F Y') }} · {{ $c->meeting->timeLabel() }} · {{ $c->meeting->program->name }} · {{ $c->meeting->group->name }}</p>
    <div class="mt-2 flex flex-wrap gap-2">
        <x-chip :tone="$c->status->tone()">{{ $c->status->label() }}</x-chip>
        @if ($c->school_sheet_attached)<x-chip tone="info">Ada lembar presensi fisik sekolah</x-chip>@endif
    </div>
    <h3 class="mt-5 font-semibold">Alasan</h3>
    <p>{{ $c->reason }}</p>
    @if ($c->extra_info)<h3 class="mt-3 font-semibold">Informasi tambahan dari tentor</h3><p>{{ $c->extra_info }}</p>@endif
    <h3 class="mt-5 font-semibold">Data presensi asli</h3>
    <p>Masuk: {{ $c->attendance?->check_in_at?->format('H:i') ?? '—' }} · Pulang: {{ $c->attendance?->check_out_at?->format('H:i') ?? '—' }}
        @if ($c->attendance?->corrected_check_out_at) · Pulang koreksi: {{ $c->attendance->corrected_check_out_at->format('H:i') }} @endif</p>
    <h3 class="mt-5 font-semibold">Catatan percobaan presensi</h3>
    @forelse ($attempts as $t)
        <p>{{ $t->attempted_at->format('H:i:s') }} · {{ $t->type === 'in' ? 'Masuk' : 'Pulang' }} · {{ $t->accepted ? 'Diterima' : 'Ditolak: '.$t->reject_reason }}</p>
    @empty
        <p class="text-muted">Belum ada percobaan tercatat.</p>
    @endforelse

    @if (in_array($c->status->value, ['pending', 'info_requested'], true))
        <form method="POST" action="{{ route('admin.koreksi-presensi.decide', $c) }}" class="mt-6 grid max-w-xl gap-3">
            @csrf
            <label class="flex flex-col gap-1.5"><span class="font-medium">Keputusan</span>
                <select name="decision" class="field" required>
                    <option value="accepted">Diterima</option><option value="rejected">Ditolak</option><option value="info_requested">Minta informasi tambahan</option>
                </select></label>
            @if ($c->kind->value === 'forgot_check_out')
                <label class="flex flex-col gap-1.5"><span class="font-medium">Jam pulang koreksi (bila diterima)</span><input type="text" name="corrected_check_out" class="field" placeholder="mis. 10.30"></label>
            @endif
            <label class="flex flex-col gap-1.5"><span class="font-medium">Catatan</span><textarea name="note" class="field" rows="3" maxlength="2000" required></textarea></label>
            <div><button type="submit" class="btn btn-primary">Simpan keputusan</button></div>
        </form>
    @else
        <p class="mt-6">Keputusan: <strong>{{ $c->status->label() }}</strong> · {{ $c->decision_note }}</p>
    @endif
</x-layouts.admin>
