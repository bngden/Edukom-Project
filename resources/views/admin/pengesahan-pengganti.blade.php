<x-layouts.admin title="Pengesahan Pengganti">
    <p class="max-w-[72ch] text-muted">
        Tinjau izin tentor dan sahkan pengganti. Perubahan pelaksana Pertemuan hanya berlaku setelah disahkan di sini. Izin mendesak dan Pertemuan terdekat berada di atas.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    @if (session('failed'))
        <x-admin.alert class="mt-4">
            <p class="font-medium">Sebagian kasus belum dapat disahkan dan tetap menunggu:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach (session('failed') as $f)
                    <li>Kasus #{{ $f['case_id'] }}: {{ implode(' ', $f['reasons']) }}</li>
                @endforeach
            </ul>
        </x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.pengesahan-pengganti') }}" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field">
                <option value="open" @selected($filters['status'] === 'open')>Perlu ditangani</option>
                <option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option>
                <option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option>
                <option value="cancelled" @selected($filters['status'] === 'cancelled')>Dibatalkan</option>
                <option value="all" @selected($filters['status'] === 'all')>Semua</option>
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Penyebab</span>
            <select name="cause" class="field"><option value="">Semua</option>
                <option value="leave" @selected($filters['cause'] === 'leave')>Izin tentor</option>
                <option value="tutor_inactive" @selected($filters['cause'] === 'tutor_inactive')>Tentor nonaktif</option></select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <button type="submit" class="btn btn-secondary">Saring</button>
    </form>

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada kasus pada status ini.</p>
    @else
        <form method="POST" action="{{ route('admin.pengesahan-pengganti.approve') }}" id="bulk" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <label class="flex flex-col gap-1.5"><span class="font-medium">Jenis penggantian</span>
                <select name="replacement_kind" class="field"><option value="temporary">Sementara</option><option value="permanent">Tetap</option></select></label>
            <label class="flex min-w-0 flex-1 flex-col gap-1.5"><span class="font-medium">Alasan koreksi (bila Pertemuan sudah dimulai)</span>
                <input type="text" name="correction_reason" class="field" maxlength="1000"></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Calon (untuk permintaan kesediaan)</span>
                <select name="candidate_tutor_id" class="field"><option value="">Pilih tentor…</option>@foreach ($tutors as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></label>
            <button type="submit" class="btn btn-primary">Sahkan kasus terpilih</button>
            <button type="submit" class="btn btn-secondary" formaction="{{ route('admin.pengesahan-pengganti.request') }}">Kirim permintaan kesediaan</button>
        </form>

        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($items as $c)
                @php $m = $c->meeting; $open = in_array($c->status->value, ['waiting_substitute', 'waiting_confirmation', 'waiting_admin', 'needs_follow_up', 'escalated'], true); @endphp
                <li class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        @if (in_array($c->status->value, ['waiting_admin', 'waiting_substitute', 'needs_follow_up', 'escalated'], true))
                            <input type="checkbox" form="bulk" name="case_ids[]" value="{{ $c->id }}" aria-label="Pilih kasus {{ $c->id }}">
                        @endif
                        <strong>{{ $c->originalTutor->name }}</strong>
                        <x-chip :tone="$c->status->tone()">{{ $c->status->label() }}</x-chip>
                        <x-chip tone="neutral">{{ $c->cause->label() }}</x-chip>
                        @if ($c->is_urgent)<x-chip tone="warning">Mendesak</x-chip>@endif
                        @if ($c->is_correction)<x-chip tone="neutral">Koreksi</x-chip>@endif
                        @if (\App\Domain\Replacement\Replacements::isOverdue($c))<x-chip tone="warning">Lewat batas keputusan</x-chip>@endif
                    </div>
                    <p class="mt-1 text-muted">{{ $m->school->name }} · {{ $m->program->name }} · {{ $m->group->name }} · {{ $m->date->translatedFormat('D, j M Y') }} {{ $m->timeLabel() }}
                        · putuskan sebelum {{ \App\Domain\Replacement\Replacements::decisionDeadline($m)->translatedFormat('j M H.i') }}</p>
                    @if ($c->leaveRequest)<p class="mt-1">Alasan izin: {{ $c->leaveRequest->reason }}</p>@endif
                    @if ($c->candidate)<p class="mt-1">Calon pengganti: <strong>{{ $c->candidate->name }}</strong>{{ $c->is_direct ? ' (ditetapkan langsung: '.$c->willingness_note.')' : '' }}{{ $c->replacement_kind ? ' · '.$c->replacement_kind->label() : '' }}</p>@endif
                    @foreach ($eligibility[$c->id] ?? [] as $problem)<p class="mt-1 text-danger">{{ $problem }}</p>@endforeach
                    @if ($c->rejectionReason)<p class="mt-1 text-muted">Ditolak: {{ $c->rejectionReason->name }}{{ $c->decision_note ? ' · '.$c->decision_note : '' }}</p>@endif

                    @if ($open)
                        <details class="mt-3">
                            <summary class="cursor-pointer font-medium">Tindakan</summary>
                            <div class="mt-3 grid gap-4 lg:grid-cols-2">
                                <form method="POST" action="{{ route('admin.pengesahan-pengganti.assign-direct', $c) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <label class="flex flex-col gap-1.5"><span class="font-medium">Tetapkan pengganti langsung (Sementara)</span>
                                        <select name="candidate_tutor_id" class="field" required>
                                            <option value="">Pilih calon…</option>
                                            @foreach ($candidates[$c->id] as $cand)
                                                <option value="{{ $cand['id'] }}">#{{ $cand['rank'] }} {{ $cand['name'] }}{{ $cand['willing'] ? ' · bersedia' : '' }}{{ $cand['distance_km'] !== null ? ' · '.$cand['distance_km'].' km' : '' }}{{ $cand['eligible'] ? '' : ' · tidak layak' }}</option>
                                            @endforeach
                                        </select></label>
                                    <input type="text" name="willingness_note" class="field" placeholder="Catatan kesediaan (wajib)" maxlength="1000" required>
                                    <input type="text" name="correction_reason" class="field" placeholder="Alasan koreksi (bila sudah dimulai)" maxlength="1000">
                                    <div><button type="submit" class="btn btn-secondary">Tetapkan</button></div>
                                </form>
                                <form method="POST" action="{{ route('admin.pengesahan-pengganti.'.($c->status->value === 'waiting_admin' ? 'reject-candidate' : 'reject-leave'), $c) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <label class="flex flex-col gap-1.5"><span class="font-medium">{{ $c->status->value === 'waiting_admin' ? 'Tolak calon pengganti' : 'Tolak izin' }}</span>
                                        <select name="rejection_reason_id" class="field" required>
                                            <option value="">Alasan baku…</option>
                                            @foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                                        </select></label>
                                    <input type="text" name="note" class="field" placeholder="Catatan (opsional)" maxlength="1000">
                                    <input type="text" name="correction_reason" class="field" placeholder="Alasan koreksi (bila sudah dimulai)" maxlength="1000">
                                    <div><button type="submit" class="btn btn-secondary">Tolak</button></div>
                                </form>
                            </div>
                        </details>
                    @elseif ($c->status->value === 'approved' && $c->cause->value === 'leave')
                        <form method="POST" action="{{ route('admin.pengesahan-pengganti.cancel', $c) }}" class="mt-3 flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="text" name="reason" class="field min-w-0 flex-1" placeholder="Alasan membatalkan izin" maxlength="1000" required>
                            <input type="text" name="correction_reason" class="field" placeholder="Alasan koreksi (bila sudah dimulai)" maxlength="1000">
                            <button type="submit" class="btn btn-secondary">Batalkan izin</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</x-layouts.admin>
