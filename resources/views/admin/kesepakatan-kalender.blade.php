@php
    use App\Domain\Calendar\ClockTime;
    use App\Enums\NonEffectiveScope;
    use App\Support\Format;

    $agreementBag = $errors->getBag('agreement');
    $reviseBag = $errors->getBag('revise');
    $editBag = $errors->getBag('agreementEdit');
    $hoursBag = $errors->getBag('hours');
    $holidayBag = $errors->getBag('holiday');
    $nonEffectiveBag = $errors->getBag('nonEffective');
    $sourceSuggestions = ['Kalender Akademik Resmi', 'Surat Edaran Sekolah', 'Instruksi Kepala Sekolah'];
    $fieldError = fn ($bag, string $key) => $bag->first($key) ?: $bag->first($key.'.*');
@endphp
<x-layouts.admin title="Kesepakatan & Kalender">
    <div class="flex flex-col gap-6">
        {{-- Pemilih sekolah, tahun ajaran, dan semester (tidak dipakai tab Libur Nasional, yang berlaku untuk seluruh sekolah). --}}
        @if ($tab !== 'libur')
            <form method="GET" class="grid grid-cols-2 gap-3 md:flex md:items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <x-admin.field label="Sekolah" class="col-span-2 md:w-[320px]">
                    <select name="sekolah" class="admin-control" onchange="this.form.submit()" @disabled($schools->isEmpty())>
                        @forelse ($schools as $option)
                            <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                        @empty
                            <option value="">Belum ada sekolah aktif</option>
                        @endforelse
                    </select>
                </x-admin.field>
                <x-admin.field label="Tahun ajaran" class="md:w-[180px]">
                    <input name="tahun" value="{{ $year }}" placeholder="2026/2027" class="admin-control" onchange="this.form.submit()">
                </x-admin.field>
                <x-admin.field label="Semester" class="md:w-[180px]">
                    <select name="semester" class="admin-control" onchange="this.form.submit()">
                        @foreach ($semesters as $option)
                            <option value="{{ $option->value }}" @selected($semester === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <noscript><x-admin.button type="submit">Tampilkan</x-admin.button></noscript>
            </form>
        @endif

        {{-- Tab (tautan ke route yang sama dengan ?tab=) dan tombol tambah --}}
        <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between md:border-b md:border-line">
            <x-admin.tabs label="Bagian" :tabs="collect($tabs)->sortKeysUsing(fn ($a, $b) => array_search($a, ['jam', 'kesepakatan', 'libur', 'tidak-efektif']) <=> array_search($b, ['jam', 'kesepakatan', 'libur', 'tidak-efektif']))->all()"
                          :urls="collect($tabs)->mapWithKeys(fn ($label, $key) => [$key => route('admin.kesepakatan-kalender', [...$query, 'tab' => $key])])->all()"
                          :active="$tab" class="md:border-b-0" />
            <div class="pb-2 max-md:[&>*]:w-full">
                @if ($tab === 'kesepakatan' && $school)
                    <x-admin.button variant="primary" data-dialog-open="tambah-kesepakatan" commandfor="tambah-kesepakatan" command="show-modal">Tambah Kesepakatan</x-admin.button>
                @elseif ($tab === 'libur')
                    <form method="POST" action="{{ route('admin.kesepakatan-kalender.holidays.sync') }}" class="inline">
                        @csrf
                        <input type="hidden" name="tahun_libur" value="{{ $holidayYear }}">
                        <x-admin.button type="submit" variant="secondary">Sinkronkan dari API Indonesia</x-admin.button>
                    </form>
                    <x-admin.button variant="primary" data-dialog-open="tambah-libur" commandfor="tambah-libur" command="show-modal">Tambah Libur</x-admin.button>
                @elseif ($tab === 'tidak-efektif' && $school)
                    <x-admin.button variant="primary" data-dialog-open="tambah-tidak-efektif" commandfor="tambah-tidak-efektif" command="show-modal">Tambah Tanggal</x-admin.button>
                @endif
            </div>
        </div>

        @if ($tab !== 'libur' && $school === null)
            <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">
                Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a> terlebih dahulu.
            </p>

        {{-- ============ Tab Kesepakatan ============ --}}
        @elseif ($tab === 'kesepakatan')
            @if ($cooperationEnd === null)
                <x-admin.alert type="warning">
                    Sekolah belum memiliki catatan kerja sama tahun ajaran {{ $year }}. Kesepakatan baru dapat dicatat setelah kerja sama dicatat di
                    <a href="{{ route('admin.sekolah-mitra.show', $school) }}" class="link">Sekolah Mitra</a>.
                </x-admin.alert>
            @endif

            @if ($agreements->isEmpty())
                <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">Belum ada kesepakatan jadwal untuk {{ $year }} semester {{ $semester->label() }}.</p>
            @else
                <ul class="flex flex-col gap-4">
                    @foreach ($agreements as $agreement)
                        @php
                            $current = $agreement->supersededBy === null;
                            $status = $agreement->status();
                            $missing = $agreement->missingFields();
                        @endphp
                        @if ($current)
                            <li class="rounded-card border border-line bg-white">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-3.5">
                                    <h2 class="text-[15px] font-semibold tabular-nums">{{ $year }} {{ $semester->label() }}</h2>
                                    <span class="text-[14px]"><x-admin.status :tone="$status->tone()">{{ $status->label() }}</x-admin.status><span class="text-muted">, berlaku</span></span>
                                    <span class="ml-auto">
                                        @if ($status === \App\Enums\AgreementStatus::Incomplete)
                                            <x-admin.button data-dialog-open="lengkapi-{{ $agreement->id }}" commandfor="lengkapi-{{ $agreement->id }}" command="show-modal">Lengkapi</x-admin.button>
                                        @elseif ($agreement->isScheduleLocked())
                                            <span class="text-[13px] text-muted">Jadwal sudah {{ $agreement->schedule->status->label() }}; ubah lewat penjadwalan ulang per Pertemuan.</span>
                                        @else
                                            <x-admin.button data-dialog-open="revisi-{{ $agreement->id }}" commandfor="revisi-{{ $agreement->id }}" command="show-modal">Ubah</x-admin.button>
                                        @endif
                                    </span>
                                </div>

                                <dl class="grid gap-x-6 gap-y-4 border-t border-line px-5 py-4 text-[14px] md:grid-cols-3">
                                    <div><dt class="text-[13px] text-muted">Pelaksanaan</dt><dd class="mt-0.5 font-medium tabular-nums">{{ $agreement->starts_on ? Format::date($agreement->starts_on, short: true) : '—' }} s.d. {{ $agreement->ends_on ? Format::date($agreement->ends_on, short: true) : '—' }}</dd></div>
                                    <div><dt class="text-[13px] text-muted">Disepakati</dt><dd class="mt-0.5 font-medium tabular-nums">{{ $agreement->agreed_on ? Format::date($agreement->agreed_on, short: true) : '—' }}</dd></div>
                                    <div>
                                        <dt class="text-[13px] text-muted">Blangko</dt>
                                        <dd class="mt-0.5 font-medium">
                                            @if ($agreement->blanko_path)
                                                <a href="{{ route('admin.kesepakatan-kalender.agreements.blanko', [$school, $agreement]) }}" class="link break-all">{{ $agreement->blanko_name }}</a>
                                            @else
                                                —
                                            @endif
                                        </dd>
                                    </div>
                                    <div><dt class="text-[13px] text-muted">Perwakilan sekolah</dt><dd class="mt-0.5 font-medium">{{ $agreement->school_representative ?? '—' }}</dd></div>
                                    <div><dt class="text-[13px] text-muted">Perwakilan Edukom</dt><dd class="mt-0.5 font-medium">{{ $agreement->edukom_representative ?? '—' }}</dd></div>
                                </dl>

                                @if ($agreement->rows->isNotEmpty())
                                    <div class="border-t border-line max-md:p-4">
                                        <x-admin.table :heads="['Modul siswa', 'Kelompok', 'Hari', 'Jam']" class="md:rounded-none md:border-0">
                                            @foreach ($agreement->rows as $row)
                                                <tr>
                                                    <x-admin.td label="Modul siswa" lead><span class="font-medium">{{ $row->program->code }}</span> <span class="text-muted">{{ $row->program->name }}</span></x-admin.td>
                                                    <x-admin.td label="Kelompok">{{ $row->group->label() }}</x-admin.td>
                                                    <x-admin.td label="Hari">{{ $row->weekday->label() }}</x-admin.td>
                                                    <x-admin.td label="Jam" class="tabular-nums">{{ ClockTime::format($row->starts_at) }}@if ($sessionMinutes)–{{ ClockTime::format($row->startMinutes() + $sessionMinutes) }}@endif</x-admin.td>
                                                </tr>
                                            @endforeach
                                        </x-admin.table>
                                    </div>
                                @endif

                                @if ($missing !== [] || $agreement->note || $agreement->supersedes_id)
                                    <div class="flex flex-col gap-1 border-t border-line px-5 py-3 text-[13px]">
                                        @if ($missing !== [])
                                            <p class="font-medium text-warning">Belum diisi: {{ implode(', ', $missing) }}.</p>
                                        @endif
                                        @if ($agreement->supersedes_id)
                                            <p class="text-muted">Versi baru dari kesepakatan #{{ $agreement->supersedes_id }}</p>
                                        @endif
                                        @if ($agreement->note)
                                            <p class="text-muted">Catatan: {{ $agreement->note }}</p>
                                        @endif
                                    </div>
                                @endif
                            </li>
                        @else
                            {{-- Versi lama: satu baris ringkas, tanpa tindakan. --}}
                            <li class="rounded-card border border-line bg-white px-5 py-3.5 text-[14px] text-muted">
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                    <h2 class="font-semibold text-ink tabular-nums">{{ $year }} {{ $semester->label() }}</h2>
                                    <span>Diganti</span>
                                    @if ($agreement->agreed_on)<span class="tabular-nums">Disepakati {{ Format::date($agreement->agreed_on, short: true) }}</span>@endif
                                    @if ($agreement->blanko_path)
                                        <a href="{{ route('admin.kesepakatan-kalender.agreements.blanko', [$school, $agreement]) }}" class="underline md:ml-auto">{{ $agreement->blanko_name }}</a>
                                    @endif
                                </div>
                                @if ($agreement->note)<p class="mt-1 text-[13px]">Catatan: {{ $agreement->note }}</p>@endif
                            </li>
                        @endif
                    @endforeach
                </ul>
            @endif

            @php
                $dialogData = compact('programs', 'groups', 'cooperationEnd');
            @endphp
            @include('admin.partials.agreement-dialog', [
                ...$dialogData,
                'id' => 'tambah-kesepakatan', 'title' => 'Tambah kesepakatan jadwal', 'bag' => $agreementBag, 'bagName' => 'agreement',
                'action' => route('admin.kesepakatan-kalender.agreements.store', $school), 'agreement' => null,
            ])
            @foreach ($agreements->filter(fn ($a) => $a->supersededBy === null) as $agreement)
                @if ($agreement->isComplete())
                    @include('admin.partials.agreement-dialog', [
                        ...$dialogData,
                        'id' => 'revisi-'.$agreement->id, 'title' => 'Ubah kesepakatan',
                        'bag' => $reviseBag, 'bagName' => 'revise', 'submit' => 'Simpan sebagai versi baru',
                        'action' => route('admin.kesepakatan-kalender.agreements.revise', [$school, $agreement]), 'agreement' => $agreement,
                        'openOnLoad' => $reviseBag->any() && (int) old('agreement_id') === $agreement->id,
                    ])
                @else
                    @include('admin.partials.agreement-dialog', [
                        ...$dialogData,
                        'id' => 'lengkapi-'.$agreement->id, 'title' => 'Lengkapi kesepakatan', 'method' => 'PATCH',
                        'bag' => $editBag, 'bagName' => 'agreementEdit',
                        'action' => route('admin.kesepakatan-kalender.agreements.update', [$school, $agreement]), 'agreement' => $agreement,
                        'openOnLoad' => $editBag->any() && (int) old('agreement_id') === $agreement->id,
                    ])
                @endif
            @endforeach

        {{-- ============ Tab Jam Sekolah ============ --}}
        @elseif ($tab === 'jam')
            @php
                $rows = $hoursBag->any() ? collect(old('ranges', [])) : $hours->map(fn ($h) => ['weekday' => $h->weekday->value, 'starts_at' => ClockTime::format($h->starts_at), 'ends_at' => ClockTime::format($h->ends_at)]);
                $byDay = $rows->keyBy(fn ($r) => (string) ($r['weekday'] ?? ''));
            @endphp
            <form method="POST" action="{{ route('admin.kesepakatan-kalender.hours.replace', $school) }}" class="flex flex-col gap-4" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_bag" value="hours">
                <input type="hidden" name="academic_year" value="{{ $year }}">
                <input type="hidden" name="semester" value="{{ $semester->value }}">

                @if ($error = $fieldError($hoursBag, 'ranges') ?: $hoursBag->first('general'))
                    <x-admin.alert>{{ $error }}</x-admin.alert>
                @endif

                <x-admin.table :heads="['Hari', 'Mulai', 'Selesai']" class="max-w-3xl">
                    @foreach ($weekdays as $i => $day)
                        @php
                            $row = $byDay->get((string) $day->value, []);
                        @endphp
                        <tr>
                            <x-admin.td label="Hari" lead strong>
                                {{ $day->label() }}
                                <input type="hidden" name="ranges[{{ $i }}][weekday]" value="{{ $day->value }}">
                                @if ($hoursBag->has("ranges.$i.weekday"))<span class="block text-[13px] text-danger">{{ $hoursBag->first("ranges.$i.weekday") }}</span>@endif
                            </x-admin.td>
                            <x-admin.td label="Mulai" class="md:w-[160px]">
                                <input name="ranges[{{ $i }}][starts_at]" value="{{ $row['starts_at'] ?? '' }}" placeholder="07.00" inputmode="numeric" class="admin-control tabular-nums max-md:w-32" aria-label="Jam mulai {{ $day->label() }}">
                                @if ($hoursBag->has("ranges.$i.starts_at"))<span class="block text-[13px] text-danger">{{ $hoursBag->first("ranges.$i.starts_at") }}</span>@endif
                            </x-admin.td>
                            <x-admin.td label="Selesai" class="md:w-[160px]">
                                <input name="ranges[{{ $i }}][ends_at]" value="{{ $row['ends_at'] ?? '' }}" placeholder="12.00" inputmode="numeric" class="admin-control tabular-nums max-md:w-32" aria-label="Jam selesai {{ $day->label() }}">
                                @if ($hoursBag->has("ranges.$i.ends_at"))<span class="block text-[13px] text-danger">{{ $hoursBag->first("ranges.$i.ends_at") }}</span>@endif
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                <div class="flex max-w-3xl justify-end max-md:[&>*]:w-full"><x-admin.button type="submit" variant="primary">Simpan jam sekolah</x-admin.button></div>
            </form>

        {{-- ============ Tab Libur Nasional ============ --}}
        @elseif ($tab === 'libur')
            <form method="GET">
                <input type="hidden" name="tab" value="libur">
                <x-admin.field label="Tahun" class="md:w-[180px]">
                    <input name="tahun_libur" type="number" min="2000" max="2100" value="{{ $holidayYear }}" class="admin-control tabular-nums" onchange="this.form.submit()">
                </x-admin.field>
            </form>

            @if ($holidays->isEmpty())
                <p class="rounded-card border border-line bg-white px-5 py-8 text-center text-muted">Belum ada libur nasional tercatat untuk {{ $holidayYear }}.</p>
            @else
                <x-admin.table :heads="['Tanggal', 'Nama libur', 'Jenis', '']">
                    @foreach ($holidays as $holiday)
                        <tr>
                            <x-admin.td label="Tanggal" class="tabular-nums text-muted">{{ Format::date($holiday->date) }}</x-admin.td>
                            <x-admin.td label="Nama libur" strong>{{ $holiday->name }}</x-admin.td>
                            <x-admin.td label="Jenis"><span @class(['inline-flex rounded-full px-2 py-0.5 text-[12px] font-medium', 'bg-warning-bg text-ink' => $holiday->type === 'cuti_bersama', 'bg-canvas text-muted' => $holiday->type !== 'cuti_bersama'])>{{ $holiday->typeLabel() }}</span>@if ($holiday->external_id === null)<span class="ml-1.5 text-[12px] text-muted">manual</span>@endif</x-admin.td>
                            <x-admin.td label="Aksi" actions>
                                <form method="POST" action="{{ route('admin.kesepakatan-kalender.holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus libur {{ e($holiday->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" variant="link-danger">Hapus</x-admin.button>
                                </form>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>
            @endif

            <x-admin.dialog id="tambah-libur" title="Tambah libur nasional" :width="440" :open-on-load="$holidayBag->any()">
                <form method="POST" action="{{ route('admin.kesepakatan-kalender.holidays.store') }}" class="flex flex-col gap-5" novalidate>
                    @csrf
                    <input type="hidden" name="_bag" value="holiday">
                    <x-admin.field label="Tanggal" :error="$holidayBag->has('date') ? $holidayBag->first('date') : null">
                        <input type="date" name="date" required value="{{ $holidayBag->any() ? old('date') : '' }}" class="admin-control">
                    </x-admin.field>
                    <x-admin.field label="Nama libur" :error="$holidayBag->has('name') ? $holidayBag->first('name') : null">
                        <input name="name" required maxlength="150" placeholder="Hari Kemerdekaan" value="{{ $holidayBag->any() ? old('name') : '' }}" class="admin-control">
                    </x-admin.field>
                    <div class="flex justify-end gap-2 max-md:flex-col-reverse max-md:[&>*]:w-full">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>

        {{-- ============ Tab Tanggal Tidak Efektif ============ --}}
        @else
            @php
                $first = $month->startOfMonth();
                $gridStart = $first->subDays($first->dayOfWeekIso - 1);
                $holidayByDate = $calendar['holidays']->keyBy(fn ($h) => $h->date->toDateString());
                $dates = $calendar['non_effective'];
                $classNames = $classes->pluck('name', 'id');
                $monthQuery = fn ($m) => route('admin.kesepakatan-kalender', [...$query, 'tab' => 'tidak-efektif', 'bulan' => $m->format('Y-m')]);
                $weeks = (int) ceil(($first->dayOfWeekIso - 1 + $month->daysInMonth) / 7);
            @endphp
            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
                <section aria-labelledby="judul-bulan" class="rounded-card border border-line bg-white">
                    <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                        <h2 id="judul-bulan" class="text-[15px] font-semibold">{{ $month->locale('id')->translatedFormat('F Y') }}</h2>
                        <div class="flex items-center gap-1">
                            <a href="{{ $monthQuery($month->subMonth()) }}" class="inline-flex size-11 items-center justify-center rounded-[8px] hover:bg-canvas" aria-label="Bulan sebelumnya"><x-icon name="chevron_left" class="size-5" /></a>
                            <a href="{{ $monthQuery($month->addMonth()) }}" class="inline-flex size-11 items-center justify-center rounded-[8px] hover:bg-canvas" aria-label="Bulan berikutnya"><x-icon name="chevron_right" class="size-5" /></a>
                        </div>
                    </div>
                    <div class="p-3 md:p-4">
                        <div class="grid grid-cols-7 text-center text-[13px] font-semibold text-muted" aria-hidden="true">
                            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)<span class="pb-2">{{ $d }}</span>@endforeach
                        </div>
                        <ol class="grid grid-cols-7 border-l border-t border-line">
                            @for ($i = 0; $i < $weeks * 7; $i++)
                                @php
                                    $day = $gridStart->addDays($i);
                                    $key = $day->toDateString();
                                    $holiday = $holidayByDate->get($key);
                                    $hits = $dates->filter(fn ($d) => $key >= $d->starts_on->toDateString() && $key <= $d->ends_on->toDateString());
                                    $inMonth = $day->month === $month->month;
                                @endphp
                                <li @class(['min-h-14 border-b border-r border-line p-1 text-left md:min-h-[88px] md:p-2', 'bg-canvas text-muted' => ! $inMonth, 'bg-warning-bg' => $inMonth && $hits->isNotEmpty() && ! $holiday, 'bg-danger-bg' => $inMonth && $holiday])>
                                    <span @class(['text-[13px] tabular-nums', 'font-semibold text-danger' => $inMonth && ($holiday || $day->dayOfWeekIso === 7)])>{{ $day->day }}</span>
                                    @if ($inMonth)
                                        @if ($holiday)<span class="block truncate text-[11px] leading-4 text-danger max-md:hidden" title="{{ $holiday->name }}">{{ $holiday->name }}</span>@endif
                                        @foreach ($hits->take(2) as $hit)<span class="block truncate text-[11px] leading-4 text-warning max-md:hidden" title="{{ $hit->description }}">{{ $hit->description }}</span>@endforeach
                                    @endif
                                </li>
                            @endfor
                        </ol>
                    </div>
                </section>

                <section aria-labelledby="daftar-tidak-efektif" class="flex flex-col gap-3">
                    <h2 id="daftar-tidak-efektif" class="text-[15px] font-semibold">Daftar bulan ini</h2>
                    @if ($dates->isEmpty())
                        <p class="rounded-card border border-line bg-white px-5 py-6 text-muted">Belum ada tanggal tidak efektif pada bulan ini.</p>
                    @else
                        <ul class="divide-y divide-line rounded-card border border-line bg-white">
                            @foreach ($dates as $date)
                                <li class="flex items-start justify-between gap-3 px-5 py-4">
                                    <div class="min-w-0 text-[14px]">
                                        <p class="font-semibold">{{ $date->description }}</p>
                                        <p class="mt-1 text-[13px] text-muted tabular-nums">{{ Format::date($date->starts_on, short: true) }}@if (! $date->starts_on->equalTo($date->ends_on)) – {{ Format::date($date->ends_on, short: true) }}@endif, {{ $date->timeLabel() }}</p>
                                        <p class="text-[13px]">
                                            @switch($date->scope)
                                                @case(NonEffectiveScope::WholeSchool) Seluruh sekolah @break
                                                @case(NonEffectiveScope::Grades) {{ collect($date->grades())->map(fn ($g) => 'Kelas '.$g)->join(', ') }} @break
                                                @default {{ collect($date->classIds())->map(fn ($id) => 'Kelas '.($classNames[$id] ?? '—'))->join(', ') }}
                                            @endswitch
                                        </p>
                                        <p class="text-[13px] text-muted">{{ $date->source }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('admin.kesepakatan-kalender.non-effective.destroy', [$school, $date]) }}" onsubmit="return confirm('Hapus tanggal tidak efektif ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="tahun" value="{{ $year }}">
                                        <input type="hidden" name="semester_view" value="{{ $semester->value }}">
                                        <x-admin.button type="submit" variant="link-danger" class="px-2">Hapus</x-admin.button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            @php
                $old = fn ($k, $d = null) => $nonEffectiveBag->any() ? old($k, $d) : $d;
            @endphp
            <x-admin.dialog id="tambah-tidak-efektif" title="Tambah tanggal tidak efektif" :width="560" :open-on-load="$nonEffectiveBag->any()">
                <form method="POST" action="{{ route('admin.kesepakatan-kalender.non-effective.store', $school) }}" class="flex flex-col gap-5" novalidate>
                    @csrf
                    <input type="hidden" name="_bag" value="nonEffective">
                    <input type="hidden" name="tahun" value="{{ $year }}">
                    <input type="hidden" name="semester_view" value="{{ $semester->value }}">
                    <p class="-mt-3 text-[14px] text-muted">{{ $school->name }}</p>

                    @if ($nonEffectiveBag->has('general'))<x-admin.alert>{{ $nonEffectiveBag->first('general') }}</x-admin.alert>@endif

                    <div class="grid gap-4 md:grid-cols-2">
                        <x-admin.field label="Tanggal mulai" :error="$nonEffectiveBag->has('starts_on') ? $nonEffectiveBag->first('starts_on') : null">
                            <input type="date" name="starts_on" required value="{{ $old('starts_on') }}" class="admin-control">
                        </x-admin.field>
                        <x-admin.field label="Tanggal selesai" :error="$nonEffectiveBag->has('ends_on') ? $nonEffectiveBag->first('ends_on') : null">
                            <input type="date" name="ends_on" required value="{{ $old('ends_on') }}" class="admin-control">
                        </x-admin.field>
                    </div>
                    <x-admin.field label="Keterangan" :error="$nonEffectiveBag->has('description') ? $nonEffectiveBag->first('description') : null">
                        <input name="description" required maxlength="255" placeholder="Ujian Tengah Semester Ganjil" value="{{ $old('description') }}" class="admin-control">
                    </x-admin.field>
                    <x-admin.field label="Sumber informasi" :error="$nonEffectiveBag->has('source') ? $nonEffectiveBag->first('source') : null">
                        <input name="source" required maxlength="150" list="sumber-informasi" placeholder="Surat Edaran Sekolah" value="{{ $old('source') }}" class="admin-control">
                        <datalist id="sumber-informasi">@foreach ($sourceSuggestions as $s)<option value="{{ $s }}">@endforeach</datalist>
                    </x-admin.field>

                    <fieldset class="flex flex-col">
                        <legend class="mb-1 text-[13px] font-medium">Cakupan</legend>
                        @foreach ($scopes as $scope)
                            <label class="flex min-h-[44px] items-center gap-2.5 text-[14px]">
                                <input type="radio" name="scope" value="{{ $scope->value }}" @checked($old('scope', 'whole_school') === $scope->value) class="size-4 text-royal focus:ring-royal">{{ $scope->label() }}
                            </label>
                            @if ($scope === NonEffectiveScope::Grades)
                                <div class="ml-7 flex flex-wrap gap-x-4">
                                    @for ($g = 1; $g <= 6; $g++)
                                        <label class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px]">
                                            <input type="checkbox" name="grades[]" value="{{ $g }}" @checked(in_array($g, array_map('intval', (array) $old('grades', [])), true)) class="size-4 rounded text-royal">Kelas {{ $g }}
                                        </label>
                                    @endfor
                                </div>
                                @if ($nonEffectiveBag->has('grades'))<span class="ml-7 text-[13px] text-danger">{{ $nonEffectiveBag->first('grades') }}</span>@endif
                            @elseif ($scope === NonEffectiveScope::Classes)
                                <div class="ml-7 flex flex-wrap gap-x-4">
                                    @forelse ($classes as $class)
                                        <label class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px]">
                                            <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, array_map('intval', (array) $old('class_ids', [])), true)) class="size-4 rounded text-royal">Kelas {{ $class->name }}
                                        </label>
                                    @empty
                                        <span class="text-[13px] text-muted">Belum ada kelas pada {{ $year }}.</span>
                                    @endforelse
                                </div>
                                @if ($nonEffectiveBag->has('class_ids'))<span class="ml-7 text-[13px] text-danger">{{ $nonEffectiveBag->first('class_ids') }}</span>@endif
                            @endif
                        @endforeach
                    </fieldset>

                    <fieldset class="flex flex-col">
                        <legend class="mb-1 text-[13px] font-medium">Waktu</legend>
                        <label class="flex min-h-[44px] items-center gap-2.5 text-[14px]"><input type="radio" name="time" value="all_day" @checked($old('time', 'all_day') === 'all_day') class="size-4 text-royal">Sepanjang hari</label>
                        <label class="flex min-h-[44px] items-center gap-2.5 text-[14px]"><input type="radio" name="time" value="range" @checked($old('time') === 'range') class="size-4 text-royal">Jam tertentu</label>
                        <div class="ml-7 flex items-center gap-2">
                            <input name="starts_at" value="{{ $old('starts_at') }}" placeholder="07.30" inputmode="numeric" class="admin-control w-28 tabular-nums" aria-label="Jam mulai">
                            <span class="text-muted">sampai</span>
                            <input name="ends_at" value="{{ $old('ends_at') }}" placeholder="09.30" inputmode="numeric" class="admin-control w-28 tabular-nums" aria-label="Jam selesai">
                        </div>
                        @if ($e = $nonEffectiveBag->first('starts_at') ?: $nonEffectiveBag->first('ends_at'))<span class="ml-7 text-[13px] text-danger">{{ $e }}</span>@endif
                    </fieldset>

                    <div class="flex justify-end gap-2 max-md:flex-col-reverse max-md:[&>*]:w-full">
                        <x-admin.button data-dialog-close>Batal</x-admin.button>
                        <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                    </div>
                </form>
            </x-admin.dialog>
        @endif
    </div>
</x-layouts.admin>
