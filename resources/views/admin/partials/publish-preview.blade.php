@php
    use App\Support\Format;

    $laptops = $preview['laptops'];
    $peakNeed = collect($laptops['dates'])->max('need') ?? 0;
    $laptopRows = collect($laptops['dates'])->filter(fn ($d) => $d['overlap'] || $d['need'] === $peakNeed)->values();
    $failedChecks = collect($preview['checks'])->sum('failed');
    $needsConfirm = $preview['unchecked_laptops'] > 0 && $schedule->laptop_check_confirmed_at === null;
    $shortfalls = collect($preview['targets'])->where('shortfall', '>', 0)->count();
@endphp

<section id="pratinjau" aria-labelledby="judul-pratinjau" class="mt-6 scroll-mt-6 rounded-card border border-line">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line p-5">
        <div class="min-w-0">
            <p class="text-caption text-muted">Pratinjau penerbitan</p>
            <div class="mt-0.5 flex flex-wrap items-center gap-3">
                <h2 id="judul-pratinjau" class="text-title-sm font-semibold">{{ $school->name }}, {{ $schedule->periodLabel() }}</h2>
                <x-chip :tone="$schedule->status->tone()">{{ $schedule->status->label() }}</x-chip>
            </div>
            <p class="mt-1 max-w-[68ch] text-caption text-muted">
                Selesai disusun {{ Format::dateTime($schedule->completed_at) }} oleh {{ $schedule->completer?->name ?? 'sistem' }}.
                Periksa ringkasan di bawah, lalu terbitkan atau kembalikan ke Draf.
            </p>
        </div>
    </div>

    @if ($publishBag->any())
        <x-admin.alert class="mx-5 mt-5">{{ $publishBag->first('general') }}</x-admin.alert>
    @endif

    <form id="form-terbitkan" method="POST" action="{{ route('admin.jadwal.publish', [$school, $schedule]) }}">
        @csrf
        @if ($preview['unchecked_laptops'] > 0)
            <div class="mx-5 mt-5 rounded-control bg-warning-bg px-4 py-3">
                <p class="font-medium text-warning">Perlu tindakan sebelum terbit</p>
                <p class="mt-0.5">
                    Jumlah laptop pada {{ $preview['unchecked_laptops'] }} Pertemuan Belum Diperiksa karena laptop Tersedia belum dicatat.
                    Pastikan sendiri jumlah laptop cukup, lalu konfirmasi.
                </p>
                @if ($needsConfirm)
                    <label class="mt-2 flex items-start gap-2.5">
                        <input type="checkbox" name="confirm_laptop_check" value="1" class="mt-1 size-4 accent-royal">
                        <span>Saya sudah mengetahui jumlah laptop Belum Diperiksa dan tetap menerbitkan.</span>
                    </label>
                @else
                    <p class="mt-2 text-caption text-muted">Dikonfirmasi {{ Format::dateTime($schedule->laptop_check_confirmed_at) }}.</p>
                @endif
            </div>
        @endif
    </form>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-8 p-5">
        {{-- Target --}}
        <section aria-labelledby="judul-target">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 id="judul-target" class="font-semibold">Pertemuan dibanding target program</h3>
                <p class="text-caption {{ $shortfalls > 0 ? 'text-warning' : 'text-muted' }}">
                    {{ $shortfalls > 0 ? $shortfalls.' kelompok di bawah target' : 'Semua kelompok memenuhi target' }}
                </p>
            </div>
            <div class="mt-3 overflow-x-auto rounded-control border border-line">
                <table class="w-full text-left">
                    <thead class="bg-quiet text-caption text-muted">
                        <tr><th class="px-4 py-2 font-medium">Kelompok</th><th class="px-4 py-2 font-medium">Program</th><th class="px-4 py-2 text-right font-medium">Pertemuan</th><th class="px-4 py-2 font-medium">Keterangan</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($preview['targets'] as $t)
                            <tr class="border-t border-line">
                                <td class="px-4 py-2.5 whitespace-nowrap">{{ $t['group'] }}</td>
                                <td class="px-4 py-2.5"><span title="{{ $t['program_name'] }}">{{ $t['program'] }}</span></td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ $t['count'] }} dari {{ $t['target'] ?: '–' }}</td>
                                <td class="px-4 py-2.5 text-caption">
                                    @if ($t['target'] === 0)
                                        <span class="text-muted">Target program belum diisi</span>
                                    @elseif ($t['shortfall'] > 0)
                                        <span class="text-warning">Kurang {{ $t['shortfall'] }}</span>
                                    @else
                                        <span class="text-muted">Sesuai target</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-3 text-muted">Belum ada baris kesepakatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Beban tentor --}}
        <section aria-labelledby="judul-beban">
            <h3 id="judul-beban" class="font-semibold">Pertemuan setiap tentor per pekan</h3>
            <p class="text-caption text-muted">Pekan ditandai tanggal Senin. Geser tabel ke samping untuk pekan berikutnya.</p>
            @if ($preview['tutor_weeks']['tutors'] === [])
                <p class="mt-3 text-muted">Belum ada tentor yang ditugaskan.</p>
            @else
                <div class="mt-3 overflow-x-auto rounded-control border border-line">
                    <table class="w-full text-left">
                        <thead class="bg-quiet text-caption text-muted">
                            <tr>
                                <th class="sticky left-0 bg-quiet px-4 py-2 font-medium">Tentor</th>
                                <th class="px-3 py-2 text-right font-medium">Terbanyak</th>
                                @foreach ($preview['tutor_weeks']['weeks'] as $week)
                                    <th class="px-3 py-2 text-right font-medium whitespace-nowrap">{{ Format::date($week, true) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($preview['tutor_weeks']['tutors'] as $tutor)
                                <tr class="border-t border-line">
                                    <th scope="row" class="sticky left-0 bg-white px-4 py-2.5 font-normal whitespace-nowrap">{{ $tutor['name'] }}</th>
                                    <td class="px-3 py-2.5 text-right font-medium">{{ $tutor['max'] }}</td>
                                    @foreach ($preview['tutor_weeks']['weeks'] as $week)
                                        <td class="px-3 py-2.5 text-right {{ isset($tutor['counts'][$week]) ? '' : 'text-muted' }}">{{ $tutor['counts'][$week] ?? '–' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Laptop --}}
        <section aria-labelledby="judul-laptop">
            <h3 id="judul-laptop" class="font-semibold">Kebutuhan laptop per tanggal</h3>
            @if ($laptops['school_devices'])
                <p class="mt-1">Sekolah memakai perangkat sekolah, tidak memerlukan laptop Edukom.</p>
            @elseif ($laptops['dates'] === [])
                <p class="mt-1 text-muted">Belum ada Pertemuan.</p>
            @else
                <p class="text-caption text-muted">
                    {{ count($laptops['dates']) }} tanggal Pertemuan, kebutuhan tertinggi {{ $peakNeed }} laptop.
                    Ditampilkan tanggal dengan Pertemuan bertumpuk atau kebutuhan tertinggi. Laptop Tersedia belum dicatat.
                </p>
                <div class="mt-3 overflow-x-auto rounded-control border border-line">
                    <table class="w-full text-left">
                        <thead class="bg-quiet text-caption text-muted">
                            <tr><th class="px-4 py-2 font-medium">Tanggal</th><th class="px-4 py-2 font-medium">Pukul</th><th class="px-4 py-2 font-medium">Kelompok</th><th class="px-4 py-2 text-right font-medium">Dibutuhkan</th><th class="px-4 py-2 font-medium">Tersedia</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($laptopRows as $d)
                                <tr class="border-t border-line">
                                    <td class="px-4 py-2.5 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($d['date'])->locale('id')->translatedFormat('D, j M') }}</td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">{{ $d['time'] }}@if ($d['overlap'])<span class="block text-caption text-muted">bertumpuk</span>@endif</td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">{{ implode(', ', $d['groups']) }}</td>
                                    <td class="px-4 py-2.5 text-right font-medium">{{ $d['need'] }}</td>
                                    <td class="px-4 py-2.5 text-caption text-muted">Belum dicatat</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Pemeriksaan --}}
        <section aria-labelledby="judul-periksa">
            <h3 id="judul-periksa" class="font-semibold">Sepuluh pemeriksaan</h3>
            <p @class(['mt-1', 'text-danger font-medium' => $failedChecks > 0])>
                {{ $preview['passed_meetings'] }} dari {{ $preview['total_meetings'] }} Pertemuan lolos.
                Pemeriksaan diulang saat Terbitkan.
            </p>
            <ul class="mt-3 divide-y divide-line rounded-control border border-line">
                @foreach ($preview['checks'] as $c)
                    <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-2.5">
                        <span class="flex items-center gap-2">
                            @if ($c['failed'] > 0)
                                <x-icon name="error" class="size-[18px] text-danger" />
                            @elseif ($c['unchecked'] > 0)
                                <x-icon name="error" class="size-[18px] text-warning" />
                            @else
                                <x-icon name="check_circle" class="size-[18px] text-success" />
                            @endif
                            {{ $c['title'] }}
                        </span>
                        <span class="text-caption">
                            @if ($c['failed'] > 0)<span class="text-danger">{{ $c['failed'] }} Tidak Lolos</span>@endif
                            @if ($c['unchecked'] > 0)<span class="text-warning">{{ $c['unchecked'] }} Belum Diperiksa</span>@endif
                            @if ($c['failed'] === 0 && $c['unchecked'] === 0)<span class="text-muted">{{ $c['passed'] }} Lolos</span>@endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-line p-5">
        <button type="button" class="btn btn-secondary" data-dialog-open="kembalikan-draf" commandfor="kembalikan-draf" command="show-modal">Kembalikan ke Draf</button>
        <button type="submit" form="form-terbitkan" class="btn btn-primary" data-pending-label="Menerbitkan…">Terbitkan</button>
    </div>
