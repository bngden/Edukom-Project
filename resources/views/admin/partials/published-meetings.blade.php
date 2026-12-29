@php
    use App\Domain\Calendar\ClockTime;
    use App\Enums\MeetingCancelCategory;
    use App\Enums\MeetingStatus;

    $rescheduleBag = $errors->getBag('reschedule');
    $cancelBag = $errors->getBag('cancel');
    $groupNames = collect($board['rows'])->mapWithKeys(fn ($r) => [$r['group']['id'] => $r['group']['name']]);
    $programCodes = collect($board['rows'])->mapWithKeys(fn ($r) => [$r['program']['id'] => $r['program']['code']]);
    $all = $board['meetings']->sortBy(fn ($m) => $m->date->toDateString().$m->starts_at)->values();
    $now = now();
    $rescheduleMeetingId = $rescheduleBag->any() ? (int) $rescheduleBag->first('meeting_id') : null;
    $cancelMeetingId = $cancelBag->any() ? (int) $cancelBag->first('meeting_id') : null;
    $focusId = $rescheduleMeetingId ?: $cancelMeetingId;
    $queryMonth = preg_match('/^\d{4}-\d{2}$/', (string) request('bulan')) ? request('bulan') : null;
    $month = \Carbon\CarbonImmutable::createFromFormat('Y-m-d', ($queryMonth ?? ($focusId ? $all->firstWhere('id', $focusId)?->date->format('Y-m') : null) ?? ($all->contains(fn ($m) => $m->date->isSameMonth(today())) ? today()->format('Y-m') : ($all->sortBy(fn ($m) => abs($m->date->diffInDays(today(), false)))->first()?->date->format('Y-m') ?? today()->format('Y-m')))).'-01')->startOfDay();
    $view = request('tampilan') === 'daftar' ? 'daftar' : 'kalender';
    $shown = $all->filter(fn ($m) => $m->date->isSameMonth($month))->values();
    $urlFor = fn (array $extra) => route('admin.jadwal', ['sekolah' => $school->id, ...request()->only(['tahun', 'semester']), 'tampilan' => $view, 'bulan' => $month->format('Y-m'), ...$extra]).'#pertemuan-terbit';
    $hasSunday = $shown->contains(fn ($m) => $m->date->dayOfWeekIso === 7);
    $weekCols = $hasSunday ? 7 : 6;
    $weeks = [];
    for ($d = $month->startOfMonth()->startOfWeek(); $d->lte($month->endOfMonth()); $d = $d->addWeek()) {
        $days = collect(range(0, $weekCols - 1))->map(fn ($i) => $d->addDays($i))->filter(fn ($x) => $x->isSameMonth($month))->values();
        $weeks[] = ['start' => $d, 'days' => $days];
    }
    $programNames = collect($board['rows'])->mapWithKeys(fn ($r) => [$r['program']['id'] => $r['program']['name']]);
    $tutorNames = fn ($m) => $m->tutors->map(fn ($x) => $x->tutor?->name)->filter()->join(', ') ?: '—';
    $statusText = fn ($m) => $m->status->label();
@endphp

