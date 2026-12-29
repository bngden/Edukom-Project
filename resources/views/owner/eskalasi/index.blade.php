@php
    $tabs = ['mendesak' => ['Izin mendesak', $urgent->count()], 'tanpa-pengganti' => ['Tanpa pengganti', $escalated->count()]];
@endphp
<x-layouts.owner title="Eskalasi & Izin Mendesak">
    @if (session('status'))
        <x-admin.alert tone="success">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert>{{ $errors->first() }}</x-admin.alert>
    @endif

    <nav class="mt-2 flex overflow-x-auto rounded-control bg-quiet p-1 sm:w-fit [&_a]:shrink-0 [&_a]:whitespace-nowrap [scrollbar-width:none]" aria-label="Jenis keputusan">
        @foreach ($tabs as $key => [$label, $count])
            <a href="{{ route('owner.eskalasi', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
                class="rounded-[9px] px-3.5 py-1.5 font-medium {{ $tab === $key ? 'bg-white text-ink' : 'text-muted' }}">{{ $label }} ({{ $count }})</a>
        @endforeach
    </nav>

    @if ($tab === 'mendesak')
        <p class="mt-4 max-w-[72ch] text-muted">Izin mendesak yang belum diputuskan. Daftar ini hanya terisi dan dapat diproses di luar jam layanan Admin; selama jam layanan, Admin yang memprosesnya.</p>
        @if ($inService)
            <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Admin sedang dalam jam layanan, jadi izin mendesak diproses Admin.</p>
        @elseif ($urgent->isEmpty())
            <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada izin mendesak yang menunggu keputusan.</p>
        @else
            <ul class="mt-4 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($urgent as $c)
                    @php($m = $c->meeting)
                    <li class="px-5 py-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <strong>{{ $c->originalTutor->name }}</strong>
                            <x-chip :tone="$c->status->tone()">{{ $c->status->label() }}</x-chip>
                        </div>
                        <p class="mt-1 text-muted">{{ $m->school->name }} · {{ $m->program->name }} · {{ $m->group->label() }} · {{ $m->date->translatedFormat('D, j M Y') }} {{ $m->timeLabel() }}</p>
                        <p class="mt-1">Alasan: {{ $c->leaveRequest?->reason ?? '-' }}
                            @if ($c->leaveRequest?->attachment_path) · <a class="underline" href="{{ route('owner.eskalasi.attachment', $c->leaveRequest) }}">Lihat bukti</a>@endif</p>
                        <p class="mt-1">Calon pengganti yang sudah menerima: <strong>{{ $c->candidate?->name ?? 'belum ada' }}</strong></p>

                        <div class="mt-3 grid gap-3 lg:grid-cols-2">
                            <form method="POST" action="{{ route('owner.eskalasi.approve', $c) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <label class="flex flex-col gap-1.5"><span class="font-medium">Jenis penggantian</span>
                                    <select name="replacement_kind" class="field"><option value="temporary">Sementara</option><option value="permanent">Tetap</option></select></label>
                                <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" @disabled(! $c->candidate)>Sahkan pengganti</button>
                            </form>
                            <form method="POST" action="{{ route('owner.eskalasi.reject', $c) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <label class="flex min-w-0 flex-1 flex-col gap-1.5"><span class="font-medium">Alasan penolakan</span>
                                    <select name="rejection_reason_id" class="field" required><option value="">Pilih alasan</option>@foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></label>
                                <input type="text" name="note" class="field min-w-0 flex-1" placeholder="Catatan (opsional)" maxlength="1000" aria-label="Catatan">
                                <button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-[8px] border border-line bg-white px-5 text-[14px] !font-medium text-ink hover:bg-canvas">Tolak izin</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    @else
        <p class="mt-4 max-w-[72ch] text-muted">Kasus yang tidak memperoleh pengganti sampai batas eskalasi. Putusan diteruskan kepada Admin untuk dicatat pada jadwal dan disampaikan kepada sekolah mitra. Sistem tidak mengelola penalti atau kewajiban kepada sekolah.</p>
        @if ($escalated->isEmpty())
            <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada kasus yang menunggu keputusan.</p>
        @else
            <ul class="mt-4 divide-y divide-line rounded-card border border-line bg-white">
                @foreach ($escalated as $c)
                    @php($m = $c->meeting)
                    <li class="px-5 py-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <strong>{{ $c->originalTutor->name }}</strong>
                            <x-chip tone="warning">{{ $c->status->label() }}</x-chip>
                            <x-chip tone="neutral">{{ $c->cause->label() }}</x-chip>
                        </div>
                        <p class="mt-1 text-muted">{{ $m->school->name }} · {{ $m->program->name }} · {{ $m->group->label() }} · {{ $m->date->translatedFormat('D, j M Y') }} {{ $m->timeLabel() }}</p>
                        @if ($c->escalation_note)<p class="mt-1">Catatan koordinasi Admin: {{ $c->escalation_note }}</p>@endif
                        @if ($history[$c->id]->isNotEmpty())
                            <p class="mt-2 font-medium">Riwayat permintaan pengganti</p>
                            <ul class="text-muted">
                                @foreach ($history[$c->id] as $h)
                                    <li>{{ $h['candidate'] }} · {{ $h['status'] }}{{ $h['note'] ? ' · '.$h['note'] : '' }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-muted">Belum ada permintaan pengganti.</p>
                        @endif

                        @if ($c->owner_decision)
                            <p class="mt-3">Keputusan Anda: <strong>{{ $c->owner_decision === 'cancel' ? 'Batalkan Pertemuan' : 'Jadwalkan ulang' }}</strong> · {{ $c->owner_decision_note }}. Menunggu Admin mencatat pada jadwal.</p>
                        @endif

                        <form method="POST" action="{{ route('owner.eskalasi.decide', $c) }}" class="mt-3 grid gap-3 sm:grid-cols-2" novalidate>
                            @csrf
                            <label class="flex flex-col gap-1.5"><span class="font-medium">Keputusan</span>
                                <select name="decision" class="field" required>
                                    <option value="reschedule">Jadwalkan ulang</option>
                                    <option value="cancel">Batalkan Pertemuan</option>
                                    @if ($candidates[$c->id]->isNotEmpty())<option value="assign">Tetapkan pengganti</option>@endif
                                </select></label>
                            @if ($candidates[$c->id]->isNotEmpty())
                                <label class="flex flex-col gap-1.5"><span class="font-medium">Pengganti (bila Tetapkan pengganti)</span>
                                    <select name="candidate_tutor_id" class="field"><option value="">Pilih tentor</option>@foreach ($candidates[$c->id] as $t)<option value="{{ $t['id'] }}">{{ $t['name'] }}</option>@endforeach</select></label>
                            @endif
                            <label class="flex flex-col gap-1.5 sm:col-span-2"><span class="font-medium">Catatan (wajib)</span>
                                <textarea name="note" required rows="2" maxlength="2000" class="field"></textarea></label>
                            <div class="sm:col-span-2"><button type="submit" class="inline-flex min-h-[44px] shrink-0 items-center justify-center whitespace-nowrap font-semibold transition-colors duration-150 ease-out disabled:opacity-50 rounded-control bg-royal px-5 text-[14px] text-white hover:bg-royal-700" data-pending-label="Menyimpan…">Simpan keputusan</button></div>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</x-layouts.owner>