</section>

<dialog id="kembalikan-draf" aria-labelledby="judul-kembalikan" @if ($returnBag->any()) data-open-on-load @endif
        class="m-auto w-[min(480px,calc(100vw-2rem))] rounded-[20px] p-0 backdrop:bg-ink/40">
    <form method="POST" action="{{ route('admin.jadwal.return', [$school, $schedule]) }}" class="flex flex-col gap-5 p-6" novalidate>
        @csrf
        <div>
            <h2 id="judul-kembalikan" class="text-[18px] leading-[26px] font-semibold">Kembalikan ke Draf</h2>
            <p class="text-muted">Seluruh Pertemuan kembali Draf dan dapat diubah. Konfirmasi laptop dihapus. Setelah diperbaiki, selesaikan penyusunan lagi.</p>
        </div>
        <label class="flex flex-col gap-1.5">
            <span class="font-medium">Catatan pengembalian</span>
            <textarea name="note" rows="4" maxlength="1000" required class="field h-auto py-2.5" placeholder="Misalnya: jam Kelompok B bentrok dengan ujian sekolah 14 Des">{{ old('note') }}</textarea>
            @if ($returnBag->has('note'))<span class="text-caption text-danger">{{ $returnBag->first('note') }}</span>@endif
        </label>
        <div class="flex justify-end gap-3">
            <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-primary" data-pending-label="Mengembalikan…">Kembalikan ke Draf</button>
        </div>
    </form>
</dialog>
