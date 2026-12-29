@php
    use App\Support\Format;

    $query = fn (array $extra = []) => array_filter(['tab' => $tab === 'kendala' ? 'kendala' : null, 'sekolah' => $schoolId, ...$extra]);
    $correctBag = $errors->getBag('correct');
    $issueBag = $errors->getBag('issue');
    $progressBag = $errors->getBag('progress');
    $failedMeeting = (int) old('meeting_id');
    $failedIssue = (int) old('issue_id');
    $tone = fn ($s) => match ($s->value) { 'ready' => 'neutral', 'partial' => 'warning', 'not_ready' => 'danger', default => 'neutral' };
@endphp
<x-layouts.admin title="Kesiapan Operasional">
    <nav aria-label="Bagian" class="flex gap-1 overflow-x-auto border-b border-line">
        @foreach (['kesiapan' => 'Kesiapan Pertemuan', 'kendala' => 'Kendala Nonperangkat'] as $key => $label)
            <a href="{{ route('admin.kesiapan-operasional', array_filter(['tab' => $key === 'kendala' ? 'kendala' : null, 'sekolah' => $schoolId])) }}"
               @if ($tab === $key) aria-current="page" @endif
               @class(['-mb-px inline-flex min-h-[44px] items-center whitespace-nowrap border-b-2 px-4 text-[14px] font-medium', 'border-royal text-royal' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($correctBag->has('general'))<x-admin.alert class="mt-4">{{ $correctBag->first('general') }}</x-admin.alert>@endif
    @if ($progressBag->has('general'))<x-admin.alert class="mt-4">{{ $progressBag->first('general') }}</x-admin.alert>@endif
    @if ($issueBag->has('general'))<x-admin.alert class="mt-4">{{ $issueBag->first('general') }}</x-admin.alert>@endif

    @if ($tab === 'kesiapan')
        <form method="GET" class="mt-5 grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
            <x-admin.field label="Sekolah" class="col-span-2">
                <select name="sekolah" class="admin-control md:min-w-[200px]">
                    <option value="">Semua sekolah</option>
                    @foreach ($schools as $school)
                        <option value="{{ $school->id }}" @selected($schoolId === $school->id)>{{ $school->name }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="Status" class="col-span-2">
                <select name="status" class="admin-control">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="Dari"><input type="date" name="dari" value="{{ $dateFrom }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
            <x-admin.field label="Sampai"><input type="date" name="sampai" value="{{ $dateTo }}" class="admin-control min-w-0 tabular-nums"></x-admin.field>
            <x-admin.button type="submit" class="max-md:col-span-2">Terapkan</x-admin.button>
        </form>

        <p class="mt-3 text-[13px] text-muted tabular-nums">
            @if ($windowDays === null)
                Jendela peringatan kesiapan: Belum Dikonfigurasi. Owner menetapkannya di Parameter Kebijakan.
            @else
                Pertemuan yang Belum atau Sebagian Siap dalam {{ $windowDays }} hari ke depan masuk Daftar Tindak Lanjut.
            @endif
        </p>

        @if ($rows->isEmpty())
            <p class="mt-6 rounded-card border border-line bg-white px-5 py-8 text-center text-muted">Tidak ada Pertemuan Terbit mendatang yang cocok dengan saringan ini.</p>
        @else
            <x-admin.table :heads="['Tanggal', 'Jam', 'Kelompok', 'Laptop', 'Status', '']" class="mt-4">
                @foreach ($rows as $row)
                    @php $m = $row['meeting']; $c = $row['correction']; $school = $row['automatic']->value === 'school_device'; @endphp
                    <tr class="align-top">
                        <x-admin.td label="Tanggal" class="whitespace-nowrap tabular-nums">{{ $m->date->locale('id')->translatedFormat('D, j M Y') }}</x-admin.td>
                        <x-admin.td label="Jam" class="whitespace-nowrap tabular-nums">{{ $m->timeLabel() }}</x-admin.td>
                        <x-admin.td label="Kelompok" strong>
                            {{ $m->group?->label() }}
                            <span class="block text-[13px] font-normal text-muted">{{ $m->school?->name }}, {{ $m->program?->name }}</span>
                        </x-admin.td>
                        <x-admin.td label="Laptop" class="tabular-nums">
                            @if ($school)
                                —
                            @else
                                {{ $row['allocated'] !== null ? $row['allocated'].' dari '.$row['need'] : '— dari '.$row['need'] }}
                                @if ($row['allocated'] !== null)<span class="block text-[13px] text-muted">terdistribusi {{ $row['distributed'] }}</span>@endif
                            @endif
                        </x-admin.td>
                        <x-admin.td label="Status">
                            <x-admin.status :tone="$tone($row['automatic'])">{{ $row['automatic']->label() }}</x-admin.status>
                            @if ($c)
                                <span class="block text-[13px] text-muted">Koreksi Admin: {{ $c->status->label() }}</span>
                                <span class="mt-1 block text-[13px] font-normal text-muted tabular-nums">Dikoreksi {{ Format::dateTime($c->created_at) }} oleh {{ $c->author?->name ?? 'pengguna' }}: {{ $c->reason }}</span>
                            @endif
                        </x-admin.td>
                        <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                            @unless ($school)
                                <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="koreksi-{{ $m->id }}" commandfor="koreksi-{{ $m->id }}" command="show-modal">Koreksi status</x-admin.button>
                            @endunless
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
            <div class="mt-3"><x-admin.pager :paginator="$rows" /></div>

            @foreach ($rows as $row)
                @php $m = $row['meeting']; $mine = $failedMeeting === $m->id && ($correctBag->has('status') || $correctBag->has('reason') || $correctBag->has('general')); @endphp
                @continue($row['automatic']->value === 'school_device')
                <x-admin.dialog :id="'koreksi-'.$m->id" title="Koreksi status kesiapan" :open-on-load="$mine">
                    <form method="POST" action="{{ route('admin.kesiapan-operasional.correct', $m) }}" class="flex flex-col gap-5" novalidate>
                        @csrf
                        <input type="hidden" name="meeting_id" value="{{ $m->id }}">
                        <div class="-mt-3">
                            <p class="text-muted tabular-nums">{{ $m->group?->label() }}, {{ $m->school?->name }}, {{ Format::date($m->date, true) }}</p>
                            <p class="mt-1 text-[13px] text-muted">Status otomatis ({{ $row['automatic']->label() }}) tidak diubah; koreksi tampil berdampingan.</p>
                        </div>
                        <x-admin.field label="Status menurut lapangan" :error="$mine && $correctBag->has('status') ? $correctBag->first('status') : null">
                            <select name="status" required class="admin-control">
                                @foreach ($correctable as $s)
                                    <option value="{{ $s->value }}" @selected($mine && old('status') === $s->value)>{{ $s->label() }}</option>
                                @endforeach
                            </select>
                        </x-admin.field>
                        <x-admin.field label="Alasan" :error="$mine && $correctBag->has('reason') ? $correctBag->first('reason') : null">
                            <textarea name="reason" rows="3" maxlength="1000" required class="admin-control h-auto py-2.5" placeholder="Misalnya: laptop sudah diantar, belum dicatat di sistem">{{ $mine ? old('reason') : '' }}</textarea>
                        </x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Simpan koreksi</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endforeach
        @endif
    @else
        <div class="mt-5 flex flex-wrap items-end justify-between gap-3 max-md:flex-col max-md:items-stretch">
            <form method="GET" class="flex flex-wrap items-end gap-3 max-md:flex-col max-md:items-stretch">
                <input type="hidden" name="tab" value="kendala">
                <x-admin.field label="Sekolah">
                    <select name="sekolah" class="admin-control md:min-w-[200px]">
                        <option value="">Semua sekolah</option>
                        @foreach ($schools as $school)
                            <option value="{{ $school->id }}" @selected($schoolId === $school->id)>{{ $school->name }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <x-admin.button type="submit">Terapkan</x-admin.button>
            </form>
            @if ($schoolId)
                <x-admin.button variant="primary" data-dialog-open="catat-kendala" commandfor="catat-kendala" command="show-modal">Catat kendala</x-admin.button>
            @else
                <p class="text-[13px] text-muted">Pilih sekolah untuk mencatat kendala baru.</p>
            @endif
        </div>

        <nav aria-label="Status kendala" class="mt-4 flex gap-1 overflow-x-auto border-b border-line">
            @foreach ($issueTabs as $key => $label)
                <a href="{{ route('admin.kesiapan-operasional', $query(['tab' => 'kendala', 'status' => $key])) }}"
                   @if ($issueTab === $key) aria-current="page" @endif
                   @class(['-mb-px inline-flex min-h-[44px] items-center whitespace-nowrap border-b-2 px-4 text-[14px] font-medium', 'border-royal text-royal' => $issueTab === $key, 'border-transparent text-muted hover:text-ink' => $issueTab !== $key])>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($issues->isEmpty())
            <p class="mt-6 rounded-card border border-line bg-white px-5 py-8 text-center text-muted">Belum ada kendala nonperangkat pada tampilan ini.</p>
        @else
            <x-admin.table :heads="['Sekolah', 'Kategori', 'Uraian', 'Status', '']" class="mt-4">
                @foreach ($issues as $issue)
                    <tr class="align-top">
                        <x-admin.td label="Sekolah" strong>{{ $issue->school?->name }}</x-admin.td>
                        <x-admin.td label="Kategori">{{ $issue->category->label() }}</x-admin.td>
                        <x-admin.td label="Uraian" class="max-w-[420px]">
                            <p>{{ $issue->description }}</p>
                            <p class="mt-1 text-[13px] text-muted">Pihak terkait: {{ $issue->party }}.@if ($issue->action) Tindakan: {{ $issue->action }}@endif</p>
                            @if ($issue->final_action)<p class="mt-1 text-[13px]">Tindakan akhir: {{ $issue->final_action }}</p>@endif
                            <p class="mt-2 text-[13px] text-muted">Pertemuan terdampak:</p>
                            <ul class="text-[13px] tabular-nums">
                                @foreach ($issue->meetings as $m)
                                    <li>
                                        {{ Format::date($m->date, true) }} {{ $m->timeLabel() }}, {{ $m->group?->label() }}{{ $m->isCancelled() ? ' (Dibatalkan)' : '' }}
                                        @if ($m->schedule)
                                            <a class="link" href="{{ route('admin.jadwal', ['sekolah' => $m->school_id, 'tahun' => $m->schedule->academic_year, 'semester' => $m->schedule->semester->value]) }}">Sesuaikan di Jadwal</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <details class="mt-2 text-[13px]">
                                <summary class="min-h-[44px] cursor-pointer py-3 text-muted">Riwayat perkembangan ({{ $issue->updates->count() }})</summary>
                                <ul class="space-y-1 tabular-nums">
                                    @foreach ($issue->updates as $u)
                                        <li>{{ Format::dateTime($u->created_at) }}, {{ $u->status->label() }}{{ $u->author ? ' oleh '.$u->author->name : '' }}{{ $u->note ? ' — '.$u->note : '' }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        </x-admin.td>
                        <x-admin.td label="Status"><x-admin.status :tone="$issue->isResolved() ? 'success' : 'warning'">{{ $issue->status->label() }}</x-admin.status></x-admin.td>
                        <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                            @unless ($issue->isResolved())
                                <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="progres-{{ $issue->id }}" commandfor="progres-{{ $issue->id }}" command="show-modal">Catat perkembangan</x-admin.button>
                            @endunless
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
            <div class="mt-4"><x-admin.pager :paginator="$issues" /></div>

            @foreach ($issues->getCollection()->reject->isResolved() as $issue)
                @php $mine = $failedIssue === $issue->id && $progressBag->isNotEmpty(); @endphp
                <x-admin.dialog :id="'progres-'.$issue->id" title="Catat perkembangan" :open-on-load="$mine">
                    <form method="POST" action="{{ route('admin.kesiapan-operasional.issues.update', $issue) }}" class="flex flex-col gap-5" novalidate>
                        @csrf
                        <input type="hidden" name="issue_id" value="{{ $issue->id }}">
                        <p class="-mt-3 text-muted">{{ $issue->school?->name }}, {{ $issue->category->label() }}</p>
                        <x-admin.field label="Status" :error="$mine && $progressBag->has('status') ? $progressBag->first('status') : null">
                            <select name="status" required class="admin-control">
                                @foreach ($progressStatuses as $s)
                                    <option value="{{ $s->value }}" @selected($mine && old('status') === $s->value)>{{ $s->label() }}</option>
                                @endforeach
                            </select>
                        </x-admin.field>
                        <x-admin.field label="Tindakan yang sedang dilakukan (opsional)">
                            <textarea name="action" rows="2" maxlength="2000" class="admin-control h-auto py-2.5">{{ $mine ? old('action') : $issue->action }}</textarea>
                        </x-admin.field>
                        <x-admin.field label="Tindakan akhir (wajib bila Selesai)" :error="$mine && $progressBag->has('final_action') ? $progressBag->first('final_action') : null">
                            <textarea name="final_action" rows="2" maxlength="2000" class="admin-control h-auto py-2.5">{{ $mine ? old('final_action') : '' }}</textarea>
                        </x-admin.field>
                        <x-admin.field label="Catatan (opsional)">
                            <textarea name="note" rows="2" maxlength="2000" class="admin-control h-auto py-2.5">{{ $mine ? old('note') : '' }}</textarea>
                        </x-admin.field>
                        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                            <x-admin.button data-dialog-close>Batal</x-admin.button>
                            <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Simpan</x-admin.button>
                        </div>
                    </form>
                </x-admin.dialog>
            @endforeach
        @endif

        @if ($schoolId)
            @php $mineNew = $issueBag->isNotEmpty() && (int) old('school_id') === $schoolId; @endphp
            <x-admin.dialog id="catat-kendala" title="Catat kendala nonperangkat" :open-on-load="$mineNew">
                <form method="POST" action="{{ route('admin.kesiapan-operasional.issues.store') }}" class="flex flex-col gap-5" novalidate>
                    @csrf
                    <input type="hidden" name="school_id" value="{{ $schoolId }}">
                    <x-admin.field label="Kategori" :error="$issueBag->has('category') ? $issueBag->first('category') : null">
                        <select name="category" required class="admin-control">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}" @selected(old('category') === $cat->value)>{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </x-admin.field>
                    <x-admin.field label="Uraian" :error="$issueBag->has('description') ? $issueBag->first('description') : null">
                        <textarea name="description" rows="3" maxlength="2000" required class="admin-control h-auto py-2.5">{{ old('description') }}</textarea>
                    </x-admin.field>
                    <x-admin.field label="Pihak terkait" :error="$issueBag->has('party') ? $issueBag->first('party') : null">
                        <input type="text" name="party" maxlength="255" required value="{{ old('party') }}" class="admin-control" placeholder="Misalnya: Kepala sekolah, PLN">
                    </x-admin.field>
                    <x-admin.field label="Tindakan (opsional)">
                        <textarea name="action" rows="2" maxlength="2000" class="admin-control h-auto py-2.5">{{ old('action') }}</textarea>
                    </x-admin.field>
                    <fieldset class="flex flex-col gap-1">
                        <legend class="mb-1.5 text-[13px] font-medium">Pertemuan terdampak</legend>
                        @forelse ($meetingChoices as $m)
                            <label class="flex min-h-[44px] items-center gap-2.5 tabular-nums">
                                <input type="checkbox" name="meeting_ids[]" value="{{ $m->id }}" class="size-4 accent-royal" @checked(in_array($m->id, (array) old('meeting_ids'), true))>
                                <span>{{ Format::date($m->date, true) }} {{ $m->timeLabel() }}, {{ $m->group?->label() }}</span>
                            </label>
                        @empty
                            <p class="text-muted">Sekolah ini belum punya Pertemuan Terbit.</p>
                        @endforelse
                        @if ($issueBag->has('meeting_ids'))<span class="text-[13px] text-danger">{{ $issueBag->first('meeting_ids') }}</span>@endif
                    </fieldset>
                    <div class="flex justify-end gap-3 max-md:flex-col-reverse">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary" data-pending-label="Menyimpan…">Catat kendala</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endif
    @endif
</x-layouts.admin>
