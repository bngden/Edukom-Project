<x-layouts.admin title="Kewajiban Dokumen">
    @php $tab = request()->query('tab') === 'jenis' ? 'jenis' : 'kewajiban'; @endphp
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <nav aria-label="Bagian" class="flex gap-1 overflow-x-auto border-b border-line">
        @foreach (['kewajiban' => 'Kewajiban tentor', 'jenis' => 'Jenis dokumen'] as $key => $label)
            <a href="{{ route('admin.kewajiban-dokumen', $key === 'jenis' ? ['tab' => 'jenis'] : []) }}"
               @if ($tab === $key) aria-current="page" @endif
               @class(['-mb-px inline-flex min-h-[44px] items-center whitespace-nowrap border-b-2 px-4 text-[14px] font-medium', 'border-royal text-royal' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'jenis')
        <x-admin.table :heads="['Nama', 'Periode', 'Cakupan', 'Tenggat', 'Berkas', 'Kriteria', '']" class="mt-5">
            @foreach ($types as $t)
                <tr class="align-top">
                    <x-admin.td label="Nama" strong>
                        {{ $t->name }}
                        @if (! $t->is_active)<span class="block text-[13px] font-normal text-warning">Nonaktif</span>@endif
                        @if ($t->is_bonus_requirement)<span class="block text-[13px] font-normal text-muted">Syarat bonus</span>@endif
                    </x-admin.td>
                    <x-admin.td label="Periode">{{ $t->period->label() }}</x-admin.td>
                    <x-admin.td label="Cakupan">{{ $t->scope->label() }}</x-admin.td>
                    <x-admin.td label="Tenggat" class="tabular-nums">{{ $t->due_days }} hari</x-admin.td>
                    <x-admin.td label="Berkas">{{ implode(', ', $t->accepted_extensions) }}</x-admin.td>
                    <x-admin.td label="Kriteria" class="tabular-nums">{{ count($t->criteria) }}</x-admin.td>
                    <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                        <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="jenis-{{ $t->id }}" commandfor="jenis-{{ $t->id }}" command="show-modal">Ubah</x-admin.button>
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>

        @foreach ($types as $t)
            <x-admin.dialog :id="'jenis-'.$t->id" :title="'Ubah '.$t->name">
                <form method="POST" action="{{ route('admin.kewajiban-dokumen.type', $t) }}" class="flex flex-col gap-5">
                    @csrf
                    @method('PATCH')
                    <p class="-mt-3 text-muted">{{ $t->period->label() }}, {{ $t->scope->label() }}</p>
                    <x-admin.field label="Tenggat (hari sejak awal periode)">
                        <input type="number" name="due_days" min="1" max="365" value="{{ $t->due_days }}" class="admin-control tabular-nums">
                    </x-admin.field>
                    <x-admin.field label="Jenis berkas (pisahkan koma)">
                        <input type="text" name="accepted_extensions" value="{{ implode(', ', $t->accepted_extensions) }}" class="admin-control">
                    </x-admin.field>
                    <x-admin.field label="Kriteria pemeriksaan (satu per baris)">
                        <textarea name="criteria" rows="3" class="admin-control h-auto py-2.5">{{ implode("\n", $t->criteria) }}</textarea>
                    </x-admin.field>
                    <div class="flex flex-col">
                        <label class="flex min-h-[44px] items-center gap-2.5"><input type="hidden" name="is_bonus_requirement" value="0"><input type="checkbox" name="is_bonus_requirement" value="1" class="size-4 accent-royal" @checked($t->is_bonus_requirement)> Syarat bonus</label>
                        <label class="flex min-h-[44px] items-center gap-2.5"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="size-4 accent-royal" @checked($t->is_active)> Aktif</label>
                        <label class="flex min-h-[44px] items-center gap-2.5"><input type="checkbox" name="apply_to_existing" value="1" class="size-4 accent-royal"> Terapkan tenggat ke kewajiban yang sudah ada</label>
                    </div>
                    <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endforeach
    @else
        <div class="mt-5 flex flex-wrap items-end justify-between gap-3 max-md:flex-col max-md:items-stretch">
            <form method="GET" action="{{ route('admin.kewajiban-dokumen') }}" class="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
                <x-admin.field label="Jenis" class="max-md:col-span-2">
                    <select name="document_type_id" class="admin-control"><option value="">Semua</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected((int) $filters['document_type_id'] === $t->id)>{{ $t->name }}</option>@endforeach</select>
                </x-admin.field>
                <x-admin.field label="Sekolah" class="max-md:col-span-2">
                    <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select>
                </x-admin.field>
                <x-admin.field label="Status" class="max-md:col-span-2">
                    <select name="status" class="admin-control"><option value="">Semua</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="cancelled" @selected($filters['status'] === 'cancelled')>Dibatalkan</option>
                    </select>
                </x-admin.field>
                <x-admin.button type="submit" class="max-md:col-span-2">Terapkan</x-admin.button>
            </form>
            <form method="POST" action="{{ route('admin.kewajiban-dokumen.sync') }}">@csrf<x-admin.button type="submit" variant="primary" class="max-md:w-full">Bentuk dari penugasan</x-admin.button></form>
        </div>

        @if ($obligations->isEmpty())
            <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Belum ada kewajiban dokumen.</p>
        @else
            <x-admin.table :heads="['Dokumen', 'Tentor', 'Sekolah', 'Periode', 'Tenggat', 'Status', '']" class="mt-4">
                @foreach ($obligations as $o)
                    <tr class="align-top">
                        <x-admin.td label="Dokumen" strong>
                            {{ $o->type->name }}
                            @if ($o->program)<span class="block text-[13px] font-normal text-muted">{{ $o->program->name }}</span>@endif
                        </x-admin.td>
                        <x-admin.td label="Tentor">{{ $o->tutor->name }}</x-admin.td>
                        <x-admin.td label="Sekolah">{{ $o->school->name }}</x-admin.td>
                        <x-admin.td label="Periode" class="whitespace-nowrap tabular-nums">{{ $o->academic_year }}{{ $o->semester ? ' '.$o->semester->label() : '' }}</x-admin.td>
                        <x-admin.td label="Tenggat" class="whitespace-nowrap tabular-nums">
                            {{ $o->due_date->translatedFormat('j M Y') }}
                            <span class="block text-[13px] text-muted">{{ $o->submissions_count }} unggahan</span>
                        </x-admin.td>
                        <x-admin.td label="Status"><x-admin.status :tone="$o->status->tone()">{{ $o->status->label() }}</x-admin.status></x-admin.td>
                        <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                            @if ($o->status->value === 'active')
                                <x-admin.button variant="link-danger" class="min-h-[44px]" data-dialog-open="batal-{{ $o->id }}" commandfor="batal-{{ $o->id }}" command="show-modal">Batalkan</x-admin.button>
                            @endif
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
            <div class="mt-3">{{ $obligations->links() }}</div>

            @foreach ($obligations as $o)
                @continue($o->status->value !== 'active')
                <x-admin.dialog :id="'batal-'.$o->id" title="Batalkan kewajiban">
                    <form method="POST" action="{{ route('admin.kewajiban-dokumen.cancel', $o) }}" class="flex flex-col gap-5">
                        @csrf
                        <p class="-mt-3 text-muted">{{ $o->type->name }}, {{ $o->tutor->name }}, {{ $o->school->name }}</p>
                        <x-admin.field label="Alasan pembatalan">
                            <textarea name="reason" rows="3" class="admin-control h-auto py-2.5" required maxlength="1000"></textarea>
                        </x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Kembali</x-admin.button>
                            <x-admin.button type="submit" variant="danger">Batalkan kewajiban</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endforeach
        @endif
    @endif

    <p class="mt-10 text-muted">Rekap kelengkapan administrasi tentor ada di menu <a href="{{ route('admin.kelengkapan-administrasi') }}" class="link">Kelengkapan Administrasi</a>.</p>
</x-layouts.admin>