{{-- Pertemuan Terbit: jadwalkan ulang atau batalkan satu Pertemuan (AD-09). --}}
<section id="pertemuan-terbit" aria-labelledby="judul-pertemuan-terbit" class="mt-6 scroll-mt-6">
    <h2 id="judul-pertemuan-terbit" class="text-[16px] font-semibold">Pertemuan</h2>

    <div class="mt-3 flex flex-col gap-3 md:flex-row md:items-end md:justify-between md:border-b md:border-line">
        <x-admin.tabs label="Tampilan Pertemuan" :tabs="['kalender' => 'Kalender', 'daftar' => 'Daftar']" :urls="['kalender' => $urlFor(['tampilan' => 'kalender']), 'daftar' => $urlFor(['tampilan' => 'daftar'])]" :active="$view" class="md:border-b-0" />
        <div class="flex items-center gap-2 pb-2 max-md:flex-wrap">
            <x-admin.button href="{{ $urlFor(['bulan' => $month->subMonth()->format('Y-m')]) }}">Sebelumnya</x-admin.button>
            <x-admin.button href="{{ $urlFor(['bulan' => today()->format('Y-m')]) }}">Hari ini</x-admin.button>
            <x-admin.button href="{{ $urlFor(['bulan' => $month->addMonth()->format('Y-m')]) }}">Berikutnya</x-admin.button>
        </div>
    </div>
    <h3 class="mt-4 text-[16px] font-semibold">{{ $month->translatedFormat('F Y') }}</h3>

    @if ($view === 'kalender')
        <div class="mt-3 flex flex-col gap-4">
            <div class="hidden gap-2 md:grid {{ $hasSunday ? 'md:grid-cols-7' : 'md:grid-cols-6' }}" aria-hidden="true">
                @foreach (range(0, $weekCols - 1) as $i)
                    <p class="text-[13px] font-semibold text-muted">{{ $month->startOfWeek()->addDays($i)->translatedFormat('l') }}</p>
                @endforeach
            </div>
            @foreach ($weeks as $week)
                @php $weekItems = $shown->filter(fn ($m) => $m->date->between($week['start'], $week['start']->addDays(6))); @endphp
                <section aria-label="Minggu {{ $week['start']->translatedFormat('j M') }}">
                    @if ($weekItems->isNotEmpty())
                        <h4 class="mb-2 text-[13px] font-semibold text-muted tabular-nums md:hidden">{{ $week['days']->first()->translatedFormat('j') }}–{{ $week['days']->last()->translatedFormat('j F') }}</h4>
                    @endif
                    <div class="grid gap-2 {{ $hasSunday ? 'md:grid-cols-7' : 'md:grid-cols-6' }}">
                        @foreach (range(0, $weekCols - 1) as $i)
                            @php $day = $week['start']->addDays($i); @endphp
                            @php $dayItems = $weekItems->filter(fn ($m) => $m->date->isSameDay($day)); @endphp
                            @if ($day->isSameMonth($month))
                                <div @class(['flex min-h-24 flex-col gap-1.5 rounded-control border border-line bg-white p-2.5', 'max-md:hidden' => $dayItems->isEmpty()])>
                                    <p class="text-[13px] text-muted tabular-nums"><span class="md:hidden">{{ $day->translatedFormat('D, j M') }}</span><span class="max-md:hidden">{{ $day->format('j') }}</span></p>
                                    @foreach ($dayItems as $m)
                                        @php $cancelled = $m->status === MeetingStatus::Cancelled; @endphp
                                        @php $last = $m->reschedules->first(); @endphp
                                        <button type="button" data-dialog-open="detail-{{ $m->id }}" commandfor="detail-{{ $m->id }}" command="show-modal" class="flex min-h-[44px] w-full flex-col items-start rounded-control px-1.5 py-1 text-left text-[13px] tabular-nums hover:bg-quiet {{ $cancelled ? 'text-muted' : '' }}">
                                            <span class="{{ $cancelled ? 'line-through' : 'font-medium' }}">{{ ClockTime::format($m->starts_at) }} {{ $groupNames[$m->learning_group_id] ?? '' }}</span>
                                            @if ($cancelled)<span class="text-danger">Dibatalkan</span>@elseif ($last)<span class="text-muted">Pindahan {{ $last->old_date->translatedFormat('j M') }}</span>@endif
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
            @if ($shown->isEmpty())<p class="text-muted">Tidak ada Pertemuan pada bulan ini.</p>@endif
        </div>
    @else
        <x-admin.table :heads="['Tanggal', 'Jam', 'Kelompok', 'Tentor', 'Status', '']" class="mt-3">
            @forelse ($shown as $m)
                @php $cancelled = $m->status === MeetingStatus::Cancelled; @endphp
                @php $last = $m->reschedules->first(); @endphp
                <tr class="align-top {{ $cancelled ? 'text-muted' : '' }}">
                    <x-admin.td label="Tanggal" class="whitespace-nowrap tabular-nums {{ $cancelled ? 'line-through' : '' }}">{{ $m->date->translatedFormat('D, j M Y') }}</x-admin.td>
                    <x-admin.td label="Jam" class="whitespace-nowrap tabular-nums">{{ ClockTime::format($m->starts_at) }}–{{ ClockTime::format($m->ends_at) }}</x-admin.td>
                    <x-admin.td label="Kelompok" strong>{{ $groupNames[$m->learning_group_id] ?? '' }} <span class="font-mono text-[13px] font-normal text-muted">{{ $programCodes[$m->program_id] ?? '' }}</span></x-admin.td>
                    <x-admin.td label="Tentor">{{ $tutorNames($m) }}</x-admin.td>
                    <x-admin.td label="Status">
                        <span class="{{ $cancelled ? 'text-danger' : '' }}">{{ $statusText($m) }}</span>
                        @if ($cancelled)
                            <p class="mt-1 text-[13px] break-words">{{ $m->cancel_category?->label() }}: {{ $m->cancel_reason }}</p>
                            <p class="text-[13px] break-words">Koordinasi: {{ $m->coordination_result }}</p>
                        @elseif ($last)
                            <p class="mt-1 text-[13px] text-muted tabular-nums">Semula {{ $last->old_date->translatedFormat('D, j M Y') }} {{ ClockTime::format($last->old_starts_at) }}</p>
                        @endif
                    </x-admin.td>
                    <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                        <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="detail-{{ $m->id }}" commandfor="detail-{{ $m->id }}" command="show-modal">Lihat detail</x-admin.button>
                    </x-admin.td>
                </tr>
            @empty
                <tr><x-admin.td :colspan="6">Tidak ada Pertemuan pada bulan ini.</x-admin.td></tr>
            @endforelse
        </x-admin.table>
    @endif
