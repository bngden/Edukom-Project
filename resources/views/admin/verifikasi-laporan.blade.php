<x-layouts.admin title="Verifikasi Laporan">
    <p class="max-w-[72ch] text-muted">
        Periksa laporan Pertemuan yang dikirim tentor sesuai isi saat dikirim. Verifikasi laporan tidak mengesahkan presensi maupun honorarium.
    </p>

    @if (session('status'))
        <x-admin.alert tone="success" class="mt-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mt-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <form method="GET" action="{{ route('admin.verifikasi-laporan') }}" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <label class="flex flex-col gap-1.5"><span class="font-medium">Status</span>
            <select name="status" class="field">
                <option value="submitted" @selected(in_array($filters['status'], [null, 'submitted'], true))>Menunggu Verifikasi</option>
                <option value="verified" @selected($filters['status'] === 'verified')>Terverifikasi</option>
                <option value="needs_revision" @selected($filters['status'] === 'needs_revision')>Perlu Perbaikan</option>
                <option value="all" @selected($filters['status'] === 'all')>Semua</option>
            </select></label>
        <label class="flex flex-col gap-1.5"><span class="font-medium">Sekolah</span>
            <select name="school_id" class="field"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <button type="submit" class="btn btn-secondary">Saring</button>
    </form>

    @if ($items->isEmpty())
        <p class="mt-4 rounded-card border border-line px-6 py-10 text-center text-muted">Tidak ada laporan pada status ini.</p>
    @else
        <ul class="mt-4 divide-y divide-line rounded-card border border-line">
            @foreach ($items as $r)
                <li class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <strong>{{ $r->meeting->date->translatedFormat('j M Y') }} · {{ $r->meeting->school->name }}</strong>
                        <span>{{ $r->tutor->name }}</span>
                        <x-chip :tone="$r->status->tone()">{{ $r->status->label() }}</x-chip>
                        <span class="text-muted">v{{ $r->version }}</span>
                    </div>
                    <p class="mt-1 text-muted">{{ $r->meeting->program->name }} · {{ $r->meeting->group->name }} · dikirim {{ $r->submitted_at->translatedFormat('j M Y H.i') }}</p>
                    @if (! empty($r->snapshot['summary']))
                        <p class="mt-1">{{ $r->snapshot['summary'] }}</p>
                    @endif
                    @php $c = $r->content; @endphp
                    <details class="mt-3 rounded-card border border-line p-4" open>
                        <summary class="cursor-pointer font-medium">Isi laporan tentor</summary>
                        <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2">
                            <dt class="text-muted">Hasil pelaksanaan</dt><dd>{{ $c['result'] }}</dd>
                            @if (! $c['is_held'])
                                <dt class="text-muted">Penyebab</dt><dd>{{ $c['not_held_category'] ?? '—' }}</dd>
                                <dt class="text-muted">Uraian</dt><dd class="whitespace-pre-line">{{ $c['not_held_reason'] ?? '—' }}</dd>
                            @else
                                <dt class="text-muted">Kehadiran siswa</dt>
                                <dd>
                                    @if (count($c['attendance']) === 0)
                                        —
                                    @else
                                        <p>@foreach ($c['attendance_summary'] as $label => $n){{ $label }} {{ $n }}{{ ! $loop->last ? ' · ' : '' }}@endforeach</p>
                                        <ul class="mt-1 columns-1 sm:columns-2">
                                            @foreach ($c['attendance'] as $a)
                                                <li>{{ $a['name'] }} — {{ $a['status'] }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </dd>
                                <dt class="text-muted">Materi</dt><dd class="whitespace-pre-line">{{ $c['material'] ?: '—' }}</dd>
                                <dt class="text-muted">Jurnal</dt><dd class="whitespace-pre-line">{{ $c['journal'] ?: '—' }}</dd>
                                <dt class="text-muted">Nilai dan portofolio</dt>
                                <dd>
                                    @if (count($c['assessments']) === 0)
                                        Belum ada isian.
                                    @else
                                        <ul>
                                            @foreach ($c['assessments'] as $e)
                                                <li>{{ $e['activity'] }} · {{ $e['student'] }}: nilai {{ $e['score'] ?? '—' }}@if ($e['portfolio']) · portofolio: {{ $e['portfolio'] }}@endif @if ($e['note']) · {{ $e['note'] }}@endif</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </dd>
                            @endif
                        </dl>
                    </details>
                    @foreach ($r->differences as $d)
                        <p class="mt-1 text-muted">Info: {{ $d }}</p>
                    @endforeach
                    @if ($r->status->value === 'submitted')
                        <form method="POST" action="{{ route('admin.verifikasi-laporan.decide', $r) }}" class="mt-3 flex flex-col gap-2">
                            @csrf
                            @foreach ($criteria as $i => $c)
                                <fieldset class="flex flex-wrap items-center gap-4">
                                    <legend class="sr-only">{{ $c }}</legend>
                                    <span class="min-w-0 flex-1">{{ $c }}</span>
                                    <label class="flex items-center gap-2"><input type="radio" name="met[{{ $i }}]" value="1" required> Terpenuhi</label>
                                    <label class="flex items-center gap-2"><input type="radio" name="met[{{ $i }}]" value="0"> Tidak Terpenuhi</label>
                                </fieldset>
                            @endforeach
                            <textarea name="note" rows="2" class="field" placeholder="Catatan untuk tentor (wajib bila ada yang tidak terpenuhi)" maxlength="2000"></textarea>
                            <div><button type="submit" class="btn btn-primary">Simpan keputusan</button></div>
                        </form>
                    @elseif ($r->review)
                        <p class="mt-2 text-muted">Diputuskan {{ $r->review->reviewer?->name }} · {{ $r->review->reviewed_at->translatedFormat('j M Y H.i') }}{{ $r->review->note ? ' · '.$r->review->note : '' }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-3">{{ $items->links() }}</div>
    @endif

    <h2 class="mt-10 text-lg font-semibold">Laporan belum dikirim setelah tenggat</h2>
    @if (count($overdue) === 0)
        <p class="mt-3 rounded-card border border-line px-6 py-8 text-center text-muted">Tidak ada laporan yang lewat tenggat.</p>
    @else
        <ul class="mt-3 divide-y divide-line rounded-card border border-line">
            @foreach ($overdue as $o)
                <li class="px-5 py-3">
                    <p><strong>{{ $o['tutor'] }}</strong> · {{ $o['school'] }} · {{ \Illuminate\Support\Carbon::parse($o['date'])->translatedFormat('j M Y') }}</p>
                    <form method="POST" action="{{ route('admin.verifikasi-laporan.not-held') }}" class="mt-2 flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="meeting_id" value="{{ $o['meeting_id'] }}">
                        <input type="hidden" name="tutor_id" value="{{ $o['tutor_id'] }}">
                        <select name="category" class="field" aria-label="Kategori" required><option value="">Pilih kategori…</option>@foreach ($categories as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select>
                        <input type="text" name="reason" class="field" placeholder="Alasan" required maxlength="1000">
                        <button type="submit" class="btn btn-secondary">Catat Tidak Terlaksana</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
