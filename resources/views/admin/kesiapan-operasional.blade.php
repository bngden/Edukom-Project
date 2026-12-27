@php
    use App\Support\Format;

    $query = fn (array $extra = []) => array_filter(['tab' => $tab === 'kendala' ? 'kendala' : null, 'sekolah' => $schoolId, ...$extra]);
    $correctBag = $errors->getBag('correct');
    $issueBag = $errors->getBag('issue');
    $progressBag = $errors->getBag('progress');
    $failedMeeting = (int) old('meeting_id');
    $failedIssue = (int) old('issue_id');
@endphp
<x-layouts.admin title="Kesiapan Operasional">
    <p class="max-w-[72ch] text-muted">
        Kesiapan perangkat setiap Pertemuan Terbit dan kendala nonperangkat. Halaman ini tidak mengubah jadwal: bila perlu,
        sesuaikan lewat penjadwalan ulang atau pembatalan di halaman Jadwal.
    </p>

    <nav aria-label="Bagian" class="mt-5 flex gap-1 border-b border-line">
        @foreach (['kesiapan' => 'Kesiapan Pertemuan', 'kendala' => 'Kendala Nonperangkat'] as $key => $label)
            <a href="{{ route('admin.kesiapan-operasional', array_filter(['tab' => $key === 'kendala' ? 'kendala' : null, 'sekolah' => $schoolId])) }}"
               @if ($tab === $key) aria-current="page" @endif
               @class(['-mb-px border-b-2 px-3 py-2 font-medium', 'border-royal text-royal' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($correctBag->has('general'))<x-admin.alert class="mt-4">{{ $correctBag->first('general') }}</x-admin.alert>@endif
    @if ($progressBag->has('general'))<x-admin.alert class="mt-4">{{ $progressBag->first('general') }}</x-admin.alert>@endif
    @if ($issueBag->has('general'))<x-admin.alert class="mt-4">{{ $issueBag->first('general') }}</x-admin.alert>@endif

    @if ($tab === 'kesiapan')
        <p class="mt-4 rounded-control bg-quiet px-3.5 py-2.5 text-caption">
            @if ($windowDays === null)
                Jendela peringatan kesiapan: <strong>Belum Dikonfigurasi</strong>. Owner menetapkannya di Parameter Kebijakan; sebelum itu Pertemuan yang belum siap belum masuk Daftar Tindak Lanjut.
            @else
                Pertemuan yang Belum atau Sebagian Siap dalam {{ $windowDays }} hari ke depan masuk Daftar Tindak Lanjut.
            @endif
        </p>

        <form method="GET" class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
            <label class="col-span-2 flex flex-col gap-1.5">
                <span class="font-medium">Sekolah</span>
                <select name="sekolah" class="field sm:min-w-[200px]">
                    <option value="">Semua sekolah</option>
                    @foreach ($schools as $school)
                        <option value="{{ $school->id }}" @selected($schoolId === $school->id)>{{ $school->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-span-2 flex flex-col gap-1.5">
                <span class="font-medium">Status</span>
                <select name="status" class="field">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">Pertemuan dari</span><input type="date" name="dari" value="{{ $dateFrom }}" class="field min-w-0"></label>
            <label class="flex flex-col gap-1.5"><span class="font-medium">sampai</span><input type="date" name="sampai" value="{{ $dateTo }}" class="field min-w-0"></label>
            <button type="submit" class="btn btn-secondary max-sm:col-span-2">Saring</button>
        </form>

        @if ($rows === [])
            <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">Tidak ada Pertemuan Terbit mendatang yang cocok dengan saringan ini.</p>
        @else
            <ol class="mt-6 overflow-hidden rounded-card border border-line">
                @foreach ($rows as $row)
                    @php $m = $row['meeting']; $c = $row['correction']; @endphp
                    <li @class(['grid gap-x-6 gap-y-2 px-5 py-4 sm:grid-cols-[9rem_minmax(0,1fr)_auto]', 'border-t border-line' => ! $loop->first])>
                        <div class="whitespace-nowrap">
                            <p class="font-medium">{{ $m->date->locale('id')->translatedFormat('D, j M Y') }}</p>
                            <p class="text-caption text-muted">{{ $m->timeLabel() }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="font-medium">{{ collect([$m->group?->name, $m->school?->name])->filter()->join(', ') }}</p>
                            <p class="text-caption text-muted">{{ $m->program?->name }}</p>
                            <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span class="text-caption text-muted">Otomatis:</span>
                                <x-chip :tone="$row['automatic']->tone()">{{ $row['automatic']->label() }}</x-chip>
                                @if ($c)
                                    <span class="text-caption text-muted">Koreksi Admin:</span>
                                    <x-chip :tone="$c->status->tone()">{{ $c->status->label() }}</x-chip>
                                @endif
                            </p>
                            @if ($row['automatic']->value !== 'school_device')
                                <p class="mt-1 text-caption text-muted">
                                    Kebutuhan {{ $row['need'] }} laptop{{ $row['allocated'] !== null ? ', dialokasikan '.$row['allocated'].', terdistribusi '.$row['distributed'] : '; data pengantaran perangkat belum tersedia' }}.
                                </p>
                            @endif
                            @if ($c)
                                <p class="mt-2 rounded-control bg-quiet px-3 py-2 text-caption">
                                    Dikoreksi {{ Format::dateTime($c->created_at) }} oleh {{ $c->author?->name ?? 'pengguna' }}: {{ $c->reason }}
                                </p>
                            @endif
                        </div>
                        <div class="sm:text-right">
                            @if ($row['automatic']->value !== 'school_device')
                                <button type="button" class="btn btn-secondary" data-dialog-open="koreksi-{{ $m->id }}" commandfor="koreksi-{{ $m->id }}" command="show-modal">Koreksi status</button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>

            @foreach ($rows as $row)
                @php $m = $row['meeting']; $mine = $failedMeeting === $m->id && ($correctBag->has('status') || $correctBag->has('reason') || $correctBag->has('general')); @endphp
                @continue($row['automatic']->value === 'school_device')
                <dialog id="koreksi-{{ $m->id }}" aria-labelledby="judul-koreksi-{{ $m->id }}" @if ($mine) data-open-on-load @endif
                        class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                    <form method="POST" action="{{ route('admin.kesiapan-operasional.correct', $m) }}" class="flex flex-col gap-5 p-6" novalidate>
                        @csrf
                        <input type="hidden" name="meeting_id" value="{{ $m->id }}">
                        <div>
                            <h2 id="judul-koreksi-{{ $m->id }}" class="text-[18px] leading-[26px] font-semibold">Koreksi status kesiapan</h2>
                            <p class="text-muted">{{ $m->group?->name }}, {{ $m->school?->name }}, {{ Format::date($m->date, true) }}</p>
                            <p class="mt-1 text-caption text-muted">Status otomatis ({{ $row['automatic']->label() }}) tidak diubah; koreksi tampil berdampingan.</p>
                        </div>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Status menurut lapangan</span>
                            <select name="status" required class="field">
                                @foreach ($correctable as $s)
                                    <option value="{{ $s->value }}" @selected($mine && old('status') === $s->value)>{{ $s->label() }}</option>
                                @endforeach
                            </select>
                            @if ($mine && $correctBag->has('status'))<span class="text-caption text-danger">{{ $correctBag->first('status') }}</span>@endif
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Alasan</span>
                            <textarea name="reason" rows="3" maxlength="1000" required class="field h-auto py-2.5" placeholder="Misalnya: laptop sudah diantar, belum dicatat di sistem">{{ $mine ? old('reason') : '' }}</textarea>
                            @if ($mine && $correctBag->has('reason'))<span class="text-caption text-danger">{{ $correctBag->first('reason') }}</span>@endif
                        </label>
                        <div class="flex justify-end gap-3">
                            <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                            <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Simpan koreksi</button>
                        </div>
                    </form>
                </dialog>
            @endforeach
        @endif
    @else
        <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="tab" value="kendala">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Sekolah</span>
                    <select name="sekolah" class="field sm:min-w-[200px]">
                        <option value="">Semua sekolah</option>
                        @foreach ($schools as $school)
                            <option value="{{ $school->id }}" @selected($schoolId === $school->id)>{{ $school->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn btn-secondary">Saring</button>
            </form>
            @if ($schoolId)
                <button type="button" class="btn btn-primary" data-dialog-open="catat-kendala" commandfor="catat-kendala" command="show-modal">Catat kendala</button>
            @else
                <p class="text-caption text-muted">Pilih sekolah untuk mencatat kendala baru.</p>
            @endif
        </div>

        <nav aria-label="Status kendala" class="mt-4 flex gap-1 border-b border-line">
            @foreach ($issueTabs as $key => $label)
                <a href="{{ route('admin.kesiapan-operasional', $query(['tab' => 'kendala', 'status' => $key])) }}"
                   @if ($issueTab === $key) aria-current="page" @endif
                   @class(['-mb-px border-b-2 px-3 py-2 font-medium', 'border-royal text-royal' => $issueTab === $key, 'border-transparent text-muted hover:text-ink' => $issueTab !== $key])>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($issues->isEmpty())
            <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada kendala nonperangkat pada tampilan ini.</p>
        @else
            <ol class="mt-6 overflow-hidden rounded-card border border-line">
                @foreach ($issues as $issue)
                    <li @class(['grid gap-x-6 gap-y-2 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_auto]', 'border-t border-line' => ! $loop->first])>
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 font-medium">
                                {{ $issue->school?->name }}
                                <x-chip :tone="$issue->status->tone()">{{ $issue->status->label() }}</x-chip>
                                <span class="text-caption font-normal text-muted">{{ $issue->category->label() }}</span>
                            </p>
                            <p class="mt-0.5">{{ $issue->description }}</p>
                            <p class="mt-1 text-caption text-muted">Pihak terkait: {{ $issue->party }}.@if ($issue->action) Tindakan: {{ $issue->action }}@endif</p>
                            @if ($issue->final_action)<p class="mt-1 text-caption">Tindakan akhir: {{ $issue->final_action }}</p>@endif
                            <p class="mt-1.5 text-caption text-muted">Pertemuan terdampak:</p>
                            <ul class="text-caption">
                                @foreach ($issue->meetings as $m)
                                    <li>
                                        {{ Format::date($m->date, true) }} {{ $m->timeLabel() }}, {{ $m->group?->name }}{{ $m->isCancelled() ? ' (Dibatalkan)' : '' }}
                                        @if ($m->schedule)
                                            <a class="link" href="{{ route('admin.jadwal', ['sekolah' => $m->school_id, 'tahun' => $m->schedule->academic_year, 'semester' => $m->schedule->semester->value]) }}">Sesuaikan di Jadwal</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <details class="mt-2 text-caption">
                                <summary class="cursor-pointer text-muted">Riwayat perkembangan ({{ $issue->updates->count() }})</summary>
                                <ul class="mt-1 space-y-1">
                                    @foreach ($issue->updates as $u)
                                        <li>{{ Format::dateTime($u->created_at) }}, {{ $u->status->label() }}{{ $u->author ? ' oleh '.$u->author->name : '' }}{{ $u->note ? ' — '.$u->note : '' }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        </div>
                        <div class="sm:text-right">
                            @unless ($issue->isResolved())
                                <button type="button" class="btn btn-secondary" data-dialog-open="progres-{{ $issue->id }}" commandfor="progres-{{ $issue->id }}" command="show-modal">Catat perkembangan</button>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="mt-4">{{ $issues->links() }}</div>

            @foreach ($issues->getCollection()->reject->isResolved() as $issue)
                @php $mine = $failedIssue === $issue->id && $progressBag->isNotEmpty(); @endphp
                <dialog id="progres-{{ $issue->id }}" aria-labelledby="judul-progres-{{ $issue->id }}" @if ($mine) data-open-on-load @endif
                        class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                    <form method="POST" action="{{ route('admin.kesiapan-operasional.issues.update', $issue) }}" class="flex flex-col gap-5 p-6" novalidate>
                        @csrf
                        <input type="hidden" name="issue_id" value="{{ $issue->id }}">
                        <div>
                            <h2 id="judul-progres-{{ $issue->id }}" class="text-[18px] leading-[26px] font-semibold">Catat perkembangan</h2>
                            <p class="text-muted">{{ $issue->school?->name }}, {{ $issue->category->label() }}</p>
                        </div>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Status</span>
                            <select name="status" required class="field">
                                @foreach ($progressStatuses as $s)
                                    <option value="{{ $s->value }}" @selected($mine && old('status') === $s->value)>{{ $s->label() }}</option>
                                @endforeach
                            </select>
                            @if ($mine && $progressBag->has('status'))<span class="text-caption text-danger">{{ $progressBag->first('status') }}</span>@endif
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Tindakan yang sedang dilakukan <span class="font-normal text-muted">(opsional)</span></span>
                            <textarea name="action" rows="2" maxlength="2000" class="field h-auto py-2.5">{{ $mine ? old('action') : $issue->action }}</textarea>
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Tindakan akhir <span class="font-normal text-muted">(wajib bila Selesai)</span></span>
                            <textarea name="final_action" rows="2" maxlength="2000" class="field h-auto py-2.5">{{ $mine ? old('final_action') : '' }}</textarea>
                            @if ($mine && $progressBag->has('final_action'))<span class="text-caption text-danger">{{ $progressBag->first('final_action') }}</span>@endif
                        </label>
                        <label class="flex flex-col gap-1.5">
                            <span class="font-medium">Catatan <span class="font-normal text-muted">(opsional)</span></span>
                            <textarea name="note" rows="2" maxlength="2000" class="field h-auto py-2.5">{{ $mine ? old('note') : '' }}</textarea>
                        </label>
                        <div class="flex justify-end gap-3">
                            <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                            <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Simpan</button>
                        </div>
                    </form>
                </dialog>
            @endforeach
        @endif

        @if ($schoolId)
            @php $mineNew = $issueBag->isNotEmpty() && (int) old('school_id') === $schoolId; @endphp
            <dialog id="catat-kendala" aria-labelledby="judul-catat-kendala" @if ($mineNew) data-open-on-load @endif
                    class="m-auto w-[min(520px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                <form method="POST" action="{{ route('admin.kesiapan-operasional.issues.store') }}" class="flex max-h-[90vh] flex-col gap-5 overflow-y-auto p-6" novalidate>
                    @csrf
                    <input type="hidden" name="school_id" value="{{ $schoolId }}">
                    <h2 id="judul-catat-kendala" class="text-[18px] leading-[26px] font-semibold">Catat kendala nonperangkat</h2>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Kategori</span>
                        <select name="category" required class="field">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}" @selected(old('category') === $cat->value)>{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                        @if ($issueBag->has('category'))<span class="text-caption text-danger">{{ $issueBag->first('category') }}</span>@endif
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Uraian</span>
                        <textarea name="description" rows="3" maxlength="2000" required class="field h-auto py-2.5">{{ old('description') }}</textarea>
                        @if ($issueBag->has('description'))<span class="text-caption text-danger">{{ $issueBag->first('description') }}</span>@endif
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Pihak terkait</span>
                        <input type="text" name="party" maxlength="255" required value="{{ old('party') }}" class="field" placeholder="Misalnya: Kepala sekolah, PLN">
                        @if ($issueBag->has('party'))<span class="text-caption text-danger">{{ $issueBag->first('party') }}</span>@endif
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tindakan <span class="font-normal text-muted">(opsional)</span></span>
                        <textarea name="action" rows="2" maxlength="2000" class="field h-auto py-2.5">{{ old('action') }}</textarea>
                    </label>
                    <fieldset class="flex flex-col gap-1.5">
                        <legend class="font-medium">Pertemuan terdampak</legend>
                        @forelse ($meetingChoices as $m)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="meeting_ids[]" value="{{ $m->id }}" @checked(in_array($m->id, (array) old('meeting_ids'), true))>
                                <span>{{ Format::date($m->date, true) }} {{ $m->timeLabel() }}, {{ $m->group?->name }}</span>
                            </label>
                        @empty
                            <p class="text-muted">Sekolah ini belum punya Pertemuan Terbit.</p>
                        @endforelse
                        @if ($issueBag->has('meeting_ids'))<span class="text-caption text-danger">{{ $issueBag->first('meeting_ids') }}</span>@endif
                    </fieldset>
                    <div class="flex justify-end gap-3">
                        <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                        <button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…">Catat kendala</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endif
</x-layouts.admin>
