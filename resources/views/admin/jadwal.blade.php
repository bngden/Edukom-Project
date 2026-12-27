@php
    use App\Enums\Weekday;
    use App\Support\Format;

    $scheduleBag = $errors->getBag('schedule');
    $assignBag = $errors->getBag('assign');
    $completeBag = $errors->getBag('complete');
    $publishBag = $errors->getBag('publish');
    $returnBag = $errors->getBag('return');
@endphp
<x-layouts.admin title="Jadwal">
    <p class="text-muted">Susun jadwal satu semester dari kesepakatan Lengkap: tunjuk tentor untuk setiap baris, periksa sepuluh hal, lalu selesaikan penyusunan.</p>

    <form method="GET" class="mt-5 flex flex-wrap items-end gap-3">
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

    @if ($school === null)
        <p class="mt-6 rounded-card border border-line px-5 py-8 text-center text-muted">
            Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a> terlebih dahulu.
        </p>
    @elseif ($schedule === null)
        {{-- Belum ada jadwal: pilih kesepakatan --}}
        <section aria-labelledby="pilih-kesepakatan" class="mt-6">
            <h2 id="pilih-kesepakatan" class="font-semibold">Kesepakatan {{ $year }} semester {{ $semester->label() }}</h2>
            @if ($scheduleBag->any())<x-admin.alert class="mt-3">{{ $scheduleBag->first() }}</x-admin.alert>@endif

            @forelse ($agreements as $agreement)
                @php $missing = $agreement->missingFields(); @endphp
                <div class="mt-3 flex flex-wrap items-center justify-between gap-4 rounded-card border border-line p-5">
                    <div>
                        <p class="font-medium">
                            Pelaksanaan {{ $agreement->starts_on?->translatedFormat('j M Y') ?? '—' }} sampai {{ $agreement->ends_on?->translatedFormat('j M Y') ?? '—' }}
                        </p>
                        <p class="text-caption text-muted">{{ $agreement->rows_count }} baris jadwal</p>
                        @if ($missing !== [])
                            <p class="mt-1 text-caption text-warning">Belum diisi: {{ implode(', ', $missing) }}.</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <x-chip :tone="$missing === [] ? 'success' : 'warning'">{{ $agreement->status()->label() }}</x-chip>
                        @if ($missing === [])
                            <form method="POST" action="{{ route('admin.jadwal.store', $school) }}">
                                @csrf
                                <input type="hidden" name="schedule_agreement_id" value="{{ $agreement->id }}">
                                <button type="submit" class="btn btn-primary" data-pending-label="Membuat jadwal…"><x-icon name="event_available" class="size-[18px]" />Susun jadwal</button>
                            </form>
                        @else
                            <a href="{{ route('admin.kesepakatan-kalender', ['sekolah' => $school->id, 'tahun' => $year]) }}" class="btn btn-secondary">Lengkapi kesepakatan</a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="mt-3 rounded-card border border-line px-5 py-8 text-center text-muted">
                    Belum ada kesepakatan untuk semester ini. Catat dulu di <a href="{{ route('admin.kesepakatan-kalender', ['sekolah' => $school->id, 'tahun' => $year]) }}" class="link">Kesepakatan &amp; Kalender</a>.
                </p>
            @endforelse
        </section>
    @else
        @php
            $summary = $board['summary'];
            $draft = $schedule->isDraft();
            $rowsByDay = collect($board['rows'])->groupBy('weekday');
            $days = collect(Weekday::cases())->reject(fn ($d) => $d === Weekday::Sunday);
        @endphp

        @if ($preview)
            @include('admin.partials.publish-preview')
        @else
            {{-- Ringkasan status jadwal --}}
            <div class="mt-6 rounded-card border border-line p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="max-w-[68ch]">
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-title-sm font-semibold">{{ $school->name }}, {{ $schedule->periodLabel() }}</h2>
                            <x-chip :tone="$schedule->status->tone()">{{ $schedule->status->label() }}</x-chip>
                        </div>
                        @if ($schedule->isPublished())
                            <p class="mt-1">
                                Terbit {{ Format::dateTime($schedule->published_at) }} oleh {{ $schedule->publisher?->name ?? 'sistem' }}.
                                {{ $board['meetings']->count() }} Pertemuan, {{ $assignedTutors }} tentor dengan Penugasan Sah.
                            </p>
                            <p class="mt-1 text-caption text-muted">Jadwal terbit tidak diubah lagi. Pertemuan tertentu dijadwalkan ulang atau dibatalkan per Pertemuan di bagian <a href="#pertemuan-terbit" class="link">Pertemuan</a>.</p>
                        @else
                            <p class="mt-1">
                                {{ $board['meetings']->count() }} Pertemuan disusun.
                                @if ($summary['failed'] !== [])
                                    <span class="font-medium text-danger">{{ count($summary['failed']) }} Pertemuan Tidak Lolos</span> dan harus diperbaiki sebelum penyusunan selesai.
                                @elseif ($board['meetings']->isNotEmpty())
                                    Semua lolos sepuluh pemeriksaan.
                                @endif
                                @if ($board['unassigned'] !== [])
                                    {{ count($board['unassigned']) }} kelompok belum memiliki Pertemuan.
                                @endif
                            </p>
                        @endif
                    </div>
                    @if ($draft)
                        <form method="POST" action="{{ route('admin.jadwal.complete', [$school, $schedule]) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary" data-pending-label="Memeriksa…">Selesaikan Penyusunan</button>
                        </form>
                    @endif
                </div>
                @if ($draft && $schedule->returned_at && ($schedule->completed_at === null || $schedule->returned_at->gte($schedule->completed_at)))
                    <div class="mt-4 rounded-control bg-warning-bg px-4 py-3">
                        <p class="text-caption text-warning">Dikembalikan ke Draf {{ Format::dateTime($schedule->returned_at) }} oleh {{ $schedule->returner?->name ?? 'sistem' }}</p>
                        <p class="mt-0.5">{{ $schedule->return_note }}</p>
                    </div>
                @endif
            </div>
        @endif
        @if ($publishBag->any() && ! $preview && $failedMeetings->isEmpty())<x-admin.alert class="mt-3">{{ $publishBag->first('general') }}</x-admin.alert>@endif
        @if ($completeBag->any())<x-admin.alert class="mt-3">{{ $completeBag->first('general') }}</x-admin.alert>@endif
        @if ($assignBag->any())<x-admin.alert class="mt-3">{{ $assignBag->first() }}</x-admin.alert>@endif

        <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
            {{-- Kalender mingguan --}}
            <section aria-labelledby="kalender-pekan">
                <h2 id="kalender-pekan" class="font-semibold">Pola mingguan</h2>
                <p class="text-caption text-muted">
                    Pelaksanaan {{ $schedule->agreement->starts_on->translatedFormat('j M') }} sampai {{ $schedule->agreement->ends_on->translatedFormat('j M Y') }}; setiap baris diulang tiap pekan.
                </p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
                    @foreach ($days as $day)
                        <div class="flex min-h-32 flex-col gap-2 rounded-card bg-quiet p-2.5">
                            <h3 class="px-1 font-medium">{{ $day->label() }}</h3>
                            @forelse ($rowsByDay->get($day->value, []) as $row)
                                <article class="rounded-control border border-line bg-white p-3">
                                    <p class="text-caption text-muted">{{ $row['starts_at'] }}{{ $row['ends_at'] ? '–'.$row['ends_at'] : '' }}</p>
                                    <p class="font-medium">{{ $row['group']['name'] }}</p>
                                    <p class="text-caption text-muted">{{ $row['program']['code'] }}</p>
                                    @if ($row['assigned'])
                                        <p class="mt-1.5 text-caption">{{ collect($row['tutors'])->pluck('name')->join(', ') }}</p>
                                        @if ($row['failed_count'] > 0)
                                            <p class="mt-1 text-caption font-medium text-danger">{{ $row['failed_count'] }} dari {{ $row['meeting_count'] }} Pertemuan Tidak Lolos</p>
                                        @else
                                            <p class="mt-1 text-caption text-muted">{{ $row['meeting_count'] }} dari {{ $row['meeting_count'] }} Pertemuan lolos</p>
                                        @endif
                                    @else
                                        <p class="mt-1.5 text-caption text-warning">Belum ada tentor</p>
                                    @endif
                                    @if ($draft)
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            <button type="button" data-dialog-open="tunjuk-{{ $row['agreement_row_id'] }}" commandfor="tunjuk-{{ $row['agreement_row_id'] }}" command="show-modal" class="link text-caption">
                                                {{ $row['assigned'] ? 'Ubah tentor' : 'Tunjuk tentor' }}
                                            </button>
                                        </div>
                                    @endif
                                </article>
                            @empty
                                <p class="px-1 text-caption text-muted">Tidak ada baris.</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Panel samping --}}
            <aside class="flex flex-col gap-6">
                <section aria-labelledby="tanpa-pertemuan" class="rounded-card border border-line p-5">
                    <h2 id="tanpa-pertemuan" class="font-semibold">Kelompok tanpa Pertemuan</h2>
                    @forelse ($board['unassigned'] as $row)
                        <p class="mt-2">{{ $row['group']['name'] }} <span class="text-caption text-muted">{{ $row['weekday_label'] }} {{ $row['starts_at'] }}, {{ $row['program']['code'] }}</span></p>
                    @empty
                        <p class="mt-2 text-caption text-muted">Semua kelompok sudah memiliki Pertemuan.</p>
                    @endforelse
                </section>

                <section aria-labelledby="tentor-aktif" class="rounded-card border border-line p-5">
                    <h2 id="tentor-aktif" class="font-semibold">Tentor aktif</h2>
                    <p class="text-caption text-muted">Ketersediaan diisi sendiri oleh tentor. Tentor yang Belum Mengisi tetap dapat dijadwalkan dengan dasar koordinasi.</p>
                    <ul class="mt-3 flex max-h-[420px] flex-col gap-3 overflow-y-auto">
                        @forelse ($tutors as $tutor)
                            <li>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-medium">{{ $tutor['name'] }}</span>
                                    <x-chip :tone="$tutor['availability'] === 'Sudah Mengisi' ? 'success' : 'danger'">{{ $tutor['availability'] }}</x-chip>
                                </div>
                                @foreach ($tutor['other_schools'] as $slot)
                                    <p class="text-caption text-muted">{{ $slot['weekday'] }} {{ $slot['time'] }}, {{ $slot['school'] }}</p>
                                @endforeach
                            </li>
                        @empty
                            <li class="text-caption text-muted">Belum ada tentor aktif. Tambahkan di <a href="{{ route('admin.tentor') }}" class="link">Tentor</a>.</li>
                        @endforelse
                    </ul>
                </section>
            </aside>
        </div>

        @if ($schedule->isPublished())
            @include('admin.partials.published-meetings')
        @endif

        {{-- Pertemuan Tidak Lolos --}}
        <section id="tidak-lolos" aria-labelledby="judul-tidak-lolos" class="mt-8 scroll-mt-6">
            <h2 id="judul-tidak-lolos" class="font-semibold">Pertemuan Tidak Lolos</h2>
            @if ($publishBag->any() && ! $preview && $failedMeetings->isNotEmpty())<x-admin.alert class="mt-3">{{ $publishBag->first('general') }}</x-admin.alert>@endif
            @if ($failedMeetings->isEmpty())
                <p class="mt-2 text-caption text-muted">
                    Tidak ada. @if ($summary['unchecked'] > 0) {{ $summary['unchecked'] }} pemeriksaan jumlah laptop Belum Diperiksa karena data laptop belum dicatat; dikonfirmasi saat penerbitan. @endif
                </p>
            @else
                <div class="mt-3 overflow-x-auto rounded-card border border-line">
                    <table class="w-full text-left max-sm:block">
                        <thead class="bg-quiet text-caption text-muted max-sm:sr-only">
                            <tr><th class="px-4 py-2.5 font-medium">Tanggal</th><th class="px-4 py-2.5 font-medium">Kelompok</th><th class="px-4 py-2.5 font-medium">Jam</th><th class="px-4 py-2.5 font-medium">Hal yang tidak terpenuhi</th></tr>
                        </thead>
                        <tbody class="max-sm:block">
                            @foreach ($failedMeetings->take(100) as $item)
                                <tr class="border-t border-line align-top first:border-t-0 sm:first:border-t max-sm:flex max-sm:flex-wrap max-sm:gap-x-2 max-sm:px-4 max-sm:py-3">
                                    <td class="whitespace-nowrap sm:px-4 sm:py-2.5 max-sm:font-medium">{{ $item['meeting']->date->translatedFormat('D, j M Y') }}</td>
                                    <td class="sm:px-4 sm:py-2.5 max-sm:text-muted">{{ collect($board['rows'])->firstWhere('group.id', $item['meeting']->learning_group_id)['group']['name'] ?? '' }}</td>
                                    <td class="whitespace-nowrap sm:px-4 sm:py-2.5 max-sm:text-muted">{{ $item['meeting']->timeLabel() }}</td>
                                    <td class="sm:px-4 sm:py-2.5 max-sm:mt-1 max-sm:basis-full"><ul class="list-disc pl-4">@foreach ($item['messages'] as $message)<li>{{ $message }}</li>@endforeach</ul></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Tanggal dilewati --}}
        @php $withSkips = collect($board['rows'])->filter(fn ($r) => $r['skipped_dates'] !== []); @endphp
        @if ($withSkips->isNotEmpty())
            <section aria-labelledby="dilewati" class="mt-8">
                <h2 id="dilewati" class="font-semibold">Tanggal yang dilewati</h2>
                @foreach ($withSkips as $row)
                    @php
                        $past = collect($row['skipped_dates'])->where('reason', 'Sudah lewat saat jadwal disusun');
                        $others = collect($row['skipped_dates'])->where('reason', '!=', 'Sudah lewat saat jadwal disusun');
                    @endphp
                    <details class="mt-2 rounded-card border border-line px-5 py-3">
                        <summary class="cursor-pointer font-medium">{{ $row['group']['name'] }}, {{ $row['weekday_label'] }} {{ $row['starts_at'] }} <span class="text-caption text-muted">({{ count($row['skipped_dates']) }} tanggal)</span></summary>
                        <ul class="mt-2 flex flex-col gap-1 text-caption">
                            @if ($past->isNotEmpty())
                                <li>{{ $past->count() }} tanggal sampai {{ \Carbon\CarbonImmutable::parse($past->last()['date'])->translatedFormat('j M Y') }} sudah lewat saat jadwal disusun.</li>
                            @endif
                            @foreach ($others as $skip)
                                <li>{{ \Carbon\CarbonImmutable::parse($skip['date'])->translatedFormat('D, j M Y') }}: {{ $skip['reason'] }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            </section>
        @endif

        {{-- Dialog tunjuk tentor per baris --}}
        @if ($draft)
            @foreach ($board['rows'] as $row)
                @php
                    $id = $row['agreement_row_id'];
                    $mine = $assignBag->any() && (int) old('row_id') === $id;
                    $first = $mine ? (int) old('tutor_id') : ($row['tutors'][0]['id'] ?? null);
                    $second = $mine ? (int) old('second_tutor_id') : ($row['tutors'][1]['id'] ?? null);
                @endphp
                <dialog id="tunjuk-{{ $id }}" aria-labelledby="judul-tunjuk-{{ $id }}" @if ($mine) data-open-on-load @endif
                        class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
                    <form method="POST" action="{{ route('admin.jadwal.rows.assign', [$school, $schedule]) }}" class="flex flex-col gap-5 p-6" novalidate>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="row_id" value="{{ $id }}">
                        <div>
                            <h2 id="judul-tunjuk-{{ $id }}" class="text-[18px] leading-[26px] font-semibold">Tunjuk tentor</h2>
                            <p class="text-muted">{{ $row['group']['name'] }}, {{ $row['program']['code'] }}, setiap {{ $row['weekday_label'] }} pukul {{ $row['starts_at'] }}</p>
                        </div>
                        @foreach ([1 => ['tutor_id', $first, 'Tentor'], 2 => ['second_tutor_id', $second, 'Tentor kedua (boleh kosong)']] as $pos => [$name, $selected, $label])
                            <fieldset class="flex flex-col gap-3 rounded-control border border-line p-3.5">
                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">{{ $label }}</span>
                                    <select name="{{ $name }}" class="field" @required($pos === 1)>
                                        @if ($pos === 2)<option value="">Tanpa tentor kedua</option>@endif
                                        @foreach ($tutors as $tutor)
                                            <option value="{{ $tutor['id'] }}" @selected($selected === $tutor['id'])>{{ $tutor['name'] }}</option>
                                        @endforeach
                                    </select>
                                    @if ($mine && $assignBag->has($name))<span class="text-caption text-danger">{{ $assignBag->first($name) }}</span>@endif
                                </label>
                                <label class="flex flex-col gap-1.5">
                                    <span class="font-medium">Dasar koordinasi</span>
                                    <input name="note_{{ $pos }}" maxlength="255" class="field" placeholder="Misalnya: dikonfirmasi lewat telepon 24 Nov"
                                           value="{{ $mine ? old('note_'.$pos) : ($selected ? ($row['coordination_notes'][$selected] ?? '') : '') }}">
                                    <span class="text-caption text-muted">Wajib selama ketersediaan tentor Belum Mengisi.</span>
                                </label>
                            </fieldset>
                        @endforeach
                        <div class="flex flex-wrap justify-between gap-2">
                            @if ($row['assigned'])
                                <button type="submit" form="kosongkan-{{ $id }}" class="btn btn-danger">Kosongkan</button>
                            @else
                                <span></span>
                            @endif
                            <div class="flex gap-2">
                                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                                <button type="submit" class="btn btn-primary" data-pending-label="Membentuk Pertemuan…">Simpan dan bentuk Pertemuan</button>
                            </div>
                        </div>
                    </form>
                    @if ($row['assigned'])
                        <form id="kosongkan-{{ $id }}" method="POST" action="{{ route('admin.jadwal.rows.clear', [$school, $schedule, $id]) }}" class="hidden">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                </dialog>
            @endforeach
        @endif
    @endif
</x-layouts.admin>
