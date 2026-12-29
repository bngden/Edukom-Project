<x-layouts.admin title="Tanpa Pengganti">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <nav class="flex gap-1 overflow-x-auto border-b border-line" aria-label="Saring status">
        @foreach ([['open', 'Semua', []], ['follow_up', 'Perlu Tindak Lanjut', ['status' => 'follow_up']], ['escalated', 'Dieskalasi', ['status' => 'escalated']]] as [$key, $label, $params])
            <a href="{{ route('admin.tanpa-pengganti', $params) }}" @if ($status === $key) aria-current="page" @endif
               @class(['-mb-px inline-flex min-h-[44px] items-center whitespace-nowrap border-b-2 px-4 text-[14px] font-medium', 'border-royal text-royal' => $status === $key, 'border-transparent text-muted hover:text-ink' => $status !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada kasus tanpa pengganti.</p>
    @else
        <x-admin.table :heads="['Tentor', 'Pertemuan', 'Batas eskalasi', 'Status', 'Keputusan Owner', '']" class="mt-4">
            @foreach ($items as $c)
                @php $m = $c->meeting; $deadline = \App\Domain\Replacement\NoSubstitute::escalationDeadline($c); @endphp
                <tr class="align-top">
                    <x-admin.td label="Tentor" strong>
                        {{ $c->originalTutor->name }}
                        <span class="block text-[13px] font-normal text-muted">{{ $c->cause->label() }}{{ $c->is_urgent ? ', mendesak' : '' }}</span>
                    </x-admin.td>
                    <x-admin.td label="Pertemuan" class="tabular-nums">
                        {{ $m->date->translatedFormat('D, j M Y') }} {{ $m->timeLabel() }}
                        <span class="block text-[13px] text-muted">{{ $m->group->label() }}, {{ $m->school->name }}, {{ $m->program->name }}</span>
                    </x-admin.td>
                    <x-admin.td label="Batas eskalasi" class="whitespace-nowrap tabular-nums">{{ $deadline ? $deadline->translatedFormat('j M Y H.i') : '—' }}</x-admin.td>
                    <x-admin.td label="Status">
                        <x-admin.status :tone="$c->status->tone()">{{ $c->status->label() }}</x-admin.status>
                        @if ($c->status->value !== 'needs_follow_up')
                            <span class="mt-1 block text-[13px] text-muted tabular-nums">Diteruskan {{ $c->escalated_at?->translatedFormat('j M H.i') }}{{ $c->escalated_auto ? ' (otomatis)' : '' }}{{ $c->escalation_note ? ', '.$c->escalation_note : '' }}</span>
                        @endif
                    </x-admin.td>
                    <x-admin.td label="Keputusan Owner">
                        @if ($c->status->value === 'needs_follow_up')
                            —
                        @elseif ($c->owner_decision)
                            <strong>{{ $c->owner_decision === 'cancel' ? 'Batalkan Pertemuan' : 'Jadwalkan ulang' }}</strong>
                            @if ($c->owner_decision_note)<span class="block text-[13px] text-muted">{{ $c->owner_decision_note }}</span>@endif
                        @else
                            Menunggu keputusan Owner
                        @endif
                    </x-admin.td>
                    <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                        @if ($c->status->value === 'needs_follow_up')
                            <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="teruskan-{{ $c->id }}" commandfor="teruskan-{{ $c->id }}" command="show-modal">Teruskan kepada Owner</x-admin.button>
                        @elseif ($c->owner_decision)
                            <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="catat-{{ $c->id }}" commandfor="catat-{{ $c->id }}" command="show-modal">Catat pada jadwal</x-admin.button>
                        @endif
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-3">{{ $items->links() }}</div>

        @foreach ($items as $c)
            @if ($c->status->value === 'needs_follow_up')
                <x-admin.dialog :id="'teruskan-'.$c->id" title="Teruskan kepada Owner">
                    <form method="POST" action="{{ route('admin.tanpa-pengganti.escalate', $c) }}" class="flex flex-col gap-5">
                        @csrf
                        <p class="-mt-3 text-muted tabular-nums">{{ $c->originalTutor->name }}, {{ $c->meeting->group->label() }}, {{ $c->meeting->school->name }}, {{ $c->meeting->date->translatedFormat('j M Y') }}</p>
                        <x-admin.field label="Hasil koordinasi">
                            <textarea name="note" rows="3" class="admin-control h-auto py-2.5" maxlength="2000" required></textarea>
                        </x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="primary">Teruskan kepada Owner</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @elseif ($c->owner_decision)
                <x-admin.dialog :id="'catat-'.$c->id" title="Catat pada jadwal">
                    <form method="POST" action="{{ route('admin.tanpa-pengganti.apply', $c) }}" class="flex flex-col gap-5">
                        @csrf
                        <p class="-mt-3 text-muted">Keputusan Owner: <strong>{{ $c->owner_decision === 'cancel' ? 'Batalkan Pertemuan' : 'Jadwalkan ulang' }}</strong>{{ $c->owner_decision_note ? ', '.$c->owner_decision_note : '' }}</p>
                        @if ($c->owner_decision === 'reschedule')
                            <x-admin.field label="Tanggal baru"><input type="date" name="date" class="admin-control tabular-nums" required></x-admin.field>
                            <x-admin.field label="Jam baru"><input type="text" name="starts_at" class="admin-control tabular-nums" placeholder="Mis. 08.00" required></x-admin.field>
                        @endif
                        <x-admin.field label="Alasan"><input type="text" name="reason" class="admin-control" maxlength="1000"></x-admin.field>
                        <x-admin.field :label="'Hasil koordinasi dengan sekolah'.($c->owner_decision === 'cancel' ? ' (wajib)' : '')">
                            <textarea name="coordination_result" rows="3" class="admin-control h-auto py-2.5" maxlength="2000" @required($c->owner_decision === 'cancel')></textarea>
                        </x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="primary">Catat pada jadwal</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endif
        @endforeach
    @endif
</x-layouts.admin>
