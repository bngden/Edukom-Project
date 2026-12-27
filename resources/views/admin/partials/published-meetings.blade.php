@php
    use App\Domain\Calendar\ClockTime;
    use App\Enums\MeetingCancelCategory;
    use App\Enums\MeetingStatus;

    $rescheduleBag = $errors->getBag('reschedule');
    $cancelBag = $errors->getBag('cancel');
    $groupNames = collect($board['rows'])->mapWithKeys(fn ($r) => [$r['group']['id'] => $r['group']['name']]);
    $programCodes = collect($board['rows'])->mapWithKeys(fn ($r) => [$r['program']['id'] => $r['program']['code']]);
    $items = $board['meetings']->sortBy(fn ($m) => $m->date->toDateString().$m->starts_at)->values();
    $now = now();
    $shown = $items->take(300);
    $rescheduleMeetingId = $rescheduleBag->any() ? (int) $rescheduleBag->first('meeting_id') : null;
    $cancelMeetingId = $cancelBag->any() ? (int) $cancelBag->first('meeting_id') : null;
@endphp

{{-- Pertemuan Terbit: jadwalkan ulang atau batalkan satu Pertemuan (AD-09). --}}
<section id="pertemuan-terbit" aria-labelledby="judul-pertemuan-terbit" class="mt-8 scroll-mt-6">
    <h2 id="judul-pertemuan-terbit" class="font-semibold">Pertemuan</h2>
    <p class="text-caption text-muted">
        Jadwalkan ulang bila sekolah meniadakan Pertemuan dan ada tanggal pengganti; Pertemuan tetap sama sehingga hitungan terhadap target tidak berkurang.
        Batalkan bila tidak diganti. Pertemuan yang sudah dimulai tidak diubah sampai presensi dan laporan Pertemuan tersedia.
    </p>

    <div class="mt-3 overflow-x-auto rounded-card border border-line">
        <table class="w-full text-left max-sm:block">
            <thead class="bg-quiet text-caption text-muted max-sm:sr-only">
                <tr>
                    <th class="px-4 py-2.5 font-medium">Tanggal</th>
                    <th class="px-4 py-2.5 font-medium">Jam</th>
                    <th class="px-4 py-2.5 font-medium">Kelompok</th>
                    <th class="px-4 py-2.5 font-medium">Status</th>
                    <th class="px-4 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="max-sm:block">
                @foreach ($shown as $m)
                    @php
                        $cancelled = $m->status === MeetingStatus::Cancelled;
                        $started = $m->date->setTimeFromTimeString($m->starts_at)->lte($now);
                        $changeable = $m->status === MeetingStatus::Published && ! $started;
                        $last = $m->reschedules->first();
                    @endphp
                    <tr class="border-t border-line align-top first:border-t-0 sm:first:border-t max-sm:flex max-sm:flex-wrap max-sm:items-center max-sm:gap-x-3 max-sm:gap-y-1 max-sm:px-4 max-sm:py-3 {{ $cancelled ? 'text-muted' : '' }}">
                        <td class="whitespace-nowrap sm:px-4 sm:py-2.5 max-sm:font-medium {{ $cancelled ? 'line-through' : '' }}">{{ $m->date->translatedFormat('D, j M Y') }}</td>
                        <td class="whitespace-nowrap sm:px-4 sm:py-2.5 max-sm:text-muted">{{ ClockTime::format($m->starts_at) }}–{{ ClockTime::format($m->ends_at) }}</td>
                        <td class="sm:px-4 sm:py-2.5">
                            {{ $groupNames[$m->learning_group_id] ?? '' }}
                            <span class="text-caption text-muted">{{ $programCodes[$m->program_id] ?? '' }}</span>
                        </td>
                        <td class="sm:px-4 sm:py-2.5">
                            <x-chip :tone="$m->status->tone()">{{ $m->status->label() }}</x-chip>
                            @if ($cancelled)
                                <p class="mt-1 text-caption">{{ $m->cancel_category?->label() }}: {{ $m->cancel_reason }}</p>
                                <p class="text-caption">Koordinasi: {{ $m->coordination_result }}</p>
                            @elseif ($last)
                                <p class="mt-1 text-caption text-muted">Semula {{ $last->old_date->translatedFormat('D, j M Y') }} {{ ClockTime::format($last->old_starts_at) }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap sm:px-4 sm:py-2.5 sm:text-right max-sm:basis-full">
                            @if ($changeable)
                                <button type="button" data-dialog-open="ulang-{{ $m->id }}" commandfor="ulang-{{ $m->id }}" command="show-modal" class="btn h-9 px-3 text-caption text-royal hover:bg-royal-50">Jadwalkan ulang</button>
                                <button type="button" data-dialog-open="batal-{{ $m->id }}" commandfor="batal-{{ $m->id }}" command="show-modal" class="btn h-9 px-3 text-caption text-danger hover:bg-danger-bg">Batalkan</button>
                            @elseif ($m->status === MeetingStatus::Published)
                                <span class="text-caption text-muted">Sudah dimulai</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($items->count() > $shown->count())
        <p class="mt-2 text-caption text-muted">Menampilkan {{ $shown->count() }} dari {{ $items->count() }} Pertemuan (diurutkan menurut tanggal).</p>
    @endif
</section>

{{-- Dialog jadwal ulang dan pembatalan per Pertemuan. --}}
@foreach ($shown as $m)
    @continue($m->status !== MeetingStatus::Published || $m->date->setTimeFromTimeString($m->starts_at)->lte($now))
    @php
        $mineR = $rescheduleMeetingId === $m->id;
        $mineC = $cancelMeetingId === $m->id;
        $label = ($groupNames[$m->learning_group_id] ?? '').', '.$m->date->translatedFormat('D, j M Y').' '.ClockTime::format($m->starts_at);
    @endphp

    <dialog id="ulang-{{ $m->id }}" aria-labelledby="judul-ulang-{{ $m->id }}" @if ($mineR) data-open-on-load @endif
            class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.jadwal.meetings.reschedule', [$school, $schedule, $m]) }}" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <div>
                <h2 id="judul-ulang-{{ $m->id }}" class="text-[18px] leading-[26px] font-semibold">Jadwalkan ulang Pertemuan</h2>
                <p class="text-muted">{{ $label }}</p>
            </div>
            @if ($mineR && $rescheduleBag->has('general'))<x-admin.alert>{{ $rescheduleBag->first('general') }}</x-admin.alert>@endif
            <p class="text-caption text-muted">Tanggal dan jam baru diperiksa dengan sepuluh pemeriksaan yang sama seperti penyusunan jadwal. Bila tidak lolos, tidak ada yang berubah.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Tanggal baru</span>
                    <input type="date" name="date" required class="field" value="{{ $mineR ? old('date') : '' }}"
                           min="{{ $schedule->agreement->starts_on->toDateString() }}" max="{{ $schedule->agreement->ends_on->toDateString() }}">
                    @if ($mineR && $rescheduleBag->has('date'))<span class="text-caption text-danger">{{ $rescheduleBag->first('date') }}</span>@endif
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="font-medium">Jam mulai baru</span>
                    <input name="starts_at" required inputmode="numeric" placeholder="07.30" class="field" value="{{ $mineR ? old('starts_at') : ClockTime::format($m->starts_at) }}">
                    @if ($mineR && $rescheduleBag->has('starts_at'))<span class="text-caption text-danger">{{ $rescheduleBag->first('starts_at') }}</span>@endif
                </label>
            </div>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Alasan <span class="font-normal text-muted">(boleh kosong)</span></span>
                <textarea name="reason" rows="2" maxlength="1000" class="field h-auto py-2" placeholder="Misalnya: sekolah mengadakan ujian pada tanggal semula">{{ $mineR ? old('reason') : '' }}</textarea>
            </label>
            <div class="flex justify-end gap-2">
                <button type="button" data-dialog-close class="btn btn-secondary">Batal</button>
                <button type="submit" class="btn btn-primary" data-pending-label="Memeriksa…">Jadwalkan ulang</button>
            </div>
        </form>
    </dialog>

    <dialog id="batal-{{ $m->id }}" aria-labelledby="judul-batal-{{ $m->id }}" @if ($mineC) data-open-on-load @endif
            class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
        <form method="POST" action="{{ route('admin.jadwal.meetings.cancel', [$school, $schedule, $m]) }}" class="flex flex-col gap-4 p-6" novalidate>
            @csrf
            <div>
                <h2 id="judul-batal-{{ $m->id }}" class="text-[18px] leading-[26px] font-semibold">Batalkan Pertemuan</h2>
                <p class="text-muted">{{ $label }}</p>
            </div>
            @if ($mineC && $cancelBag->has('general'))<x-admin.alert>{{ $cancelBag->first('general') }}</x-admin.alert>@endif
            <p class="text-caption text-muted">Pertemuan yang dibatalkan tidak dihitung terhadap target dan tidak dapat diterbitkan kembali. Tentor yang ditugaskan menerima pemberitahuan.</p>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Kategori</span>
                <select name="category" required class="field">
                    @foreach (MeetingCancelCategory::cases() as $category)
                        <option value="{{ $category->value }}" @selected($mineC && old('category') === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
                @if ($mineC && $cancelBag->has('category'))<span class="text-caption text-danger">{{ $cancelBag->first('category') }}</span>@endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Uraian alasan</span>
                <textarea name="reason" rows="2" required maxlength="1000" class="field h-auto py-2">{{ $mineC ? old('reason') : '' }}</textarea>
                @if ($mineC && $cancelBag->has('reason'))<span class="text-caption text-danger">{{ $cancelBag->first('reason') }}</span>@endif
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="font-medium">Hasil koordinasi dengan sekolah</span>
                <textarea name="coordination_result" rows="2" required maxlength="1000" class="field h-auto py-2" placeholder="Misalnya: Kepala sekolah menyetujui dan tidak ada tanggal pengganti">{{ $mineC ? old('coordination_result') : '' }}</textarea>
                @if ($mineC && $cancelBag->has('coordination_result'))<span class="text-caption text-danger">{{ $cancelBag->first('coordination_result') }}</span>@endif
            </label>
            <div class="flex justify-end gap-2">
                <button type="button" data-dialog-close class="btn btn-secondary">Kembali</button>
                <button type="submit" class="btn btn-danger" data-pending-label="Membatalkan…">Batalkan Pertemuan</button>
            </div>
        </form>
    </dialog>
@endforeach
