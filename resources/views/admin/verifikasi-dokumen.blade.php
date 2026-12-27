<x-layouts.admin title="Verifikasi Dokumen">
    <p class="max-w-[72ch] text-muted">
        Periksa dokumen administrasi yang diunggah tentor. Hanya versi terbaru yang dapat diperiksa; satu versi hanya punya satu keputusan.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.verifikasi-dokumen') }}" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field">
                <option value="submitted" @selected(in_array($filters['status'], [null, 'submitted'], true))>Menunggu Verifikasi</option>
                <option value="verified" @selected($filters['status'] === 'verified')>Terverifikasi</option>
                <option value="rejected" @selected($filters['status'] === 'rejected')>Perlu Perbaikan</option>
                <option value="all" @selected($filters['status'] === 'all')>Semua</option>
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Jenis</span>
            <select name="document_type_id" class="field"><option value="">Semua</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected((int) $filters['document_type_id'] === $t->id)>{{ $t->name }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <button type="submit" class="btn btn-secondary">Saring</button>
    </form>

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada dokumen pada status ini.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($items as $s)
                @php $o = $s->obligation; @endphp
                <li class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <strong>{{ $o->type->name }}</strong> — {{ $o->tutor->name }}
                        <x-chip :tone="$s->status->value === 'verified' ? 'success' : ($s->status->value === 'rejected' ? 'warning' : 'neutral')">{{ $s->status->label() }}</x-chip>
                        <span class="text-muted">v{{ $s->version }}</span>
                    </div>
                    <p class="mt-1 text-muted">{{ $o->school->name }}{{ $o->program ? ' · '.$o->program->name : '' }} · {{ $o->academic_year }}{{ $o->semester ? ' '.$o->semester->label() : '' }} · diunggah {{ $s->submitted_at->translatedFormat('j M Y H.i') }} ·
                        <a class="underline" href="{{ route('admin.verifikasi-dokumen.download', $s) }}">{{ $s->original_name }}</a></p>
                    @if ($s->status->value === 'submitted')
                        <form method="POST" action="{{ route('admin.verifikasi-dokumen.decide', $s) }}" class="mt-3 flex flex-col gap-2">
                            @csrf
                            <input type="hidden" name="_submission" value="{{ $s->id }}">
                            @php $restore = (int) old('_submission') === $s->id; @endphp
                            @foreach ($o->type->criteria as $i => $c)
                                <fieldset class="flex flex-wrap items-center gap-4">
                                    <legend class="sr-only">{{ $c }}</legend>
                                    <span class="min-w-0 flex-1">{{ $c }}</span>
                                    <label class="flex items-center gap-2"><input type="radio" name="met[{{ $i }}]" value="1" required @checked($restore && old("met.{$i}") === '1')> Terpenuhi</label>
                                    <label class="flex items-center gap-2"><input type="radio" name="met[{{ $i }}]" value="0" @checked($restore && old("met.{$i}") === '0')> Tidak Terpenuhi</label>
                                </fieldset>
                            @endforeach
                            <textarea name="note" rows="2" class="field" placeholder="Catatan untuk tentor (wajib bila ada yang tidak terpenuhi)" maxlength="2000">{{ $restore ? old('note') : '' }}</textarea>
                            <div><button type="submit" class="btn btn-primary">Simpan keputusan</button></div>
                        </form>
                    @elseif ($s->review)
                        <p class="mt-2 text-muted">Diputuskan {{ $s->review->reviewer?->name }} · {{ $s->review->reviewed_at->translatedFormat('j M Y H.i') }}{{ $s->review_note ? ' · '.$s->review_note : '' }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif
</x-layouts.admin>
