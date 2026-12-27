<x-layouts.admin title="Verifikasi Dokumen">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.verifikasi-dokumen') }}" class="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
        <x-admin.field label="Status" class="max-md:col-span-2">
            <select name="status" class="admin-control">
                <option value="submitted" @selected(in_array($filters['status'], [null, 'submitted'], true))>Menunggu Verifikasi</option>
                <option value="verified" @selected($filters['status'] === 'verified')>Terverifikasi</option>
                <option value="rejected" @selected($filters['status'] === 'rejected')>Perlu Perbaikan</option>
                <option value="all" @selected($filters['status'] === 'all')>Semua</option>
            </select>
        </x-admin.field>
        <x-admin.field label="Jenis" class="max-md:col-span-2">
            <select name="document_type_id" class="admin-control"><option value="">Semua</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected((int) $filters['document_type_id'] === $t->id)>{{ $t->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.field label="Sekolah" class="max-md:col-span-2">
            <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select>
        </x-admin.field>
        <x-admin.button type="submit" class="max-md:col-span-2">Terapkan</x-admin.button>
    </form>

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada dokumen pada status ini.</p>
    @else
        <x-admin.table :heads="['Dokumen', 'Tentor', 'Berkas', 'Diunggah', 'Status', '']" class="mt-4">
            @foreach ($items as $s)
                @php $o = $s->obligation; @endphp
                <tr class="align-top">
                    <x-admin.td label="Dokumen" strong>
                        {{ $o->type->name }}
                        <span class="block text-[13px] font-normal text-muted tabular-nums">{{ $o->academic_year }}{{ $o->semester ? ' '.$o->semester->label() : '' }}{{ $o->program ? ', '.$o->program->name : '' }}</span>
                    </x-admin.td>
                    <x-admin.td label="Tentor">
                        {{ $o->tutor->name }}
                        <span class="block text-[13px] text-muted">{{ $o->school->name }}</span>
                    </x-admin.td>
                    <x-admin.td label="Berkas">
                        <a class="link" href="{{ route('admin.verifikasi-dokumen.download', $s) }}">{{ $s->original_name }}</a>
                        <span class="block text-[13px] text-muted tabular-nums">v{{ $s->version }}</span>
                    </x-admin.td>
                    <x-admin.td label="Diunggah" class="whitespace-nowrap tabular-nums">{{ $s->submitted_at->translatedFormat('j M Y H.i') }}</x-admin.td>
                    <x-admin.td label="Status">
                        <x-admin.status :tone="$s->status->value === 'verified' ? 'success' : ($s->status->value === 'rejected' ? 'warning' : 'neutral')">{{ $s->status->label() }}</x-admin.status>
                        @if ($s->status->value !== 'submitted' && $s->review)
                            <span class="mt-1 block text-[13px] text-muted tabular-nums">Diputuskan {{ $s->review->reviewer?->name }}, {{ $s->review->reviewed_at->translatedFormat('j M Y H.i') }}{{ $s->review_note ? ', '.$s->review_note : '' }}</span>
                        @endif
                    </x-admin.td>
                    <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                        @if ($s->status->value === 'submitted')
                            <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="periksa-{{ $s->id }}" commandfor="periksa-{{ $s->id }}" command="show-modal">Periksa</x-admin.button>
                        @endif
                    </x-admin.td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-3">{{ $items->links() }}</div>

        @foreach ($items as $s)
            @continue($s->status->value !== 'submitted')
            @php $o = $s->obligation; $restore = (int) old('_submission') === $s->id; @endphp
            <x-admin.dialog :id="'periksa-'.$s->id" :title="'Periksa '.$o->type->name" :open-on-load="$restore && $errors->any()">
                <form method="POST" action="{{ route('admin.verifikasi-dokumen.decide', $s) }}" class="flex flex-col gap-5">
                    @csrf
                    <input type="hidden" name="_submission" value="{{ $s->id }}">
                    <p class="-mt-3 text-muted tabular-nums">{{ $o->tutor->name }}, {{ $o->school->name }}, {{ $o->academic_year }}{{ $o->semester ? ' '.$o->semester->label() : '' }}</p>
                    <div class="flex items-center justify-between gap-3 rounded-control border border-line px-4 py-3">
                        <a class="link break-all" href="{{ route('admin.verifikasi-dokumen.download', $s) }}">{{ $s->original_name }}</a>
                        <span class="shrink-0 text-[13px] text-muted tabular-nums">v{{ $s->version }}</span>
                    </div>
                    @foreach ($o->type->criteria as $i => $c)
                        <fieldset class="flex flex-col gap-1.5">
                            <legend class="mb-1.5 text-[13px] font-medium">{{ $c }}</legend>
                            <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="met[{{ $i }}]" value="1" required class="size-4 accent-royal" @checked($restore && old("met.{$i}") === '1')> Terpenuhi</label>
                            <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="met[{{ $i }}]" value="0" class="size-4 accent-royal" @checked($restore && old("met.{$i}") === '0')> Tidak Terpenuhi</label>
                        </fieldset>
                    @endforeach
                    <x-admin.field label="Catatan untuk tentor">
                        <textarea name="note" rows="3" class="admin-control h-auto py-2.5" placeholder="Wajib bila ada yang tidak terpenuhi" maxlength="2000">{{ $restore ? old('note') : '' }}</textarea>
                    </x-admin.field>
                    <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Simpan keputusan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endforeach
    @endif
</x-layouts.admin>
