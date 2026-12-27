<x-layouts.admin title="Tanpa Pengganti">
    <p class="max-w-[72ch] text-muted">
        Izin yang belum memperoleh pengganti: tanpa calon, semua calon menolak, atau permintaan kedaluwarsa. Kasus melewati batas eskalasi diteruskan kepada Owner otomatis; Anda dapat meneruskannya lebih awal.
        Setelah Owner memutuskan, catat keputusan pada jadwal lalu sampaikan kepada sekolah mitra.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <nav class="mt-4 flex gap-2" aria-label="Saring status">
        <a class="btn {{ $status === 'open' ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.tanpa-pengganti') }}">Semua</a>
        <a class="btn {{ $status === 'follow_up' ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.tanpa-pengganti', ['status' => 'follow_up']) }}">Perlu Tindak Lanjut</a>
        <a class="btn {{ $status === 'escalated' ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('admin.tanpa-pengganti', ['status' => 'escalated']) }}">Dieskalasi</a>
    </nav>

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada kasus tanpa pengganti.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($items as $c)
                @php $m = $c->meeting; $deadline = \App\Domain\Replacement\NoSubstitute::escalationDeadline($c); @endphp
                <li class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <strong>{{ $c->originalTutor->name }}</strong>
                        <x-chip :tone="$c->status->tone()">{{ $c->status->label() }}</x-chip>
                        <x-chip tone="neutral">{{ $c->cause->label() }}</x-chip>
                        @if ($c->is_urgent)<x-chip tone="warning">Mendesak</x-chip>@endif
                    </div>
                    <p class="mt-1 text-muted">{{ $m->school->name }} · {{ $m->program->name }} · {{ $m->group->name }} · {{ $m->date->translatedFormat('D, j M Y') }} {{ $m->timeLabel() }}</p>
                    @if ($deadline)<p class="mt-1">Batas eskalasi: {{ $deadline->translatedFormat('j M Y H.i') }}</p>@endif

                    @if ($c->status->value === 'needs_follow_up')
                        <form method="POST" action="{{ route('admin.tanpa-pengganti.escalate', $c) }}" class="mt-3 flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="text" name="note" class="field min-w-0 flex-1" placeholder="Hasil koordinasi (wajib)" maxlength="2000" required>
                            <button type="submit" class="btn btn-secondary">Teruskan kepada Owner</button>
                        </form>
                    @else
                        <p class="mt-1">Diteruskan {{ $c->escalated_at?->translatedFormat('j M H.i') }}{{ $c->escalated_auto ? ' (otomatis)' : '' }}{{ $c->escalation_note ? ' · '.$c->escalation_note : '' }}</p>
                        @if ($c->owner_decision)
                            <p class="mt-1">Keputusan Owner: <strong>{{ $c->owner_decision === 'cancel' ? 'Batalkan Pertemuan' : 'Jadwalkan ulang' }}</strong>{{ $c->owner_decision_note ? ' · '.$c->owner_decision_note : '' }}</p>
                            <form method="POST" action="{{ route('admin.tanpa-pengganti.apply', $c) }}" class="mt-3 grid gap-2 sm:grid-cols-2">
                                @csrf
                                @if ($c->owner_decision === 'reschedule')
                                    <input type="date" name="date" class="field" required aria-label="Tanggal baru">
                                    <input type="text" name="starts_at" class="field" placeholder="Jam baru, mis. 08.00" required>
                                @endif
                                <input type="text" name="reason" class="field" placeholder="Alasan" maxlength="1000">
                                <input type="text" name="coordination_result" class="field" placeholder="Hasil koordinasi dengan sekolah{{ $c->owner_decision === 'cancel' ? ' (wajib)' : '' }}" maxlength="2000" @required($c->owner_decision === 'cancel')>
                                <div class="sm:col-span-2"><button type="submit" class="btn btn-primary">Catat pada jadwal</button></div>
                            </form>
                        @else
                            <p class="mt-1 text-muted">Menunggu keputusan Owner.</p>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</x-layouts.admin>
