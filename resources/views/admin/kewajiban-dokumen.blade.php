<x-layouts.admin title="Kewajiban Dokumen">
    <p class="max-w-[72ch] text-muted">
        Atur jenis dokumen administrasi yang wajib diunggah tentor. Kewajiban terbentuk otomatis dari penugasan yang sudah terbit dan menjadi dasar status kelengkapan serta uang bonus.
    </p>

    @if (session('status'))
        <x-alert tone="success" class="mt-4">{{ session('status') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert class="mt-4">{{ $errors->first() }}</x-alert>
    @endif

    <h2 class="mt-8 text-lg font-semibold">Jenis dokumen</h2>
    <ul class="mt-3 divide-y divide-line rounded-card border border-line">
        @foreach ($types as $t)
            <li class="px-5 py-4">
                <form method="POST" action="{{ route('admin.kewajiban-dokumen.type', $t) }}" class="grid gap-3 sm:grid-cols-2">
                    @csrf
                    @method('PATCH')
                    <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
                        <strong>{{ $t->name }}</strong>
                        <x-chip>{{ $t->period->label() }}</x-chip>
                        <x-chip>{{ $t->scope->label() }}</x-chip>
                        @if (! $t->is_active)<x-chip tone="warning">Nonaktif</x-chip>@endif
                    </div>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Tenggat (hari sejak awal periode)</span>
                        <input type="number" name="due_days" min="1" max="365" value="{{ $t->due_days }}" class="field"></label>
                    <label class="flex flex-col gap-1.5"><span class="font-medium">Jenis berkas (pisahkan koma)</span>
                        <input type="text" name="accepted_extensions" value="{{ implode(', ', $t->accepted_extensions) }}" class="field"></label>
                    <label class="flex flex-col gap-1.5 sm:col-span-2"><span class="font-medium">Kriteria pemeriksaan (satu per baris)</span>
                        <textarea name="criteria" rows="2" class="field">{{ implode("\n", $t->criteria) }}</textarea></label>
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 sm:col-span-2">
                        <label class="flex items-center gap-2"><input type="hidden" name="is_bonus_requirement" value="0"><input type="checkbox" name="is_bonus_requirement" value="1" @checked($t->is_bonus_requirement)> Syarat bonus</label>
                        <label class="flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($t->is_active)> Aktif</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="apply_to_existing" value="1"> Terapkan tenggat ke kewajiban yang sudah ada</label>
                        <button type="submit" class="btn btn-secondary">Simpan</button>
                    </div>
                </form>
            </li>
        @endforeach
    </ul>

    <h2 class="mt-10 flex flex-wrap items-center gap-3 text-lg font-semibold">Kewajiban tentor
        <form method="POST" action="{{ route('admin.kewajiban-dokumen.sync') }}">@csrf<button class="btn btn-secondary" type="submit">Bentuk dari penugasan</button></form>
    </h2>
    <form method="GET" action="{{ route('admin.kewajiban-dokumen') }}" class="mt-3 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Jenis</span>
            <select name="document_type_id" class="field"><option value="">Semua</option>
                @foreach ($types as $t)<option value="{{ $t->id }}" @selected((int) $filters['document_type_id'] === $t->id)>{{ $t->name }}</option>@endforeach
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>
                @foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field"><option value="">Semua</option>
                <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                <option value="cancelled" @selected($filters['status'] === 'cancelled')>Dibatalkan</option>
            </select></label>
        <button type="submit" class="btn btn-secondary">Saring</button>
    </form>

    @if ($obligations->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada kewajiban dokumen.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($obligations as $o)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
                    <div class="min-w-0 flex-1">
                        <strong>{{ $o->type->name }}</strong> — {{ $o->tutor->name }}
                        <p class="text-muted">{{ $o->school->name }}{{ $o->program ? ' · '.$o->program->name : '' }} · {{ $o->academic_year }}{{ $o->semester ? ' '.$o->semester->label() : '' }} · tenggat {{ $o->due_date->translatedFormat('j M Y') }} · {{ $o->submissions_count }} unggahan</p>
                    </div>
                    <x-chip :tone="$o->status->tone()">{{ $o->status->label() }}</x-chip>
                    @if ($o->status->value === 'active')
                        <form method="POST" action="{{ route('admin.kewajiban-dokumen.cancel', $o) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="reason" placeholder="Alasan pembatalan" class="field" required maxlength="1000">
                            <button class="btn btn-secondary" type="submit">Batalkan</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $obligations->links() }}</div>
    @endif

    <h2 class="mt-10 text-lg font-semibold">Kelengkapan administrasi — {{ $year }} {{ $semester->label() }}</h2>
    <form method="GET" action="{{ route('admin.kewajiban-dokumen') }}" class="mt-3 flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Tahun ajaran</span><input type="text" name="academic_year" value="{{ $year }}" class="field" pattern="\d{4}/\d{4}"></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Semester</span>
            <select name="semester" class="field">
                @foreach (\App\Enums\Semester::cases() as $s)<option value="{{ $s->value }}" @selected($semester === $s)>{{ $s->label() }}</option>@endforeach
            </select></label>
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
    </form>
    @if (count($completeness) === 0)
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Belum ada data kelengkapan pada periode ini.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($completeness as $c)
                <li class="flex flex-col gap-2 px-5 py-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <strong>{{ $c['tutor']['name'] }}</strong> · {{ $c['school']['name'] }}
                        <x-chip :tone="$c['status'] === 'complete' ? 'success' : 'warning'">{{ $c['label'] }}</x-chip>
                        <span class="text-muted">{{ $c['verified'] }}/{{ $c['required'] }} dokumen syarat bonus terverifikasi{{ $c['source'] === 'correction' ? ' · dikoreksi Admin' : '' }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.kewajiban-dokumen.correct') }}" class="flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="tutor_id" value="{{ $c['tutor']['id'] }}">
                        <input type="hidden" name="school_id" value="{{ $c['school']['id'] }}">
                        <input type="hidden" name="academic_year" value="{{ $year }}">
                        <input type="hidden" name="semester" value="{{ $semester->value }}">
                        <select name="status" class="field"><option value="complete">Lengkap</option><option value="incomplete">Belum Lengkap</option></select>
                        <input type="text" name="reason" placeholder="Alasan koreksi" class="field" required maxlength="1000">
                        <button class="btn btn-secondary" type="submit">Koreksi</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