</section>

{{-- Dialog Detail Pertemuan: jam, modul siswa, tentor, status, jadwalkan ulang dan batalkan. --}}
@foreach ($shown as $m)
    @php $cancelled = $m->status === MeetingStatus::Cancelled; @endphp
    @php $started = $m->date->setTimeFromTimeString($m->starts_at)->lte($now); @endphp
    @php $changeable = $m->status === MeetingStatus::Published && ! $started; @endphp
    @php $last = $m->reschedules->first(); @endphp
    <x-admin.dialog :id="'detail-'.$m->id" :title="($groupNames[$m->learning_group_id] ?? '').', '.$m->date->translatedFormat('l j F Y')">
        <dl class="flex flex-col gap-3 text-[14px]">
            <div class="flex justify-between gap-4"><dt class="text-muted">Jam</dt><dd class="text-right tabular-nums">{{ ClockTime::format($m->starts_at) }}–{{ ClockTime::format($m->ends_at) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-muted">Modul siswa</dt><dd class="text-right">{{ $programNames[$m->program_id] ?? ($programCodes[$m->program_id] ?? '') }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-muted">Tentor</dt><dd class="text-right">{{ $tutorNames($m) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-muted">Status</dt><dd class="text-right {{ $cancelled ? 'text-danger' : '' }}">{{ $statusText($m) }}@if ($started && $changeable === false && $m->status === MeetingStatus::Published), sudah dimulai @endif</dd></div>
            @if ($courierApplies && ! $cancelled)
                @php
                    $lap = \App\Domain\Scheduling\ScheduleCouriers::laptops($m, (int) ($meetingNeeds[$m->id] ?? 0));
                    $kr = \App\Domain\Scheduling\ScheduleCouriers::forMeeting($m, $courierDays, $courierOverrides);
                @endphp
                <div class="flex justify-between gap-4"><dt class="text-muted">Laptop</dt><dd class="text-right tabular-nums">{{ $lap['chosen'] }} dari {{ $lap['need'] }} sudah dipilih</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Kurir</dt><dd class="text-right tabular-nums">{{ $kr ? $kr['courier'].', antar '.$kr['delivery'].($kr['pickup'] ? ', jemput '.$kr['pickup'] : '') : 'Belum ada kurir' }}@if ($kr && $kr['review']), perlu ditinjau @endif</dd></div>
            @endif
            @if ($cancelled)
                <div class="flex justify-between gap-4"><dt class="text-muted">Alasan</dt><dd class="text-right break-words">{{ $m->cancel_category?->label() }}: {{ $m->cancel_reason }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Koordinasi</dt><dd class="text-right break-words">{{ $m->coordination_result }}</dd></div>
            @elseif ($last)
                <div class="flex justify-between gap-4"><dt class="text-muted">Semula</dt><dd class="text-right tabular-nums">{{ $last->old_date->translatedFormat('D, j M Y') }} {{ ClockTime::format($last->old_starts_at) }}</dd></div>
            @endif
        </dl>
        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
            <x-admin.button data-dialog-close>Tutup</x-admin.button>
            @if ($changeable)
                @if ($courierApplies)<x-admin.button data-dialog-close data-dialog-open="kurir-{{ $m->id }}" commandfor="kurir-{{ $m->id }}" command="show-modal">Ganti kurir</x-admin.button>@endif
                <x-admin.button variant="danger" data-dialog-close data-dialog-open="batal-{{ $m->id }}" commandfor="batal-{{ $m->id }}" command="show-modal">Batalkan Pertemuan</x-admin.button>
                <x-admin.button variant="primary" data-dialog-close data-dialog-open="ulang-{{ $m->id }}" commandfor="ulang-{{ $m->id }}" command="show-modal">Jadwalkan ulang</x-admin.button>
            @endif
        </div>
    </x-admin.dialog>
@endforeach

@if ($courierApplies)
    @foreach ($shown as $m)
        @continue($m->status !== MeetingStatus::Published || $m->date->setTimeFromTimeString($m->starts_at)->lte($now))
        @php $kr = \App\Domain\Scheduling\ScheduleCouriers::forMeeting($m, $courierDays, $courierOverrides); $dayRow = $courierDays->get($m->date->dayOfWeekIso); @endphp
        <x-admin.dialog :id="'kurir-'.$m->id" title="Ganti kurir">
            <form method="POST" action="{{ route('admin.jadwal.courier.meeting', [$school, $schedule, $m]) }}" class="flex flex-col gap-5" novalidate>
                @csrf
                @method('PUT')
                <p class="-mt-3 text-[14px] text-muted">{{ ($groupNames[$m->learning_group_id] ?? '') }}, {{ $m->date->translatedFormat('l j F Y') }}</p>
                <x-admin.field label="Kurir">
                    <select name="courier_id" class="admin-control">
                        <option value="">Belum ada kurir</option>
                        @foreach ($couriers as $c)<option value="{{ $c->id }}" @selected(($kr ? $courierOverrides->get($m->id)?->courier_id ?? $dayRow?->courier_id : null) === $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </x-admin.field>
                <div class="grid grid-cols-2 gap-3">
                    <x-admin.field label="Jam antar"><input type="time" name="delivery_time" class="admin-control" value="{{ $kr['delivery'] ?? '' }}"></x-admin.field>
                    <x-admin.field label="Jam jemput"><input type="time" name="pickup_time" class="admin-control" value="{{ $kr['pickup'] ?? '' }}"></x-admin.field>
                </div>
                <x-admin.field label="Alasan (opsional)"><input name="note" maxlength="255" class="admin-control"></x-admin.field>
                <div class="flex justify-end gap-2 max-md:flex-col-reverse">
                    <x-admin.button data-dialog-close>Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Simpan</x-admin.button>
                </div>
            </form>
        </x-admin.dialog>
    @endforeach
@endif

{{-- Dialog jadwal ulang dan pembatalan per Pertemuan. --}}
@foreach ($shown as $m)
    @continue($m->status !== MeetingStatus::Published || $m->date->setTimeFromTimeString($m->starts_at)->lte($now))
    @php
        $mineR = $rescheduleMeetingId === $m->id;
        $mineC = $cancelMeetingId === $m->id;
        $label = ($groupNames[$m->learning_group_id] ?? '').', '.$m->date->translatedFormat('D, j M Y').' '.ClockTime::format($m->starts_at);
    @endphp

    <x-admin.dialog :id="'ulang-'.$m->id" title="Jadwalkan ulang Pertemuan" :open-on-load="$mineR">
        <form method="POST" action="{{ route('admin.jadwal.meetings.reschedule', [$school, $schedule, $m]) }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <p class="-mt-3 text-muted tabular-nums">{{ $label }}</p>
            @if ($mineR && $rescheduleBag->has('general'))<x-admin.alert>{{ $rescheduleBag->first('general') }}</x-admin.alert>@endif
            <p class="text-[13px] text-muted">Tanggal dan jam baru diperiksa dengan sepuluh pemeriksaan yang sama seperti penyusunan jadwal. Bila tidak lolos, tidak ada yang berubah.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field label="Tanggal baru" :error="$mineR && $rescheduleBag->has('date') ? $rescheduleBag->first('date') : null">
                    <input type="date" name="date" required class="admin-control tabular-nums" value="{{ $mineR ? old('date') : '' }}"
                           min="{{ $schedule->agreement->starts_on->toDateString() }}" max="{{ $schedule->agreement->ends_on->toDateString() }}">
                </x-admin.field>
                <x-admin.field label="Jam mulai baru" :error="$mineR && $rescheduleBag->has('starts_at') ? $rescheduleBag->first('starts_at') : null">
                    <input name="starts_at" required inputmode="numeric" placeholder="07.30" class="admin-control tabular-nums" value="{{ $mineR ? old('starts_at') : ClockTime::format($m->starts_at) }}">
                </x-admin.field>
            </div>
            <x-admin.field label="Alasan (boleh kosong)">
                <textarea name="reason" rows="2" maxlength="1000" class="admin-control h-auto py-2" placeholder="Misalnya: sekolah mengadakan ujian pada tanggal semula">{{ $mineR ? old('reason') : '' }}</textarea>
            </x-admin.field>
            <div class="flex justify-end gap-2 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Batal</x-admin.button>
                <x-admin.button type="submit" variant="primary" data-pending-label="Memeriksa…">Jadwalkan ulang</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>

    <x-admin.dialog :id="'batal-'.$m->id" title="Batalkan Pertemuan" :open-on-load="$mineC">
        <form method="POST" action="{{ route('admin.jadwal.meetings.cancel', [$school, $schedule, $m]) }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <p class="-mt-3 text-muted tabular-nums">{{ $label }}</p>
            @if ($mineC && $cancelBag->has('general'))<x-admin.alert>{{ $cancelBag->first('general') }}</x-admin.alert>@endif
            <p class="text-[13px] text-muted">Pertemuan yang dibatalkan tidak dihitung terhadap target dan tidak dapat diterbitkan kembali. Tentor yang ditugaskan menerima pemberitahuan.</p>
            <x-admin.field label="Kategori" :error="$mineC && $cancelBag->has('category') ? $cancelBag->first('category') : null">
                <select name="category" required class="admin-control">
                    @foreach (MeetingCancelCategory::cases() as $category)
                        <option value="{{ $category->value }}" @selected($mineC && old('category') === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="Uraian alasan" :error="$mineC && $cancelBag->has('reason') ? $cancelBag->first('reason') : null">
                <textarea name="reason" rows="2" required maxlength="1000" class="admin-control h-auto py-2">{{ $mineC ? old('reason') : '' }}</textarea>
            </x-admin.field>
            <x-admin.field label="Hasil koordinasi dengan sekolah" :error="$mineC && $cancelBag->has('coordination_result') ? $cancelBag->first('coordination_result') : null">
                <textarea name="coordination_result" rows="2" required maxlength="1000" class="admin-control h-auto py-2" placeholder="Misalnya: Kepala sekolah menyetujui dan tidak ada tanggal pengganti">{{ $mineC ? old('coordination_result') : '' }}</textarea>
            </x-admin.field>
            <div class="flex justify-end gap-2 max-md:flex-col-reverse">
                <x-admin.button data-dialog-close>Kembali</x-admin.button>
                <x-admin.button type="submit" variant="danger" data-pending-label="Membatalkan…">Batalkan Pertemuan</x-admin.button>
            </div>
        </form>
    </x-admin.dialog>
@endforeach
