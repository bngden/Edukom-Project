<x-layouts.admin title="Detail Presensi">
    <p><a class="underline" href="{{ route('admin.presensi', ['date' => $a->meeting->date->toDateString()]) }}">← Kembali ke presensi harian</a></p>
    <h2 class="mt-3 font-semibold">{{ $a->tutor->name }} · {{ $a->meeting->school->name }}</h2>
    <p class="text-muted">{{ $a->meeting->date->translatedFormat('l, j F Y') }} · {{ $a->meeting->timeLabel() }} · {{ $a->meeting->program->name }} · {{ $a->meeting->group->name }}</p>
    <div class="mt-2 flex flex-wrap gap-2">
        <x-chip :tone="$a->status->tone()">{{ $a->status->label() }}</x-chip>
        @foreach ($flags as $f)<x-chip tone="warning">{{ $labels[$f] }}</x-chip>@endforeach
    </div>
    <p class="mt-3">Masuk: {{ $a->check_in_at?->format('H:i') ?? '—' }} · Pulang: {{ $a->check_out_at?->format('H:i') ?? '—' }}</p>

    @if ($a->late_reason)<p class="mt-2">Alasan terlambat dari tentor: {{ $a->late_reason }}</p>@endif
    @if ($a->status_note)<p class="mt-2">Catatan status: {{ $a->status_note }}</p>@endif
    <p class="mt-2">Laporan Pertemuan: {{ $report ? $report['status'].' (dikirim '.$report['submitted_at'].')' : 'belum ada' }}</p>
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <form method="POST" action="{{ route('admin.presensi.decide', $a) }}" class="mt-4 grid max-w-xl gap-3">
        @csrf
        <input type="hidden" name="expected_status" value="{{ $a->status->value }}">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Keputusan</span><select name="decision" class="field"><option value="valid">Sah</option><option value="invalid">Tidak Sah</option></select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Catatan</span><textarea name="note" class="field" rows="2" maxlength="2000" required></textarea></label>
        <div><button type="submit" class="btn btn-primary">Simpan keputusan</button></div>
    </form>

    <h3 class="mt-6 font-semibold">Catatan percobaan presensi</h3>
    @if ($attempts->isEmpty())
        <p class="mt-2 text-muted">Belum ada percobaan tercatat.</p>
    @else
        <ul class="mt-2 divide-y divide-line rounded-card border border-line">
            @foreach ($attempts as $t)
                <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                    <span>{{ $t->attempted_at->format('H:i:s') }}</span>
                    <span>{{ $t->type === 'in' ? 'Masuk' : 'Pulang' }}</span>
                    <x-chip :tone="$t->accepted ? 'success' : 'danger'">{{ $t->accepted ? 'Diterima' : 'Ditolak' }}</x-chip>
                    @if (! $t->accepted)<span>{{ $t->reject_reason }}</span>@endif
                    <span class="text-muted">akurasi {{ $t->accuracy_meters ?? '—' }} m · jarak {{ $t->distance_meters ?? '—' }} m</span>
                </li>
            @endforeach
        </ul>
    @endif
    @include('admin.partials.history', ['type' => (new \App\Models\Attendance)->getMorphClass(), 'id' => $a->id])
</x-layouts.admin>
