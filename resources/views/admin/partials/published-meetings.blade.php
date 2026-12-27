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
<section id="pertemuan-terbit" aria-labelledby="judul-pertemuan-terbit" class="mt-6 scroll-mt-6">
    <h2 id="judul-pertemuan-terbit" class="text-[16px] font-semibold">Pertemuan</h2>
    <p class="text-[13px] text-muted">
        Jadwalkan ulang bila sekolah meniadakan Pertemuan dan ada tanggal pengganti; Pertemuan tetap sama sehingga hitungan terhadap target tidak berkurang.
        Batalkan bila tidak diganti. Pertemuan yang sudah dimulai tidak diubah sampai presensi dan laporan Pertemuan tersedia.
    </p>

    <x-admin.table :heads="['Tanggal', 'Jam', 'Kelompok', 'Status', '']" class="mt-3">
        @foreach ($shown as $m)
            @php
                $cancelled = $m->status === MeetingStatus::Cancelled;
                $started = $m->date->setTimeFromTimeString($m->starts_at)->lte($now);
                $changeable = $m->status === MeetingStatus::Published && ! $started;
                $last = $m->reschedules->first();
            @endphp
            <tr class="align-top {{ $cancelled ? 'text-muted' : '' }}">
                <x-admin.td label="Tanggal" class="whitespace-nowrap tabular-nums {{ $cancelled ? 'line-through' : '' }}">{{ $m->date->translatedFormat('D, j M Y') }}</x-admin.td>
                <x-admin.td label="Jam" class="whitespace-nowrap tabular-nums">{{ ClockTime::format($m->starts_at) }}–{{ ClockTime::format($m->ends_at) }}</x-admin.td>
                <x-admin.td label="Kelompok" strong>
                    {{ $groupNames[$m->learning_group_id] ?? '' }}
                    <span class="font-mono text-[13px] font-normal text-muted">{{ $programCodes[$m->program_id] ?? '' }}</span>
                </x-admin.td>
                <x-admin.td label="Status">
                    <x-admin.status :tone="$cancelled ? 'danger' : ($m->status === MeetingStatus::Published ? 'success' : 'neutral')">{{ $m->status->label() }}</x-admin.status>
                    @if ($cancelled)
                        <p class="mt-1 text-[13px]">{{ $m->cancel_category?->label() }}: {{ $m->cancel_reason }}</p>
                        <p class="text-[13px]">Koordinasi: {{ $m->coordination_result }}</p>
                    @elseif ($last)
                        <p class="mt-1 text-[13px] text-muted tabular-nums">Semula {{ $last->old_date->translatedFormat('D, j M Y') }} {{ ClockTime::format($last->old_starts_at) }}</p>
                    @endif
                </x-admin.td>
                <x-admin.td label="" :actions="true" class="whitespace-nowrap">
                    @if ($changeable)
                        <div class="flex flex-wrap justify-end gap-x-4 max-md:justify-start">
                            <x-admin.button variant="link" class="min-h-[44px]" data-dialog-open="ulang-{{ $m->id }}" commandfor="ulang-{{ $m->id }}" command="show-modal">Jadwalkan ulang</x-admin.button>
                            <x-admin.button variant="link-danger" class="min-h-[44px]" data-dialog-open="batal-{{ $m->id }}" commandfor="batal-{{ $m->id }}" command="show-modal">Batalkan</x-admin.button>
                        </div>
                    @elseif ($m->status === MeetingStatus::Published)
                        <span class="text-[13px] text-muted">Sudah dimulai</span>
                    @endif
                </x-admin.td>
            </tr>
        @endforeach
    </x-admin.table>
    @if ($items->count() > $shown->count())
        <p class="mt-2 text-[13px] text-muted tabular-nums">Menampilkan {{ $shown->count() }} dari {{ $items->count() }} Pertemuan (diurutkan menurut tanggal).</p>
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
