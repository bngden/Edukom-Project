<x-layouts.admin title="Tinjau Koreksi Presensi">
    <a class="inline-flex min-h-[44px] items-center text-[14px] font-medium text-royal hover:underline" href="{{ route('admin.koreksi-presensi') }}">← Kembali ke Koreksi Presensi</a>
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    <h2 class="text-[20px] leading-7 font-semibold">{{ $c->tutor->name }}</h2>
    <p class="text-muted tabular-nums">{{ $c->meeting->school->name }}, {{ $c->meeting->date->translatedFormat('l, j F Y') }}, {{ $c->meeting->timeLabel() }}, {{ $c->meeting->program->name }}, {{ $c->meeting->group->label() }}</p>

    <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_340px] lg:items-start">
        <div class="flex flex-col gap-5">
            <x-admin.card title="Pengajuan">
                <dl class="grid grid-cols-[160px_1fr] gap-x-4 gap-y-3 max-md:grid-cols-1 max-md:gap-y-1">
                    <dt class="text-muted">Jenis koreksi</dt><dd>{{ $c->kind->label() }}</dd>
                    <dt class="text-muted">Status</dt><dd><x-admin.status :tone="$c->status->tone()">{{ $c->status->label() }}</x-admin.status></dd>
                    <dt class="text-muted">Alasan</dt><dd>{{ $c->reason }}</dd>
                    <dt class="text-muted">Informasi tambahan</dt><dd>{{ $c->extra_info ?: '—' }}</dd>
                    <dt class="text-muted">Lembar presensi sekolah</dt><dd>{{ $c->school_sheet_attached ? 'Ada lembar presensi fisik sekolah' : 'Tidak ada' }}</dd>
                    @if (! in_array($c->status->value, ['pending', 'info_requested'], true))
                        <dt class="text-muted">Keputusan</dt><dd><strong>{{ $c->status->label() }}</strong>@if ($c->decision_note), {{ $c->decision_note }}@endif</dd>
                    @endif
                </dl>
            </x-admin.card>

            <x-admin.card title="Presensi asli">
                <dl class="grid grid-cols-[160px_1fr] gap-x-4 gap-y-3 max-md:grid-cols-1 max-md:gap-y-1">
                    <dt class="text-muted">Masuk</dt><dd class="tabular-nums">{{ $c->attendance?->check_in_at?->format('H:i') ?? '—' }}</dd>
                    <dt class="text-muted">Pulang</dt><dd class="tabular-nums">{{ $c->attendance?->check_out_at?->format('H:i') ?? '—' }}</dd>
                    @if ($c->attendance?->corrected_check_out_at)
                        <dt class="text-muted">Pulang koreksi</dt><dd class="tabular-nums">{{ $c->attendance->corrected_check_out_at->format('H:i') }}</dd>
                    @endif
                </dl>
            </x-admin.card>

            <x-admin.card title="Percobaan presensi">
                @if ($attempts->isEmpty())
                    <p class="text-muted">Belum ada percobaan tercatat.</p>
                @else
                    <x-admin.table :heads="['Waktu', 'Jenis', 'Hasil']">
                        @foreach ($attempts as $t)
                            <tr>
                                <x-admin.td label="Waktu" class="tabular-nums">{{ $t->attempted_at->format('H:i:s') }}</x-admin.td>
                                <x-admin.td label="Jenis">{{ $t->type === 'in' ? 'Masuk' : 'Pulang' }}</x-admin.td>
                                <x-admin.td label="Hasil">{{ $t->accepted ? 'Diterima' : 'Ditolak: '.$t->reject_reason }}</x-admin.td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                @endif
            </x-admin.card>
        </div>

        @if (in_array($c->status->value, ['pending', 'info_requested'], true))
            <x-admin.card title="Keputusan">
                <form method="POST" action="{{ route('admin.koreksi-presensi.decide', $c) }}" class="flex flex-col gap-4">
                    @csrf
                    <fieldset class="flex flex-col">
                        <legend class="sr-only">Keputusan</legend>
                        <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="decision" value="accepted" checked required class="size-4 text-royal">Terima</label>
                        <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="decision" value="rejected" class="size-4 text-royal">Tolak</label>
                        <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="decision" value="info_requested" class="size-4 text-royal">Minta informasi tambahan</label>
                    </fieldset>
                    @if ($c->kind->value === 'forgot_check_out')
                        <x-admin.field label="Jam pulang koreksi"><input type="text" name="corrected_check_out" class="admin-control tabular-nums" placeholder="Mis. 10.30"></x-admin.field>
                    @endif
                    <x-admin.field label="Catatan"><textarea name="note" rows="3" class="admin-control h-auto py-2.5" maxlength="2000" required></textarea></x-admin.field>
                    <x-admin.button type="submit" variant="primary" class="w-full">Simpan keputusan</x-admin.button>
                </form>
            </x-admin.card>
        @endif
    </div>
</x-layouts.admin>
