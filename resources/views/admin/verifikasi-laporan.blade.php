<x-layouts.admin title="Verifikasi Laporan">
    @if (session('status'))
        <x-admin.alert tone="success" class="mb-4">{{ session('status') }}</x-admin.alert>
    @endif
    @if ($errors->any())
        <x-admin.alert class="mb-4">{{ $errors->first() }}</x-admin.alert>
    @endif

    <nav aria-label="Bagian" class="flex gap-1 overflow-x-auto border-b border-line">
        <a href="#laporan-masuk" class="-mb-px inline-flex min-h-[44px] items-center whitespace-nowrap border-b-2 border-royal px-4 text-[14px] font-medium text-royal">Laporan masuk</a>
        <a href="#lewat-tenggat" class="-mb-px inline-flex min-h-[44px] items-center whitespace-nowrap border-b-2 border-transparent px-4 text-[14px] font-medium text-muted hover:text-ink tabular-nums">Lewat tenggat ({{ count($overdue) }})</a>
    </nav>

    <section id="laporan-masuk" aria-label="Laporan masuk" class="mt-5 scroll-mt-6">
        <form method="GET" action="{{ route('admin.verifikasi-laporan') }}" class="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
            <x-admin.field label="Status" class="max-md:col-span-2">
                <select name="status" class="admin-control">
                    <option value="submitted" @selected(in_array($filters['status'], [null, 'submitted'], true))>Menunggu Verifikasi</option>
                    <option value="verified" @selected($filters['status'] === 'verified')>Terverifikasi</option>
                    <option value="needs_revision" @selected($filters['status'] === 'needs_revision')>Perlu Perbaikan</option>
                    <option value="all" @selected($filters['status'] === 'all')>Semua</option>
                </select>
            </x-admin.field>
            <x-admin.field label="Sekolah" class="max-md:col-span-2">
                <select name="school_id" class="admin-control"><option value="">Semua</option>@foreach ($schools as $s)<option value="{{ $s->id }}" @selected((int) $filters['school_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select>
            </x-admin.field>
            <x-admin.button type="submit" class="max-md:col-span-2">Terapkan</x-admin.button>
        </form>

        @if ($items->isEmpty())
            <p class="mt-4 rounded-card border border-line bg-white px-6 py-10 text-center text-muted">Tidak ada laporan pada status ini.</p>
        @else
            <x-admin.table :heads="['Pertemuan', 'Kelompok', 'Tentor', 'Dikirim', 'Status', '']" class="mt-4">
                @foreach ($items as $r)
                    <tr class="align-top">
                        <x-admin.td label="Pertemuan" strong class="whitespace-nowrap tabular-nums">
                            {{ $r->meeting->date->translatedFormat('j M Y') }}
                            <span class="block text-[13px] font-normal text-muted">{{ $r->meeting->school->name }}</span>
                        </x-admin.td>
                        <x-admin.td label="Kelompok">
                            {{ $r->meeting->group->label() }}
                            <span class="block text-[13px] text-muted">{{ $r->meeting->program->name }}</span>
                        </x-admin.td>
                        <x-admin.td label="Tentor">{{ $r->tutor->name }}</x-admin.td>
                        <x-admin.td label="Dikirim" class="whitespace-nowrap tabular-nums">
                            {{ $r->submitted_at->translatedFormat('j M Y H.i') }}
                            <span class="block text-[13px] text-muted">v{{ $r->version }}</span>
                        </x-admin.td>
                        <x-admin.td label="Status">
                            <x-admin.status :tone="$r->status->tone()">{{ $r->status->label() }}</x-admin.status>
                            @if (! empty($r->snapshot['summary']))<span class="mt-1 block text-[13px] text-muted">{{ $r->snapshot['summary'] }}</span>@endif
                            @foreach ($r->differences as $d)<span class="mt-1 block text-[13px] text-muted">Info: {{ $d }}</span>@endforeach
                            @if ($r->status->value !== 'submitted' && $r->review)
                                <span class="mt-1 block text-[13px] text-muted tabular-nums">Diputuskan {{ $r->review->reviewer?->name }}, {{ $r->review->reviewed_at->translatedFormat('j M Y H.i') }}{{ $r->review->note ? ', '.$r->review->note : '' }}</span>
                            @endif
                        </x-admin.td>
                        <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                            @if ($r->status->value === 'submitted')
                                <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="periksa-{{ $r->id }}" commandfor="periksa-{{ $r->id }}" command="show-modal">Periksa</x-admin.button>
                            @endif
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
            <div class="mt-3"><x-admin.pager :paginator="$items" /></div>

            @foreach ($items as $r)
                @continue($r->status->value !== 'submitted')
                @php $c = $r->content; @endphp
                <x-admin.dialog :id="'periksa-'.$r->id" :width="640" :title="'Periksa laporan '.$r->meeting->group->label()">
                    <p class="-mt-3 mb-5 text-muted tabular-nums">{{ $r->meeting->date->translatedFormat('j M Y') }}, {{ $r->meeting->school->name }}, {{ $r->tutor->name }}</p>
                    <details class="mb-5 rounded-control border border-line p-4" open>
                        <summary class="min-h-[44px] cursor-pointer py-2.5 font-medium">Isi laporan tentor</summary>
                        <dl class="mt-1 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2">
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
                                        <p class="tabular-nums">@foreach ($c['attendance_summary'] as $label => $n){{ $label }} {{ $n }}{{ ! $loop->last ? ' · ' : '' }}@endforeach</p>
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
                    <form method="POST" action="{{ route('admin.verifikasi-laporan.decide', $r) }}" class="flex flex-col gap-5">
                        @csrf
                        @foreach ($criteria as $i => $cr)
                            <fieldset class="flex flex-col gap-1.5">
                                <legend class="mb-1.5 text-[13px] font-medium">{{ $cr }}</legend>
                                <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="met[{{ $i }}]" value="1" required class="size-4 accent-royal"> Terpenuhi</label>
                                <label class="flex min-h-[44px] items-center gap-2.5"><input type="radio" name="met[{{ $i }}]" value="0" class="size-4 accent-royal"> Tidak Terpenuhi</label>
                            </fieldset>
                        @endforeach
                        <x-admin.field label="Catatan untuk tentor">
                            <textarea name="note" rows="3" class="admin-control h-auto py-2.5" placeholder="Wajib bila ada yang tidak terpenuhi" maxlength="2000"></textarea>
                        </x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="primary">Simpan keputusan</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endforeach
        @endif
    </section>

    <section id="lewat-tenggat" aria-labelledby="judul-tenggat" class="mt-10 scroll-mt-6">
        <h2 id="judul-tenggat" class="text-[16px] font-semibold">Laporan belum dikirim setelah tenggat</h2>
        @if (count($overdue) === 0)
            <p class="mt-3 rounded-card border border-line bg-white px-6 py-8 text-center text-muted">Tidak ada laporan yang lewat tenggat.</p>
        @else
            <x-admin.table :heads="['Pertemuan', 'Tentor', '']" class="mt-3">
                @foreach ($overdue as $o)
                    <tr>
                        <x-admin.td label="Pertemuan" strong class="tabular-nums">
                            {{ \Illuminate\Support\Carbon::parse($o['date'])->translatedFormat('j M Y') }}
                            <span class="block text-[13px] font-normal text-muted">{{ $o['school'] }}</span>
                        </x-admin.td>
                        <x-admin.td label="Tentor">{{ $o['tutor'] }}</x-admin.td>
                        <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                            <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="tidak-terlaksana-{{ $o['meeting_id'] }}-{{ $o['tutor_id'] }}" commandfor="tidak-terlaksana-{{ $o['meeting_id'] }}-{{ $o['tutor_id'] }}" command="show-modal">Catat tidak terlaksana</x-admin.button>
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>

            @foreach ($overdue as $o)
                <x-admin.dialog :id="'tidak-terlaksana-'.$o['meeting_id'].'-'.$o['tutor_id']" title="Catat tidak terlaksana">
                    <form method="POST" action="{{ route('admin.verifikasi-laporan.not-held') }}" class="flex flex-col gap-5">
                        @csrf
                        <input type="hidden" name="meeting_id" value="{{ $o['meeting_id'] }}">
                        <input type="hidden" name="tutor_id" value="{{ $o['tutor_id'] }}">
                        <p class="-mt-3 text-muted tabular-nums">{{ $o['tutor'] }}, {{ $o['school'] }}, {{ \Illuminate\Support\Carbon::parse($o['date'])->translatedFormat('j M Y') }}</p>
                        <x-admin.field label="Kategori">
                            <select name="category" class="admin-control" required><option value="">Pilih kategori…</option>@foreach ($categories as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select>
                        </x-admin.field>
                        <x-admin.field label="Alasan">
                            <textarea name="reason" rows="3" class="admin-control h-auto py-2.5" required maxlength="1000"></textarea>
                        </x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endforeach
        @endif
    </section>
</x-layouts.admin>
