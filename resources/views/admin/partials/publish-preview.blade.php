@php
    use App\Support\Format;

    $laptops = $preview['laptops'];
    $peakNeed = collect($laptops['dates'])->max('need') ?? 0;
    $laptopRows = collect($laptops['dates'])->filter(fn ($d) => $d['overlap'] || $d['need'] === $peakNeed)->values();
    $failedChecks = collect($preview['checks'])->sum('failed');
    $needsConfirm = $preview['unchecked_laptops'] > 0 && $schedule->laptop_check_confirmed_at === null;
    $shortfalls = collect($preview['targets'])->where('shortfall', '>', 0)->count();
@endphp

<section id="pratinjau" aria-labelledby="judul-pratinjau" class="mt-6 scroll-mt-6 rounded-card border border-line bg-white">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line p-5">
        <div class="min-w-0">
            <p class="text-[13px] text-muted">Pratinjau penerbitan</p>
            <h2 id="judul-pratinjau" class="mt-0.5 text-[20px] font-semibold leading-tight">{{ $school->name }}, {{ $schedule->periodLabel() }}</h2>
            <p class="mt-1 text-[13px] text-muted tabular-nums">
                <x-admin.status tone="neutral">{{ $schedule->status->label() }}</x-admin.status>,
                selesai disusun {{ Format::dateTime($schedule->completed_at) }} oleh {{ $schedule->completer?->name ?? 'sistem' }}.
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
            <div class="mx-5 mt-5 rounded-control border border-line bg-canvas px-4 py-3">
                <p class="font-semibold text-warning">Perlu tindakan sebelum terbit</p>
                <p class="mt-0.5 tabular-nums">
                    Jumlah laptop pada {{ $preview['unchecked_laptops'] }} Pertemuan Belum Diperiksa karena laptop Tersedia belum dicatat.
                    Pastikan sendiri jumlah laptop cukup, lalu konfirmasi.
                </p>
                @if ($needsConfirm)
                    <label class="mt-2 flex min-h-[44px] items-start gap-2.5">
                        <input type="checkbox" name="confirm_laptop_check" value="1" class="mt-1 size-4 accent-royal">
                        <span>Saya sudah mengetahui jumlah laptop Belum Diperiksa dan tetap menerbitkan.</span>
                    </label>
                @else
                    <p class="mt-2 text-[13px] text-muted tabular-nums">Dikonfirmasi {{ Format::dateTime($schedule->laptop_check_confirmed_at) }}.</p>
                @endif
            </div>
        @endif
    </form>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-8 p-5">
        {{-- Target --}}
        <section aria-labelledby="judul-target">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 id="judul-target" class="text-[15px] font-semibold">Pertemuan dibanding target program</h3>
                <p class="text-[13px] tabular-nums {{ $shortfalls > 0 ? 'text-warning' : 'text-muted' }}">
                    {{ $shortfalls > 0 ? $shortfalls.' kelompok di bawah target' : 'Semua kelompok memenuhi target' }}
                </p>
            </div>
            <x-admin.table :heads="['Kelompok', 'Program', 'Pertemuan', 'Keterangan']" class="mt-3">
                @forelse ($preview['targets'] as $t)
                    <tr>
                        <x-admin.td label="Kelompok" strong>{{ $t['group'] }}</x-admin.td>
                        <x-admin.td label="Program"><span title="{{ $t['program_name'] }}">{{ $t['program'] }}</span></x-admin.td>
                        <x-admin.td label="Pertemuan" class="whitespace-nowrap tabular-nums">{{ $t['count'] }} dari {{ $t['target'] ?: '–' }}</x-admin.td>
                        <x-admin.td label="Keterangan">
                            @if ($t['target'] === 0)
                                <span class="text-muted">Target program belum diisi</span>
                            @elseif ($t['shortfall'] > 0)
                                <span class="text-warning tabular-nums">Kurang {{ $t['shortfall'] }}</span>
                            @else
                                <span class="text-muted">Sesuai target</span>
                            @endif
                        </x-admin.td>
                    </tr>
                @empty
                    <tr><x-admin.td colspan="4">Belum ada baris kesepakatan.</x-admin.td></tr>
                @endforelse
            </x-admin.table>
        </section>

        {{-- Beban tentor --}}
        <section aria-labelledby="judul-beban">
            <h3 id="judul-beban" class="text-[15px] font-semibold">Pertemuan setiap tentor per pekan</h3>
            <p class="text-[13px] text-muted">Pekan ditandai tanggal Senin. Geser tabel ke samping untuk pekan berikutnya.</p>
            @if ($preview['tutor_weeks']['tutors'] === [])
                <p class="mt-3 text-muted">Belum ada tentor yang ditugaskan.</p>
            @else
                <div class="mt-3 overflow-x-auto rounded-card border border-line">
                    <table class="w-full border-collapse text-left tabular-nums">
                        <thead>
                            <tr class="border-b border-line">
                                <th class="sticky left-0 bg-white px-4 py-3 text-[13px] font-semibold text-muted">Tentor</th>
                                <th class="px-3 py-3 text-right text-[13px] font-semibold text-muted">Terbanyak</th>
                                @foreach ($preview['tutor_weeks']['weeks'] as $week)
                                    <th class="whitespace-nowrap px-3 py-3 text-right text-[13px] font-semibold text-muted">{{ Format::date($week, true) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($preview['tutor_weeks']['tutors'] as $tutor)
                                <tr>
                                    <th scope="row" class="sticky left-0 whitespace-nowrap bg-white px-4 py-3 text-[14px] font-medium">{{ $tutor['name'] }}</th>
                                    <td class="px-3 py-3 text-right font-semibold">{{ $tutor['max'] }}</td>
                                    @foreach ($preview['tutor_weeks']['weeks'] as $week)
                                        <td class="px-3 py-3 text-right {{ isset($tutor['counts'][$week]) ? '' : 'text-muted' }}">{{ $tutor['counts'][$week] ?? '–' }}</td>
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
            <h3 id="judul-laptop" class="text-[15px] font-semibold">Kebutuhan laptop per tanggal</h3>
            @if ($laptops['school_devices'])
                <p class="mt-1">Sekolah memakai perangkat sekolah, tidak memerlukan laptop Edukom.</p>
            @elseif ($laptops['dates'] === [])
                <p class="mt-1 text-muted">Belum ada Pertemuan.</p>
            @else
                <p class="text-[13px] text-muted tabular-nums">
                    {{ count($laptops['dates']) }} tanggal Pertemuan, kebutuhan tertinggi {{ $peakNeed }} laptop.
                    Ditampilkan tanggal dengan Pertemuan bertumpuk atau kebutuhan tertinggi. Laptop Tersedia belum dicatat.
                </p>
                <x-admin.table :heads="['Tanggal', 'Pukul', 'Kelompok', 'Dibutuhkan', 'Tersedia']" class="mt-3">
                    @foreach ($laptopRows as $d)
                        <tr>
                            <x-admin.td label="Tanggal" class="whitespace-nowrap tabular-nums">{{ \Illuminate\Support\Carbon::parse($d['date'])->locale('id')->translatedFormat('D, j M') }}</x-admin.td>
                            <x-admin.td label="Pukul" class="whitespace-nowrap tabular-nums">{{ $d['time'] }}@if ($d['overlap'])<span class="block text-[13px] text-muted">bertumpuk</span>@endif</x-admin.td>
                            <x-admin.td label="Kelompok">{{ implode(', ', $d['groups']) }}</x-admin.td>
                            <x-admin.td label="Dibutuhkan" class="font-semibold tabular-nums">{{ $d['need'] }}</x-admin.td>
                            <x-admin.td label="Tersedia" class="text-muted">Belum dicatat</x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>
            @endif
        </section>

        {{-- Pemeriksaan --}}
        <section aria-labelledby="judul-periksa">
            <h3 id="judul-periksa" class="text-[15px] font-semibold">Sepuluh pemeriksaan</h3>
            <p @class(['mt-1 tabular-nums', 'text-danger font-medium' => $failedChecks > 0])>
                {{ $preview['passed_meetings'] }} dari {{ $preview['total_meetings'] }} Pertemuan lolos.
                Pemeriksaan diulang saat Terbitkan.
            </p>
            <ul class="mt-3 divide-y divide-line rounded-card border border-line">
                @foreach ($preview['checks'] as $c)
                    <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3">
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
                        <span class="text-[13px] tabular-nums">
                            @if ($c['failed'] > 0)<span class="text-danger">{{ $c['failed'] }} Tidak Lolos</span>@endif
                            @if ($c['unchecked'] > 0)<span class="text-warning">{{ $c['unchecked'] }} Belum Diperiksa</span>@endif
                            @if ($c['failed'] === 0 && $c['unchecked'] === 0)<span class="text-muted">{{ $c['passed'] }} Lolos</span>@endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-line p-5 max-md:flex-col-reverse max-md:items-stretch">
        <x-admin.button data-dialog-open="kembalikan-draf" commandfor="kembalikan-draf" command="show-modal">Kembalikan ke Draf</x-admin.button>
        <x-admin.button type="submit" variant="primary" form="form-terbitkan" data-pending-label="Menerbitkan…">Terbitkan</x-admin.button>
    </div>
</section>

<x-admin.dialog id="kembalikan-draf" title="Kembalikan ke Draf" :open-on-load="$returnBag->any()">
    <form method="POST" action="{{ route('admin.jadwal.return', [$school, $schedule]) }}" class="flex flex-col gap-5" novalidate>
        @csrf
        <p class="-mt-3 text-muted">Seluruh Pertemuan kembali Draf dan dapat diubah. Konfirmasi laptop dihapus. Setelah diperbaiki, selesaikan penyusunan lagi.</p>
        <x-admin.field label="Catatan pengembalian" :error="$returnBag->has('note') ? $returnBag->first('note') : null">
            <textarea name="note" rows="4" maxlength="1000" required class="admin-control h-auto py-2.5" placeholder="Misalnya: jam Kelompok B bentrok dengan ujian sekolah 14 Des">{{ old('note') }}</textarea>
        </x-admin.field>
        <div class="flex justify-end gap-3 max-md:flex-col-reverse">
            <x-admin.button data-dialog-close>Batal</x-admin.button>
            <x-admin.button type="submit" variant="primary" data-pending-label="Mengembalikan…">Kembalikan ke Draf</x-admin.button>
        </div>
    </form>
</x-admin.dialog>
