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
    <p class="text-muted">Kesepakatan hari dan jam dengan sekolah, jam sekolah, libur nasional, dan tanggal tidak efektif per sekolah.</p>

    {{-- Pemilih sekolah, tahun ajaran, dan semester (tidak dipakai tab Libur Nasional, yang berlaku untuk seluruh sekolah). --}}
    @if ($tab !== 'libur')
        <form method="GET" class="mt-5 flex flex-wrap items-end gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Sekolah</span>
                <select name="sekolah" class="field min-w-[220px]" onchange="this.form.submit()" @disabled($schools->isEmpty())>
                    @forelse ($schools as $option)
                        <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                    @empty
                        <option value="">Belum ada sekolah aktif</option>
                    @endforelse
                </select>
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Tahun ajaran</span>
                <input name="tahun" value="{{ $year }}" placeholder="2026/2027" class="field w-32" onchange="this.form.submit()">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Semester</span>
                <select name="semester" class="field" onchange="this.form.submit()">
                    @foreach ($semesters as $option)
                        <option value="{{ $option->value }}" @selected($semester === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </label>
            <noscript><button type="submit" class="btn btn-secondary">Tampilkan</button></noscript>
        </form>
    @endif

    {{-- Tab --}}
    <div class="mt-6 flex flex-wrap items-end justify-between gap-4 border-b border-line">
        <nav aria-label="Bagian" class="flex flex-wrap gap-1">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.kesepakatan-kalender', [...$query, 'tab' => $key]) }}"
                   @if ($tab === $key) aria-current="page" @endif
                   @class([
                       'rounded-t-control px-4 py-2.5 font-medium transition-colors',
                       'border-b-2 border-royal text-royal' => $tab === $key,
                       'text-muted hover:text-ink' => $tab !== $key,
                   ])>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="flex gap-2 pb-2">
            @if ($tab === 'kesepakatan' && $school)
                <button type="button" data-dialog-open="tambah-kesepakatan" commandfor="tambah-kesepakatan" command="show-modal" class="btn btn-primary">
                    <x-icon name="add" class="size-[18px]" />Tambah Kesepakatan
                </button>
            @elseif ($tab === 'libur')
                <button type="button" data-dialog-open="tambah-libur" commandfor="tambah-libur" command="show-modal" class="btn btn-primary">
                    <x-icon name="add" class="size-[18px]" />Tambah Libur
                </button>
            @elseif ($tab === 'tidak-efektif' && $school)
                <button type="button" data-dialog-open="tambah-tidak-efektif" commandfor="tambah-tidak-efektif" command="show-modal" class="btn btn-primary">
                    <x-icon name="add" class="size-[18px]" />Tambah Tanggal Tidak Efektif
                </button>
            @endif
        </div>
    </div>

    @if ($tab !== 'libur' && $school === null)
        <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">
            Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a> terlebih dahulu.
        </p>

    {{-- ============ Tab Kesepakatan ============ --}}
    @elseif ($tab === 'kesepakatan')
        @if ($cooperationEnd === null)
            <p role="status" class="mt-5 rounded-control bg-warning-bg px-3.5 py-3 font-medium text-warning">
                Sekolah belum memiliki catatan kerja sama tahun ajaran {{ $year }}. Kesepakatan baru dapat dicatat setelah kerja sama dicatat di
                <a href="{{ route('admin.sekolah-mitra.show', $school) }}" class="link">Sekolah Mitra</a>.
            </p>
        @endif

        @if ($agreements->isEmpty())
            <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada kesepakatan jadwal untuk {{ $year }} semester {{ $semester->label() }}.</p>
        @else
            <ul class="mt-5 flex flex-col gap-4">
                @foreach ($agreements as $agreement)
                    @php
                        $current = $agreement->supersededBy === null;
                        $status = $agreement->status();
                        $missing = $agreement->missingFields();
                    @endphp
                    <li @class(['rounded-card border border-line px-5 py-4', 'opacity-70' => ! $current])>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                            <x-chip :tone="$status->tone()">{{ $status->label() }}</x-chip>
                            <x-chip :tone="$current ? 'info' : 'neutral'">{{ $current ? 'Berlaku' : 'Diganti' }}</x-chip>
                            <span class="text-muted">
                                {{ $agreement->periodLabel() }}
                                @if ($agreement->agreed_on) · Disepakati {{ Format::date($agreement->agreed_on, short: true) }} @endif
                            </span>
                            @if ($agreement->supersedes_id)
                                <span class="text-caption text-muted">versi baru dari kesepakatan #{{ $agreement->supersedes_id }}</span>
                            @endif
                            @if ($current && $status === \App\Enums\AgreementStatus::Incomplete)
                                <button type="button" data-dialog-open="lengkapi-{{ $agreement->id }}" commandfor="lengkapi-{{ $agreement->id }}" command="show-modal" class="link ml-auto">Lengkapi</button>
                            @elseif ($current && $agreement->isScheduleLocked())
                                <span class="ml-auto text-caption text-muted">Jadwal sudah {{ $agreement->schedule->status->label() }}; ubah lewat penjadwalan ulang per Pertemuan.</span>
                            @elseif ($current)
                                <button type="button" data-dialog-open="revisi-{{ $agreement->id }}" commandfor="revisi-{{ $agreement->id }}" command="show-modal" class="link ml-auto">Ubah (catat versi baru)</button>
                            @endif
                        </div>

                        <dl class="mt-3 grid gap-x-6 gap-y-1 sm:grid-cols-[auto_1fr]">
                            <dt class="text-muted">Pelaksanaan</dt>
                            <dd class="tabular-nums">{{ $agreement->starts_on ? Format::date($agreement->starts_on, short: true) : '—' }} s.d. {{ $agreement->ends_on ? Format::date($agreement->ends_on, short: true) : '—' }}</dd>
                            <dt class="text-muted">Perwakilan</dt>
                            <dd>{{ $agreement->school_representative ?? '—' }} (sekolah) · {{ $agreement->edukom_representative ?? '—' }} (Edukom)</dd>
                            <dt class="text-muted">Blangko</dt>
                            <dd>
                                @if ($agreement->blanko_path)
                                    <a href="{{ route('admin.kesepakatan-kalender.agreements.blanko', [$school, $agreement]) }}" class="link">{{ $agreement->blanko_name }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </dl>

                        @if ($agreement->rows->isNotEmpty())
                            <div class="mt-3 overflow-x-auto rounded-control border border-line">
                                <table class="w-full">
                                    <thead class="bg-quiet text-left text-caption text-muted">
                                        <tr><th class="px-3 py-2 font-semibold">Program</th><th class="px-3 py-2 font-semibold">Kelompok</th><th class="px-3 py-2 font-semibold">Hari</th><th class="px-3 py-2 font-semibold">Jam</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($agreement->rows as $row)
                                            <tr>
                                                <td class="px-3 py-2"><span class="font-medium">{{ $row->program->code }}</span> <span class="text-muted">{{ $row->program->name }}</span></td>
                                                <td class="px-3 py-2">{{ $row->group->name }}</td>
                                                <td class="px-3 py-2">{{ $row->weekday->label() }}</td>
                                                <td class="px-3 py-2 tabular-nums">{{ ClockTime::format($row->starts_at) }}@if ($sessionMinutes)–{{ ClockTime::format($row->startMinutes() + $sessionMinutes) }}@endif</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if ($missing !== [])
                            <p class="mt-2 text-caption font-medium text-warning">Belum diisi: {{ implode(', ', $missing) }}. Kesepakatan Belum Lengkap tidak dapat dipakai menyusun jadwal.</p>
                        @endif
                        @if ($agreement->note)
                            <p class="mt-2 text-caption text-muted">Catatan: {{ $agreement->note }}</p>
                        @endif
                    </li>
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
                    'id' => 'revisi-'.$agreement->id, 'title' => 'Ubah kesepakatan', 'subtitle' => ' · disimpan sebagai versi baru, versi lama tetap tersimpan',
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
        <form method="POST" action="{{ route('admin.kesepakatan-kalender.hours.replace', $school) }}" class="mt-5 flex max-w-2xl flex-col gap-4" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="_bag" value="hours">
            <input type="hidden" name="academic_year" value="{{ $year }}">
            <input type="hidden" name="semester" value="{{ $semester->value }}">

            <p class="text-muted">
                Jam sekolah Senin sampai Sabtu untuk {{ $year }} semester {{ $semester->label() }}.
                @if ($sessionMinutes)
                    Setiap baris kesepakatan harus muat utuh, satu sesi {{ $sessionMinutes }} menit, di dalam jam sekolah harinya.
                @endif
                Kosongkan hari tanpa kegiatan sekolah.
            </p>

            @if ($error = $fieldError($hoursBag, 'ranges') ?: $hoursBag->first('general'))
                <x-admin.alert>{{ $error }}</x-admin.alert>
            @endif

            <div class="overflow-hidden rounded-card border border-line">
                <table class="w-full">
                    <thead class="bg-quiet text-left text-caption text-muted">
                        <tr><th class="px-4 py-2.5 font-semibold">Hari</th><th class="px-4 py-2.5 font-semibold">Mulai</th><th class="px-4 py-2.5 font-semibold">Selesai</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($weekdays as $i => $day)
                            @php
                                $row = $byDay->get((string) $day->value, []);
                            @endphp
                            <tr>
                                <th scope="row" class="px-4 py-2 text-left font-medium">
                                    {{ $day->label() }}
                                    <input type="hidden" name="ranges[{{ $i }}][weekday]" value="{{ $day->value }}">
                                    @if ($hoursBag->has("ranges.$i.weekday"))<span class="block text-caption text-danger">{{ $hoursBag->first("ranges.$i.weekday") }}</span>@endif
                                </th>
                                <td class="px-4 py-2">
                                    <input name="ranges[{{ $i }}][starts_at]" value="{{ $row['starts_at'] ?? '' }}" placeholder="07.00" inputmode="numeric" class="field h-10 w-24" aria-label="Jam mulai {{ $day->label() }}">
                                    @if ($hoursBag->has("ranges.$i.starts_at"))<span class="block text-caption text-danger">{{ $hoursBag->first("ranges.$i.starts_at") }}</span>@endif
                                </td>
                                <td class="px-4 py-2">
                                    <input name="ranges[{{ $i }}][ends_at]" value="{{ $row['ends_at'] ?? '' }}" placeholder="12.00" inputmode="numeric" class="field h-10 w-24" aria-label="Jam selesai {{ $day->label() }}">
                                    @if ($hoursBag->has("ranges.$i.ends_at"))<span class="block text-caption text-danger">{{ $hoursBag->first("ranges.$i.ends_at") }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end"><button type="submit" class="btn btn-primary">Simpan jam sekolah</button></div>
        </form>

    {{-- ============ Tab Libur Nasional ============ --}}
    @elseif ($tab === 'libur')
        <form method="GET" class="mt-5 flex items-end gap-3">
            <input type="hidden" name="tab" value="libur">
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Tahun</span>
                <input name="tahun_libur" type="number" min="2000" max="2100" value="{{ $holidayYear }}" class="field w-28" onchange="this.form.submit()">
            </label>
            <p class="pb-2.5 text-muted">Libur nasional berlaku otomatis untuk seluruh sekolah.</p>
        </form>

        @if ($holidays->isEmpty())
            <p class="mt-5 rounded-card border border-line px-5 py-8 text-center text-muted">Belum ada libur nasional tercatat untuk {{ $holidayYear }}.</p>
        @else
            <ul class="mt-5 max-w-2xl divide-y divide-line rounded-card border border-line">
                @foreach ($holidays as $holiday)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="min-w-0">
                            <span class="block font-medium">{{ $holiday->name }}</span>
                            <span class="block text-caption text-muted">{{ Format::date($holiday->date) }}</span>
                        </span>
                        <form method="POST" action="{{ route('admin.kesepakatan-kalender.holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus libur {{ e($holiday->name) }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link text-danger">Hapus</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <dialog id="tambah-libur" aria-labelledby="judul-libur" @if ($holidayBag->any()) data-open-on-load @endif
                class="m-auto w-[min(440px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            <form method="POST" action="{{ route('admin.kesepakatan-kalender.holidays.store') }}" class="flex flex-col gap-5 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="holiday">
                <h2 id="judul-libur" class="text-[18px] leading-[26px] font-semibold">Tambah libur nasional</h2>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tanggal</span>
                    <input type="date" name="date" required value="{{ $holidayBag->any() ? old('date') : '' }}" class="field">
                    @if ($holidayBag->has('date'))<span class="text-caption text-danger">{{ $holidayBag->first('date') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Nama libur</span>
                    <input name="name" required maxlength="150" placeholder="Hari Kemerdekaan" value="{{ $holidayBag->any() ? old('name') : '' }}" class="field">
                    @if ($holidayBag->has('name'))<span class="text-caption text-danger">{{ $holidayBag->first('name') }}</span>@endif
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </dialog>

    {{-- ============ Tab Tanggal Tidak Efektif ============ --}}
    @else
        @php
            $first = $month->startOfMonth();
            $gridStart = $first->subDays($first->dayOfWeekIso - 1);
            $holidayByDate = $calendar['holidays']->keyBy(fn ($h) => $h->date->toDateString());
            $dates = $calendar['non_effective'];
            $classNames = $classes->pluck('name', 'id');
            $monthQuery = fn ($m) => route('admin.kesepakatan-kalender', [...$query, 'tab' => 'tidak-efektif', 'bulan' => $m->format('Y-m')]);
        @endphp
        <div class="mt-5 grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
            <section aria-labelledby="judul-bulan" class="rounded-card border border-line p-4">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ $monthQuery($month->subMonth()) }}" class="btn btn-secondary h-9 px-2.5" aria-label="Bulan sebelumnya"><x-icon name="chevron_left" class="size-5" /></a>
                    <h2 id="judul-bulan" class="font-semibold">{{ $month->locale('id')->translatedFormat('F Y') }}</h2>
                    <a href="{{ $monthQuery($month->addMonth()) }}" class="btn btn-secondary h-9 px-2.5" aria-label="Bulan berikutnya"><x-icon name="chevron_right" class="size-5" /></a>
                </div>
                <div class="mt-3 grid grid-cols-7 gap-1 text-center text-caption font-semibold text-muted" aria-hidden="true">
                    @foreach (['SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB', 'MIN'] as $d)<span @class(['text-danger' => $d === 'MIN'])>{{ $d }}</span>@endforeach
                </div>
                <ol class="mt-1 grid grid-cols-7 gap-1">
                    @for ($i = 0; $i < 42; $i++)
                        @php
                            $day = $gridStart->addDays($i);
                            $key = $day->toDateString();
                            $holiday = $holidayByDate->get($key);
                            $hits = $dates->filter(fn ($d) => $key >= $d->starts_on->toDateString() && $key <= $d->ends_on->toDateString());
                        @endphp
                        <li @class(['min-h-16 rounded-control border border-line p-1.5 text-left', 'opacity-40' => $day->month !== $month->month, 'bg-danger-bg' => $holiday, 'bg-warning-bg' => ! $holiday && $hits->isNotEmpty()])>
                            <span @class(['text-caption tabular-nums', 'font-semibold text-danger' => $holiday || $day->dayOfWeekIso === 7])>{{ $day->day }}</span>
                            @if ($holiday)<span class="block truncate text-[11px] leading-4 text-danger" title="{{ $holiday->name }}">{{ $holiday->name }}</span>@endif
                            @foreach ($hits->take(2) as $hit)<span class="block truncate text-[11px] leading-4 text-warning" title="{{ $hit->description }}">{{ $hit->description }}</span>@endforeach
                        </li>
                    @endfor
                </ol>
                <p class="mt-3 flex flex-wrap gap-4 text-caption text-muted">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-warning"></span>Tanggal tidak efektif</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-danger"></span>Libur nasional</span>
                </p>
            </section>

            <section aria-labelledby="daftar-tidak-efektif">
                <h2 id="daftar-tidak-efektif" class="text-caption font-semibold text-muted">DAFTAR BULAN INI</h2>
                @if ($dates->isEmpty())
                    <p class="mt-3 rounded-card border border-line px-5 py-6 text-muted">Belum ada tanggal tidak efektif pada bulan ini.</p>
                @else
                    <ul class="mt-3 flex flex-col gap-3">
                        @foreach ($dates as $date)
                            <li class="rounded-card border border-line px-4 py-3">
                                <p class="font-medium">{{ $date->description }}</p>
                                <p class="text-caption text-muted">{{ Format::date($date->starts_on, short: true) }}@if (! $date->starts_on->equalTo($date->ends_on)) – {{ Format::date($date->ends_on, short: true) }}@endif · {{ $date->timeLabel() }}</p>
                                <p class="mt-1 text-caption">
                                    <span class="text-muted">Cakupan:</span>
                                    @switch($date->scope)
                                        @case(NonEffectiveScope::WholeSchool) Seluruh sekolah @break
                                        @case(NonEffectiveScope::Grades) {{ collect($date->grades())->map(fn ($g) => 'Kelas '.$g)->join(', ') }} @break
                                        @default {{ collect($date->classIds())->map(fn ($id) => $classNames[$id] ?? '—')->join(', ') }}
                                    @endswitch
                                </p>
                                <p class="text-caption"><span class="text-muted">Sumber:</span> {{ $date->source }}</p>
                                <form method="POST" action="{{ route('admin.kesepakatan-kalender.non-effective.destroy', [$school, $date]) }}" class="mt-2" onsubmit="return confirm('Hapus tanggal tidak efektif ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="tahun" value="{{ $year }}">
                                    <input type="hidden" name="semester_view" value="{{ $semester->value }}">
                                    <button type="submit" class="link text-caption text-danger">Hapus</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <dialog id="tambah-tidak-efektif" aria-labelledby="judul-tidak-efektif" @if ($nonEffectiveBag->any()) data-open-on-load @endif
                class="m-auto w-[min(560px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
            @php
                $old = fn ($k, $d = null) => $nonEffectiveBag->any() ? old($k, $d) : $d;
            @endphp
            <form method="POST" action="{{ route('admin.kesepakatan-kalender.non-effective.store', $school) }}" class="flex flex-col gap-5 p-6" novalidate>
                @csrf
                <input type="hidden" name="_bag" value="nonEffective">
                <input type="hidden" name="tahun" value="{{ $year }}">
                <input type="hidden" name="semester_view" value="{{ $semester->value }}">
                <div>
                    <h2 id="judul-tidak-efektif" class="text-[18px] leading-[26px] font-semibold">Tambah tanggal tidak efektif</h2>
                    <p class="text-caption text-muted">{{ $school->name }}</p>
                </div>

                @if ($nonEffectiveBag->has('general'))<x-admin.alert>{{ $nonEffectiveBag->first('general') }}</x-admin.alert>@endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tanggal mulai</span>
                        <input type="date" name="starts_on" required value="{{ $old('starts_on') }}" class="field">
                        @if ($nonEffectiveBag->has('starts_on'))<span class="text-caption text-danger">{{ $nonEffectiveBag->first('starts_on') }}</span>@endif
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-medium">Tanggal selesai</span>
                        <input type="date" name="ends_on" required value="{{ $old('ends_on') }}" class="field">
                        @if ($nonEffectiveBag->has('ends_on'))<span class="text-caption text-danger">{{ $nonEffectiveBag->first('ends_on') }}</span>@endif
                    </label>
                </div>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Keterangan</span>
                    <input name="description" required maxlength="255" placeholder="Ujian Tengah Semester Ganjil" value="{{ $old('description') }}" class="field">
                    @if ($nonEffectiveBag->has('description'))<span class="text-caption text-danger">{{ $nonEffectiveBag->first('description') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Sumber informasi</span>
                    <input name="source" required maxlength="150" list="sumber-informasi" placeholder="Surat Edaran Sekolah" value="{{ $old('source') }}" class="field">
                    <datalist id="sumber-informasi">@foreach ($sourceSuggestions as $s)<option value="{{ $s }}">@endforeach</datalist>
                    @if ($nonEffectiveBag->has('source'))<span class="text-caption text-danger">{{ $nonEffectiveBag->first('source') }}</span>@endif
                </label>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-1 font-medium">Cakupan</legend>
                    @foreach ($scopes as $scope)
                        <label class="flex items-center gap-2.5">
                            <input type="radio" name="scope" value="{{ $scope->value }}" @checked($old('scope', 'whole_school') === $scope->value) class="size-4 text-royal focus:ring-royal">{{ $scope->label() }}
                        </label>
                        @if ($scope === NonEffectiveScope::Grades)
                            <div class="ml-7 flex flex-wrap gap-2">
                                @for ($g = 1; $g <= 6; $g++)
                                    <label class="inline-flex items-center gap-1.5 rounded-full border border-line px-3 py-1 text-caption">
                                        <input type="checkbox" name="grades[]" value="{{ $g }}" @checked(in_array($g, array_map('intval', (array) $old('grades', [])), true)) class="size-3.5 rounded text-royal">Kelas {{ $g }}
                                    </label>
                                @endfor
                            </div>
                            @if ($nonEffectiveBag->has('grades'))<span class="ml-7 text-caption text-danger">{{ $nonEffectiveBag->first('grades') }}</span>@endif
                        @elseif ($scope === NonEffectiveScope::Classes)
                            <div class="ml-7 flex flex-wrap gap-2">
                                @forelse ($classes as $class)
                                    <label class="inline-flex items-center gap-1.5 rounded-full border border-line px-3 py-1 text-caption">
                                        <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, array_map('intval', (array) $old('class_ids', [])), true)) class="size-3.5 rounded text-royal">Kelas {{ $class->name }}
                                    </label>
                                @empty
                                    <span class="text-caption text-muted">Belum ada kelas pada {{ $year }}.</span>
                                @endforelse
                            </div>
                            @if ($nonEffectiveBag->has('class_ids'))<span class="ml-7 text-caption text-danger">{{ $nonEffectiveBag->first('class_ids') }}</span>@endif
                        @endif
                    @endforeach
                </fieldset>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-1 font-medium">Waktu</legend>
                    <label class="flex items-center gap-2.5"><input type="radio" name="time" value="all_day" @checked($old('time', 'all_day') === 'all_day') class="size-4 text-royal">Sepanjang hari</label>
                    <label class="flex items-center gap-2.5"><input type="radio" name="time" value="range" @checked($old('time') === 'range') class="size-4 text-royal">Jam tertentu</label>
                    <div class="ml-7 flex items-center gap-2">
                        <input name="starts_at" value="{{ $old('starts_at') }}" placeholder="07.30" inputmode="numeric" class="field h-10 w-24" aria-label="Jam mulai">
                        <span class="text-muted">sampai</span>
                        <input name="ends_at" value="{{ $old('ends_at') }}" placeholder="09.30" inputmode="numeric" class="field h-10 w-24" aria-label="Jam selesai">
                    </div>
                    @if ($e = $nonEffectiveBag->first('starts_at') ?: $nonEffectiveBag->first('ends_at'))<span class="ml-7 text-caption text-danger">{{ $e }}</span>@endif
                </fieldset>

                {{-- SRS menang atas desain: jadwal tidak diubah otomatis; Pertemuan terdampak diberi penanda Perlu Ditinjau (AC-AD-06.4). --}}
                <p class="flex items-start gap-2.5 rounded-control bg-royal-50 px-3.5 py-3 text-caption text-royal">
                    <x-icon name="help" class="mt-px size-4 shrink-0" />
                    Jadwal tidak diubah otomatis. Setelah modul Jadwal aktif, Pertemuan yang terkena akan ditandai Perlu Ditinjau untuk Anda jadwalkan ulang atau batalkan.
                </p>

                <div class="flex justify-end gap-2">
                    <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </dialog>
    @endif
</x-layouts.admin>
