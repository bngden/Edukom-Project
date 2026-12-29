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
    <form method="GET" class="flex flex-wrap items-end gap-3 max-md:flex-col max-md:items-stretch">
        <x-admin.field label="Sekolah" class="min-w-[220px]">
            <select name="sekolah" class="admin-control" onchange="this.form.submit()" @disabled($schools->isEmpty())>
                @forelse ($schools as $option)
                    <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                @empty
                    <option value="">Belum ada sekolah aktif</option>
                @endforelse
            </select>
        </x-admin.field>
        <x-admin.field label="Tahun ajaran">
            <input name="tahun" value="{{ $year }}" placeholder="2026/2027" class="admin-control tabular-nums md:w-36" onchange="this.form.submit()">
        </x-admin.field>
        <x-admin.field label="Semester">
            <select name="semester" class="admin-control" onchange="this.form.submit()">
                @foreach ($semesters as $option)
                    <option value="{{ $option->value }}" @selected($semester === $option)>{{ $option->label() }}</option>
                @endforeach
            </select>
        </x-admin.field>
        <noscript><x-admin.button type="submit">Tampilkan</x-admin.button></noscript>
    </form>

    @if ($school === null)
        <p class="mt-6 rounded-card border border-line bg-white px-5 py-8 text-center text-muted">
            Belum ada sekolah aktif. Tambahkan lewat <a href="{{ route('admin.sekolah-mitra') }}" class="link">Sekolah Mitra</a> terlebih dahulu.
        </p>
    @elseif ($schedule === null)
        {{-- Belum ada jadwal: pilih kesepakatan --}}
        <section aria-labelledby="pilih-kesepakatan" class="mt-6">
            <h2 id="pilih-kesepakatan" class="text-[16px] font-semibold">Kesepakatan {{ $year }} semester {{ $semester->label() }}</h2>
            @if ($scheduleBag->any())<x-admin.alert class="mt-3">{{ $scheduleBag->first() }}</x-admin.alert>@endif

            @forelse ($agreements as $agreement)
                @php $missing = $agreement->missingFields(); @endphp
                <div class="mt-3 flex flex-wrap items-center justify-between gap-4 rounded-card border border-line bg-white p-5">
                    <div>
                        <p class="font-semibold tabular-nums">
                            Pelaksanaan {{ $agreement->starts_on?->translatedFormat('j M Y') ?? '—' }} sampai {{ $agreement->ends_on?->translatedFormat('j M Y') ?? '—' }}
                        </p>
                        <p class="text-[13px] text-muted tabular-nums">{{ $agreement->rows_count }} baris jadwal</p>
                        @if ($missing !== [])
                            <p class="mt-1 text-[13px] text-warning">Belum diisi: {{ implode(', ', $missing) }}.</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-4 max-md:w-full max-md:justify-between">
                        <x-admin.status :tone="$missing === [] ? 'success' : 'warning'">{{ $agreement->status()->label() }}</x-admin.status>
                        @if ($missing === [])
                            <form method="POST" action="{{ route('admin.jadwal.store', $school) }}">
                                @csrf
                                <input type="hidden" name="schedule_agreement_id" value="{{ $agreement->id }}">
                                <x-admin.button type="submit" variant="primary" data-pending-label="Membuat jadwal…">Susun jadwal</x-admin.button>
                            </form>
                        @else
                            <x-admin.button :href="route('admin.kesepakatan-kalender', ['sekolah' => $school->id, 'tahun' => $year])">Lengkapi kesepakatan</x-admin.button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="mt-3 rounded-card border border-line bg-white px-5 py-8 text-center text-muted">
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
            $rowsWithoutTutor = collect($board['rows'])->where('assigned', false)->count();
        @endphp

        @if ($preview)
            @include('admin.partials.publish-preview')
        @else
            {{-- Ringkasan status jadwal --}}
            <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <h2 class="text-[20px] font-semibold leading-tight">{{ $school->name }}, {{ $schedule->periodLabel() }}</h2>
                    <p class="mt-1 text-[14px] text-muted tabular-nums">
                        <x-admin.status :tone="$schedule->isPublished() ? 'success' : 'neutral'">{{ $schedule->status->label() }}</x-admin.status>,
                        @if ($schedule->isPublished())
                            {{ Format::dateTime($schedule->published_at) }} oleh {{ $schedule->publisher?->name ?? 'sistem' }}.
                            {{ $board['meetings']->count() }} Pertemuan, {{ $assignedTutors }} tentor dengan Penugasan Sah.
                        @else
                            {{ $board['meetings']->count() }} Pertemuan
                            @if ($rowsWithoutTutor > 0), {{ $rowsWithoutTutor }} kelompok belum memiliki tentor @endif
                            @if ($summary['failed'] !== []), <span class="font-medium text-danger">{{ count($summary['failed']) }} Pertemuan Tidak Lolos</span> @endif
                            @if ($board['unassigned'] !== []), {{ count($board['unassigned']) }} kelompok belum memiliki Pertemuan @endif
                        @endif
                    </p>
                </div>
                @if ($draft)
                    <form method="POST" action="{{ route('admin.jadwal.complete', [$school, $schedule]) }}" class="max-md:w-full">
                        @csrf
                        <x-admin.button type="submit" variant="primary" class="max-md:w-full" data-pending-label="Memeriksa…">Selesaikan Penyusunan</x-admin.button>
                    </form>
                @endif
            </div>
            @if ($draft && $schedule->returned_at && ($schedule->completed_at === null || $schedule->returned_at->gte($schedule->completed_at)))
                <div class="mt-4 rounded-card border border-line bg-white px-5 py-4">
                    <p class="text-[13px] text-warning tabular-nums">Dikembalikan ke Draf {{ Format::dateTime($schedule->returned_at) }} oleh {{ $schedule->returner?->name ?? 'sistem' }}</p>
                    <p class="mt-0.5">{{ $schedule->return_note }}</p>
                </div>
            @endif
        @endif
        @if ($publishBag->any() && ! $preview && $failedMeetings->isEmpty())<x-admin.alert class="mt-3">{{ $publishBag->first('general') }}</x-admin.alert>@endif
        @if ($completeBag->any())<x-admin.alert class="mt-3">{{ $completeBag->first('general') }}</x-admin.alert>@endif
        @if ($assignBag->any())<x-admin.alert class="mt-3">{{ $assignBag->first() }}</x-admin.alert>@endif

        @unless ($preview)
            {{-- Kalender bulanan: Pertemuan, libur nasional, cuti bersama, dan tanggal tidak efektif --}}
            <div class="mt-6">
                <x-calendar.month id="kalender-jadwal" :month="$calMonth" :events="$calEvents" :prev="$calLinks['prev']" :next="$calLinks['next']" :today="$calLinks['today']" />
            </div>

            {{-- Pola mingguan --}}
            @if (true)
                <x-admin.card title="Pola mingguan" id="kalender-pekan" class="mt-6">
                    <div class="grid gap-0 md:grid-cols-3 xl:grid-cols-6">
                        @foreach ($days as $day)
                            <div class="flex min-h-24 flex-col gap-3 py-3 max-md:border-t max-md:border-line max-md:first:border-t-0 md:border-l md:border-line md:px-3 md:py-0 md:first:border-l-0 md:first:pl-0">
                                <h3 class="text-[14px] font-semibold">{{ $day->label() }}</h3>
                                @if ($courierApplies)
                                    @php $cd = $courierDays->get($day->value); @endphp
                                    @if ($cd)
                                        <p class="text-[13px] tabular-nums">Kurir: {{ $cd->courier?->name }}, antar {{ \App\Domain\Calendar\ClockTime::format($cd->delivery_time) }}@if ($cd->pickup_time), jemput {{ \App\Domain\Calendar\ClockTime::format($cd->pickup_time) }}@endif</p>
                                    @elseif ($draft)
                                        <p class="text-[13px] text-muted">Belum ada kurir</p>
                                    @endif
                                    @if ($draft)
                                        <button type="button" data-dialog-open="kurir-hari-{{ $day->value }}" commandfor="kurir-hari-{{ $day->value }}" command="show-modal" class="inline-flex min-h-[44px] items-center self-start text-[13px] font-medium text-royal underline">{{ $cd ? 'Ubah kurir' : 'Tunjuk kurir' }}</button>
                                    @endif
                                @endif
                                @forelse ($rowsByDay->get($day->value, []) as $row)
                                    <article class="flex flex-col gap-0.5 border-b border-line pb-3 last:border-b-0 last:pb-0">
                                        <p class="text-[13px] text-muted tabular-nums">{{ $row['starts_at'] }}{{ $row['ends_at'] ? '–'.$row['ends_at'] : '' }}</p>
                                        <p class="font-semibold">{{ $row['group']['name'] }}</p>
                                        <p class="font-mono text-[13px] text-muted">{{ $row['program']['code'] }}</p>
                                        @if ($row['assigned'])
                                            <p class="mt-1 text-[13px]">{{ collect($row['tutors'])->pluck('name')->join(', ') }}</p>
                                            @if ($row['failed_count'] > 0)
                                                <p class="text-[13px] font-medium text-danger tabular-nums">{{ $row['failed_count'] }} dari {{ $row['meeting_count'] }} Pertemuan Tidak Lolos</p>
                                            @else
                                                <p class="text-[13px] text-muted tabular-nums">{{ $row['meeting_count'] }} dari {{ $row['meeting_count'] }} Pertemuan lolos</p>
                                            @endif
                                        @else
                                            <p class="mt-1 text-[13px] text-warning">Belum ada tentor</p>
                                        @endif
                                        @if ($draft)
                                        <div class="mt-1">
                                            <button type="button" data-dialog-open="tunjuk-{{ $row['agreement_row_id'] }}" commandfor="tunjuk-{{ $row['agreement_row_id'] }}" command="show-modal" class="inline-flex min-h-[44px] items-center text-[13px] font-medium text-royal hover:underline">
                                                {{ $row['assigned'] ? 'Ubah tentor' : 'Tunjuk tentor' }}
                                            </button>
                                        </div>
                                        @endif
                                    </article>
                                @empty
                                    <p class="text-muted">—</p>
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                </x-admin.card>
                @if ($draft && $courierApplies)
                    @foreach ($days as $day)
                        @php
                            $cd = $courierDays->get($day->value);
                            $mineC = $errors->getBag('courier')->any() && (int) old('weekday') === $day->value;
                        @endphp
                        <x-admin.dialog :id="'kurir-hari-'.$day->value" title="Tunjuk kurir" :open-on-load="$mineC">
                            <form method="POST" action="{{ route('admin.jadwal.courier.day', [$school, $schedule, $day->value]) }}" class="flex flex-col gap-5" novalidate>
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="weekday" value="{{ $day->value }}">
                                <p class="-mt-3 text-[14px] text-muted">{{ $school->name }}, setiap {{ $day->label() }}</p>
                                @if ($mineC)<x-admin.alert>{{ $errors->getBag('courier')->first() }}</x-admin.alert>@endif
                                <x-admin.field label="Kurir">
                                    <select name="courier_id" class="admin-control">
                                        <option value="">Belum ada kurir</option>
                                        @foreach ($couriers as $c)<option value="{{ $c->id }}" @selected((int) old('courier_id', $cd?->courier_id) === $c->id)>{{ $c->name }}</option>@endforeach
                                    </select>
                                </x-admin.field>
                                <div class="grid grid-cols-2 gap-3">
                                    <x-admin.field label="Jam antar"><input type="time" name="delivery_time" class="admin-control" value="{{ old('delivery_time', $cd ? substr($cd->delivery_time, 0, 5) : '') }}"></x-admin.field>
                                    <x-admin.field label="Jam jemput"><input type="time" name="pickup_time" class="admin-control" value="{{ old('pickup_time', $cd?->pickup_time ? substr($cd->pickup_time, 0, 5) : '') }}"></x-admin.field>
                                </div>
                                <x-admin.field label="Catatan (opsional)"><input name="note" maxlength="255" class="admin-control" value="{{ old('note', $cd?->note) }}"></x-admin.field>
                                <div class="flex justify-end gap-2 max-md:flex-col-reverse">
                                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                                    <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                                </div>
                            </form>
                        </x-admin.dialog>
                    @endforeach
                @endif
            @else
                @php $patternRows = collect($board['rows'])->sortBy(fn ($r) => $r['weekday'].$r['starts_at'])->values(); @endphp
                <x-admin.table :heads="['Hari', 'Jam', 'Kelompok', 'Modul siswa', 'Tentor']" title="Pola mingguan" class="mt-6">
                    @foreach ($patternRows as $row)
                        <tr>
                            <x-admin.td label="Hari">{{ $row['weekday_label'] }}</x-admin.td>
                            <x-admin.td label="Jam" class="tabular-nums">{{ $row['starts_at'] }}{{ $row['ends_at'] ? '–'.$row['ends_at'] : '' }}</x-admin.td>
                            <x-admin.td label="Kelompok" strong>{{ $row['group']['name'] }}</x-admin.td>
                            <x-admin.td label="Modul siswa"><span class="font-mono">{{ $row['program']['code'] }}</span></x-admin.td>
                            <x-admin.td label="Tentor">{{ $row['assigned'] ? collect($row['tutors'])->pluck('name')->join(', ') : '—' }}</x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>
            @endif

            @if ($draft && $board['unassigned'] !== [])
                <x-admin.card title="Kelompok tanpa Pertemuan" id="tanpa-pertemuan" class="mt-6">
                    <ul class="flex flex-col gap-2">
                        @foreach ($board['unassigned'] as $row)
                            <li>{{ $row['group']['name'] }} <span class="text-[13px] text-muted tabular-nums">{{ $row['weekday_label'] }} {{ $row['starts_at'] }}, <span class="font-mono">{{ $row['program']['code'] }}</span></span></li>
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif

            @if ($draft)
                <div class="mt-6">
                    <x-admin.table :heads="['Tentor', 'Ketersediaan']" title="Tentor aktif">
                        @forelse ($tutors as $tutor)
                            <tr>
                                <x-admin.td label="Tentor" strong>
                                    {{ $tutor['name'] }}
                                    @foreach ($tutor['other_schools'] as $slot)
                                        <span class="block text-[13px] font-normal text-muted tabular-nums">{{ $slot['weekday'] }} {{ $slot['time'] }}, {{ $slot['school'] }}</span>
                                    @endforeach
                                </x-admin.td>
                                <x-admin.td label="Ketersediaan"><x-admin.status :tone="$tutor['availability'] === 'Sudah Mengisi' ? 'success' : 'danger'">{{ $tutor['availability'] }}</x-admin.status></x-admin.td>
                            </tr>
                        @empty
                            <tr><x-admin.td colspan="2">Belum ada tentor aktif. Tambahkan di <a href="{{ route('admin.tentor') }}" class="link">Tentor</a>.</x-admin.td></tr>
                        @endforelse
                    </x-admin.table>
                </div>
            @endif
        @endunless

        @if ($schedule->isPublished())
            @include('admin.partials.published-meetings')
        @endif

        {{-- Pertemuan Tidak Lolos --}}
        @if (! $preview && ($failedMeetings->isNotEmpty() || $summary['unchecked'] > 0))
            <section id="tidak-lolos" aria-labelledby="judul-tidak-lolos" class="mt-6 scroll-mt-6">
                @if ($publishBag->any() && $failedMeetings->isNotEmpty())<x-admin.alert class="mb-3">{{ $publishBag->first('general') }}</x-admin.alert>@endif
                @if ($failedMeetings->isEmpty())
                    <h2 id="judul-tidak-lolos" class="text-[15px] font-semibold">Pertemuan Tidak Lolos</h2>
                    <p class="mt-2 text-[13px] text-muted tabular-nums">Tidak ada. {{ $summary['unchecked'] }} pemeriksaan jumlah laptop Belum Diperiksa karena data laptop belum dicatat; dikonfirmasi saat penerbitan.</p>
                @else
                    <x-admin.table :heads="['Tanggal', 'Kelompok', 'Jam', 'Hal yang tidak terpenuhi']" title="Pertemuan Tidak Lolos">
                        @foreach ($failedMeetings->take(100) as $item)
                            <tr class="align-top">
                                <x-admin.td label="Tanggal" class="whitespace-nowrap tabular-nums">{{ $item['meeting']->date->translatedFormat('D, j M Y') }}</x-admin.td>
                                <x-admin.td label="Kelompok">{{ collect($board['rows'])->firstWhere('group.id', $item['meeting']->learning_group_id)['group']['name'] ?? '' }}</x-admin.td>
                                <x-admin.td label="Jam" class="whitespace-nowrap tabular-nums">{{ $item['meeting']->timeLabel() }}</x-admin.td>
                                <x-admin.td label="Hal yang tidak terpenuhi"><ul class="list-disc pl-4 text-left text-danger">@foreach ($item['messages'] as $message)<li>{{ $message }}</li>@endforeach</ul></x-admin.td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                @endif
            </section>
        @endif

        {{-- Tanggal dilewati --}}
        @php $withSkips = collect($board['rows'])->filter(fn ($r) => $r['skipped_dates'] !== []); @endphp
        @if (! $preview && $withSkips->isNotEmpty())
            <x-admin.card title="Tanggal yang dilewati" id="dilewati" class="mt-6">
                <div class="flex flex-col divide-y divide-line">
                    @foreach ($withSkips as $row)
                        @php
                            $past = collect($row['skipped_dates'])->where('reason', 'Sudah lewat saat jadwal disusun');
                            $others = collect($row['skipped_dates'])->where('reason', '!=', 'Sudah lewat saat jadwal disusun');
                        @endphp
                        <details class="py-1 first:pt-0 last:pb-0">
                            <summary class="min-h-[44px] cursor-pointer py-2.5 font-medium">{{ $row['group']['name'] }}, {{ $row['weekday_label'] }} {{ $row['starts_at'] }} <span class="text-[13px] font-normal text-muted tabular-nums">({{ count($row['skipped_dates']) }} tanggal)</span></summary>
                            <ul class="mt-1 flex flex-col gap-1 pb-2 text-[13px] tabular-nums">
                                @if ($past->isNotEmpty())
                                    <li>{{ $past->count() }} tanggal sampai {{ \Carbon\CarbonImmutable::parse($past->last()['date'])->translatedFormat('j M Y') }} sudah lewat saat jadwal disusun.</li>
                                @endif
                                @foreach ($others as $skip)
                                    <li>{{ \Carbon\CarbonImmutable::parse($skip['date'])->translatedFormat('D, j M Y') }}: {{ $skip['reason'] }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endforeach
                </div>
            </x-admin.card>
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
                <x-admin.dialog :id="'tunjuk-'.$id" title="Tunjuk tentor" :open-on-load="$mine">
                    <form method="POST" action="{{ route('admin.jadwal.rows.assign', [$school, $schedule]) }}" class="flex flex-col gap-5" novalidate>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="row_id" value="{{ $id }}">
                        <p class="-mt-3 text-[14px] text-muted tabular-nums">{{ $row['group']['name'] }}, <span class="font-mono">{{ $row['program']['code'] }}</span>, setiap {{ $row['weekday_label'] }} pukul {{ $row['starts_at'] }}</p>
                        @foreach ([1 => ['tutor_id', $first, 'Tentor'], 2 => ['second_tutor_id', $second, 'Tentor kedua (boleh kosong)']] as $pos => [$name, $selected, $label])
                            <div class="flex flex-col gap-3">
                                <x-admin.field :label="$label" :error="$mine && $assignBag->has($name) ? $assignBag->first($name) : null">
                                    <select name="{{ $name }}" class="admin-control" @required($pos === 1)>
                                        @if ($pos === 2)<option value="">Tanpa tentor kedua</option>@endif
                                        @foreach ($tutors as $tutor)
                                            <option value="{{ $tutor['id'] }}" @selected($selected === $tutor['id'])>{{ $tutor['name'] }}</option>
                                        @endforeach
                                    </select>
                                </x-admin.field>
                                <x-admin.field label="Dasar koordinasi">
                                    <input name="note_{{ $pos }}" maxlength="255" class="admin-control" placeholder="Misalnya: dikonfirmasi lewat telepon 24 Nov"
                                           value="{{ $mine ? old('note_'.$pos) : ($selected ? ($row['coordination_notes'][$selected] ?? '') : '') }}">
                                </x-admin.field>
                            </div>
                        @endforeach
                        <div class="flex flex-wrap items-center justify-between gap-2 max-md:flex-col-reverse max-md:items-stretch">
                            @if ($row['assigned'])
                                <x-admin.button type="submit" variant="danger" form="kosongkan-{{ $id }}">Kosongkan</x-admin.button>
                            @else
                                <span></span>
                            @endif
                            <div class="flex gap-2 max-md:flex-col-reverse">
                                <x-admin.button data-dialog-close>Batal</x-admin.button>
                                <x-admin.button type="submit" variant="primary" data-pending-label="Membentuk Pertemuan…">Simpan dan bentuk Pertemuan</x-admin.button>
                            </div>
                        </div>
                    </form>
                    @if ($row['assigned'])
                        <form id="kosongkan-{{ $id }}" method="POST" action="{{ route('admin.jadwal.rows.clear', [$school, $schedule, $id]) }}" class="hidden">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                </x-admin.dialog>
            @endforeach
        @endif
    @endif
</x-layouts.admin>
