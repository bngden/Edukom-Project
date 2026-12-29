<x-layouts.admin title="Detail Presensi">
    <a class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline" href="{{ route('admin.presensi', ['date' => $a->meeting->date->toDateString()]) }}">← Kembali ke presensi harian</a>
    <h2 class="text-[20px] leading-7 font-semibold">{{ $a->tutor->name }}</h2>
    <p class="text-muted tabular-nums">{{ $a->meeting->school->name }}, {{ $a->meeting->date->translatedFormat('l, j F Y') }}, {{ $a->meeting->timeLabel() }}, {{ $a->meeting->program->name }}, {{ $a->meeting->group->label() }}</p>
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_340px] lg:items-start">
        <div class="flex flex-col gap-5">
            <x-admin.card title="Presensi">
                <dl class="grid grid-cols-[140px_1fr] gap-x-4 gap-y-3 max-md:grid-cols-1 max-md:gap-y-1">
                    <dt class="text-muted">Status</dt><dd><x-admin.status :tone="$a->status->tone()">{{ $a->status->label() }}</x-admin.status></dd>
                    <dt class="text-muted">Penanda</dt><dd>{{ collect($flags)->map(fn ($f) => $labels[$f])->implode(', ') ?: '—' }}</dd>
                    <dt class="text-muted">Masuk</dt><dd class="tabular-nums">{{ $a->check_in_at?->format('H:i') ?? '—' }}</dd>
                    <dt class="text-muted">Pulang</dt><dd class="tabular-nums">{{ $a->check_out_at?->format('H:i') ?? '—' }}</dd>
                    @if ($a->late_reason)<dt class="text-muted">Alasan terlambat</dt><dd>{{ $a->late_reason }}</dd>@endif
                    @if ($a->status_note)<dt class="text-muted">Catatan status</dt><dd>{{ $a->status_note }}</dd>@endif
                    <dt class="text-muted">Laporan Pertemuan</dt><dd>{{ $report ? $report['status'].' (dikirim '.$report['submitted_at'].')' : 'belum ada' }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Percobaan presensi">
                @if ($attempts->isEmpty())
                    <p class="text-muted">Belum ada percobaan tercatat.</p>
                @else
                    <x-admin.table :heads="['Waktu', 'Jenis', 'Hasil', 'Akurasi', 'Jarak']">
                        @foreach ($attempts as $t)
                            <tr>
                                <x-admin.td label="Waktu" class="tabular-nums">{{ $t->attempted_at->format('H:i:s') }}</x-admin.td>
                                <x-admin.td label="Jenis">{{ $t->type === 'in' ? 'Masuk' : 'Pulang' }}</x-admin.td>
                                <x-admin.td label="Hasil">
                                    @if ($t->accepted) Diterima @else <span class="text-danger">Ditolak{{ $t->reject_reason ? ', '.$t->reject_reason : '' }}</span> @endif
                                </x-admin.td>
                                <x-admin.td label="Akurasi" class="tabular-nums">{{ $t->accuracy_meters ?? '—' }} m</x-admin.td>
                                <x-admin.td label="Jarak" class="tabular-nums">{{ $t->distance_meters ?? '—' }} m</x-admin.td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                @endif
            </x-admin.card>
        </div>

        <x-admin.card title="Keputusan">
            <form method="POST" action="{{ route('admin.presensi.decide', $a) }}" class="flex flex-col gap-4">
                @csrf
                <input type="hidden" name="expected_status" value="{{ $a->status->value }}">
                <fieldset class="flex flex-col">
                    <legend class="sr-only">Keputusan</legend>
                    <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="decision" value="valid" checked class="size-4 text-royal">Sah</label>
                    <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="decision" value="invalid" class="size-4 text-royal">Tidak Sah</label>
                </fieldset>
                <x-admin.field label="Catatan"><textarea name="note" rows="3" class="admin-control h-auto py-2.5" maxlength="2000" required></textarea></x-admin.field>
                <x-admin.button type="submit" variant="primary" class="w-full">Simpan keputusan</x-admin.button>
            </form>
        </x-admin.card>
    </div>
    @include('admin.partials.history', ['type' => (new \App\Models\Attendance)->getMorphClass(), 'id' => $a->id])
</x-layouts.admin>
