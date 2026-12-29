<x-layouts.admin title="Pengesahan Pengganti">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif
    @if (session('failed'))
        <x-admin.alert class="mb-4">
            <p class="font-medium">Sebagian kasus belum dapat disahkan dan tetap menunggu:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach (session('failed') as $f)
                    <li>Kasus #{{ $f['case_id'] }}: {{ implode(' ', $f['reasons']) }}</li>
                @endforeach
            </ul>
        </x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.pengesahan-pengganti') }}" class="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
        <x-admin.field label="Status" class="max-md:col-span-2">
            <select name="status" class="admin-control">
                <option value="open" @selected($filters['status'] === 'open')>Perlu ditangani</option>
                <option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option>
                <option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option>
                <option value="cancelled" @selected($filters['status'] === 'cancelled')>Dibatalkan</option>
                <option value="all" @selected($filters['status'] === 'all')>Semua</option>
            </select>
        </x-admin.field>
        <x-admin.field label="Penyebab" class="max-md:col-span-2">
            <select name="cause" class="admin-control"><option value="">Semua</option>
                <option value="leave" @selected($filters['cause'] === 'leave')>Izin tentor</option>
                <option value="tutor_inactive" @selected($filters['cause'] === 'tutor_inactive')>Tentor nonaktif</option></select>
        </x-admin.field>
        <x-admin.field label="Sekolah" class="max-md:col-span-2">
            <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.button type="submit" class="max-md:col-span-2">Terapkan</x-admin.button>
    </form>

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada kasus pada status ini.</p>
    @else
        {{-- Formulir massal: kotak centang di tabel memakai form="bulk". --}}
        <form method="POST" action="{{ route('admin.pengesahan-pengganti.approve') }}" id="bulk" class="mt-4 grid gap-3 rounded-card border border-line bg-white p-4 md:grid-cols-3">
            @csrf
            <x-admin.field label="Jenis penggantian">
                <select name="replacement_kind" class="admin-control"><option value="temporary">Sementara</option><option value="permanent">Tetap</option></select>
            </x-admin.field>
            <x-admin.field label="Calon (untuk permintaan kesediaan)">
                <select name="candidate_tutor_id" class="admin-control"><option value="">Pilih tentor…</option>@foreach ($tutors as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.field label="Alasan koreksi (bila Pertemuan sudah dimulai)">
                <input type="text" name="correction_reason" class="admin-control" maxlength="1000">
            </x-admin.field>
            <div class="flex items-center justify-between gap-3 md:col-span-3 max-md:flex-col max-md:items-stretch">
                <p class="text-[13px] text-muted tabular-nums"><span id="bulk-count">0</span> kasus dipilih</p>
                <div class="flex gap-3 max-md:flex-col-reverse">
                    <x-admin.button type="submit" formaction="{{ route('admin.pengesahan-pengganti.request') }}">Kirim permintaan kesediaan</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Sahkan kasus terpilih</x-admin.button>
                </div>
            </div>
        </form>

        <x-admin.table :heads="['', 'Tentor', 'Pertemuan', 'Calon pengganti', 'Batas keputusan', 'Status', '']" class="mt-4">
            @foreach ($items as $c)
                @php
                    $m = $c->meeting;
                    $open = in_array($c->status->value, ['waiting_substitute', 'waiting_confirmation', 'waiting_admin', 'needs_follow_up', 'escalated'], true);
                    $selectable = in_array($c->status->value, ['waiting_admin', 'waiting_substitute', 'needs_follow_up', 'escalated'], true);
                @endphp
                <tr class="align-top">
                    <x-admin.td label="">
                        @if ($selectable)
                            <input type="checkbox" form="bulk" name="case_ids[]" value="{{ $c->id }}" class="size-4 accent-royal" aria-label="Pilih kasus {{ $c->id }}">
                        @endif
                    </x-admin.td>
                    <x-admin.td label="Tentor" strong>
                        {{ $c->originalTutor->name }}
                        <span class="block text-[13px] font-normal text-muted">{{ $c->cause->label() }}{{ $c->is_urgent ? ', mendesak' : '' }}{{ $c->is_correction ? ', koreksi' : '' }}</span>
                        @if ($c->leaveRequest)<span class="mt-1 block text-[13px] font-normal text-muted">Alasan izin: {{ $c->leaveRequest->reason }}</span>@endif
                    </x-admin.td>
                    <x-admin.td label="Pertemuan" class="tabular-nums">
                        {{ $m->date->translatedFormat('D, j M Y') }} {{ $m->timeLabel() }}
                        <span class="block text-[13px] text-muted">{{ $m->group->label() }}, {{ $m->school->name }}, {{ $m->program->name }}</span>
                    </x-admin.td>
                    <x-admin.td label="Calon pengganti">
                        @if ($c->candidate)
                            <strong>{{ $c->candidate->name }}</strong>
                            <span class="block text-[13px] text-muted">{{ $c->is_direct ? 'Ditetapkan langsung: '.$c->willingness_note : '' }}{{ $c->replacement_kind ? ($c->is_direct ? ', ' : '').$c->replacement_kind->label() : '' }}</span>
                        @else
                            —
                        @endif
                        @foreach ($eligibility[$c->id] ?? [] as $problem)<span class="mt-1 block text-[13px] text-danger">{{ $problem }}</span>@endforeach
                    </x-admin.td>
                    <x-admin.td label="Batas keputusan" class="whitespace-nowrap tabular-nums">
                        {{ \App\Domain\Replacement\Replacements::decisionDeadline($m)->translatedFormat('j M H.i') }}
                        @if (\App\Domain\Replacement\Replacements::isOverdue($c))<span class="block text-[13px] text-warning">Lewat batas keputusan</span>@endif
                    </x-admin.td>
                    <x-admin.td label="Status">
                        <x-admin.status :tone="$c->status->tone()">{{ $c->status->label() }}</x-admin.status>
                        @if ($c->rejectionReason)<span class="mt-1 block text-[13px] text-muted">Ditolak: {{ $c->rejectionReason->name }}{{ $c->decision_note ? ', '.$c->decision_note : '' }}</span>@endif
                    </x-admin.td>
                    <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                        <div class="flex items-center gap-4 max-md:flex-wrap">
                            @if ($open)
                                <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="tetapkan-{{ $c->id }}" commandfor="tetapkan-{{ $c->id }}" command="show-modal">Tetapkan</x-admin.button>
                                <x-admin.button variant="link-danger" class="min-h-[44px]" data-dialog-open="tolak-{{ $c->id }}" commandfor="tolak-{{ $c->id }}" command="show-modal">Tolak</x-admin.button>
                            @elseif ($c->status->value === 'approved' && $c->cause->value === 'leave')
                                <x-admin.button variant="link-danger" class="min-h-[44px]" data-dialog-open="batal-{{ $c->id }}" commandfor="batal-{{ $c->id }}" command="show-modal">Batalkan izin</x-admin.button>
                            @endif
                        </div>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-3">{{ $items->links() }}</div>

        @foreach ($items as $c)
            @php $m = $c->meeting; $open = in_array($c->status->value, ['waiting_substitute', 'waiting_confirmation', 'waiting_admin', 'needs_follow_up', 'escalated'], true); @endphp
            @if ($open)
                <x-admin.dialog :id="'tetapkan-'.$c->id" title="Tetapkan pengganti langsung">
                    <form method="POST" action="{{ route('admin.pengesahan-pengganti.assign-direct', $c) }}" class="flex flex-col gap-5">
                        @csrf
                        <p class="-mt-3 text-muted tabular-nums">{{ $c->originalTutor->name }}, {{ $m->group->label() }}, {{ $m->school->name }}, {{ $m->date->translatedFormat('j M Y') }}. Penggantian bersifat Sementara.</p>
                        <x-admin.field label="Calon pengganti">
                            <select name="candidate_tutor_id" class="admin-control" required>
                                <option value="">Pilih calon…</option>
                                @foreach ($candidates[$c->id] as $cand)
                                    <option value="{{ $cand['id'] }}">#{{ $cand['rank'] }} {{ $cand['name'] }}{{ $cand['willing'] ? ' · bersedia' : '' }}{{ $cand['distance_km'] !== null ? ' · '.$cand['distance_km'].' km' : '' }}{{ $cand['eligible'] ? '' : ' · tidak layak' }}</option>
                                @endforeach
                            </select>
                        </x-admin.field>
                        <x-admin.field label="Catatan kesediaan (wajib)"><input type="text" name="willingness_note" class="admin-control" maxlength="1000" required></x-admin.field>
                        <x-admin.field label="Alasan koreksi (bila sudah dimulai)"><input type="text" name="correction_reason" class="admin-control" maxlength="1000"></x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="primary">Tetapkan</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>

                <x-admin.dialog :id="'tolak-'.$c->id" :title="$c->status->value === 'waiting_admin' ? 'Tolak calon pengganti' : 'Tolak izin'">
                    <form method="POST" action="{{ route('admin.pengesahan-pengganti.'.($c->status->value === 'waiting_admin' ? 'reject-candidate' : 'reject-leave'), $c) }}" class="flex flex-col gap-5">
                        @csrf
                        <p class="-mt-3 text-muted tabular-nums">{{ $c->originalTutor->name }}, {{ $m->group->label() }}, {{ $m->school->name }}, {{ $m->date->translatedFormat('j M Y') }}</p>
                        <x-admin.field label="Alasan baku">
                            <select name="rejection_reason_id" class="admin-control" required>
                                <option value="">Pilih alasan…</option>
                                @foreach ($reasons as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                            </select>
                        </x-admin.field>
                        <x-admin.field label="Catatan (opsional)"><input type="text" name="note" class="admin-control" maxlength="1000"></x-admin.field>
                        <x-admin.field label="Alasan koreksi (bila sudah dimulai)"><input type="text" name="correction_reason" class="admin-control" maxlength="1000"></x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="danger">Tolak</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @elseif ($c->status->value === 'approved' && $c->cause->value === 'leave')
                <x-admin.dialog :id="'batal-'.$c->id" title="Batalkan izin">
                    <form method="POST" action="{{ route('admin.pengesahan-pengganti.cancel', $c) }}" class="flex flex-col gap-5">
                        @csrf
                        <p class="-mt-3 text-muted tabular-nums">{{ $c->originalTutor->name }}, {{ $m->group->label() }}, {{ $m->school->name }}, {{ $m->date->translatedFormat('j M Y') }}</p>
                        <x-admin.field label="Alasan membatalkan izin"><input type="text" name="reason" class="admin-control" maxlength="1000" required></x-admin.field>
                        <x-admin.field label="Alasan koreksi (bila sudah dimulai)"><input type="text" name="correction_reason" class="admin-control" maxlength="1000"></x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Kembali</x-admin.button>
                            <x-admin.button type="submit" variant="danger">Batalkan izin</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endif
        @endforeach

        <script>
            (() => {
                const out = document.getElementById('bulk-count');
                const boxes = () => document.querySelectorAll('input[name="case_ids[]"]');
                const sync = () => { out.textContent = [...boxes()].filter((b) => b.checked).length; };
                boxes().forEach((b) => b.addEventListener('change', sync));
                sync();
            })();
        </script>
    @endif
</x-layouts.admin>
