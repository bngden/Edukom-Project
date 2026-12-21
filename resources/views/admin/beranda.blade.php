@php
    use App\Domain\Admin\AdminMenu;
    use App\Support\Format;

    // Empat menu paling sering dipakai Admin, urutan mengikuti kartu Akses Cepat di desain Stitch.
    $items = AdminMenu::items();
    $quickAccess = array_map(fn ($slug) => $items[$slug], ['tindak-lanjut', 'verifikasi-laporan', 'pengesahan-pengganti', 'koreksi-presensi']);
    $quickNotes = [
        'tindak-lanjut' => 'Hal yang perlu ditinjau dari jadwal, presensi, dan aset',
        'verifikasi-laporan' => 'Periksa laporan Pertemuan dari tentor',
        'pengesahan-pengganti' => 'Tinjau izin tentor dan sahkan pengganti',
        'koreksi-presensi' => 'Putuskan pengajuan koreksi presensi',
    ];
    // Pintasan ke pekerjaan harian lain.
    $shortcuts = [
        ['label' => 'Jadwal', 'route' => 'admin.jadwal', 'icon' => 'event_available', 'note' => 'Susun dan terbitkan jadwal'],
        ['label' => 'Kesiapan Operasional', 'route' => 'admin.kesiapan-operasional', 'icon' => 'pin_drop', 'note' => 'Kesiapan perangkat dan lokasi Pertemuan'],
        ['label' => 'Verifikasi Dokumen', 'route' => 'admin.verifikasi-dokumen', 'icon' => 'description', 'note' => 'Antrean dokumen tentor yang menunggu diperiksa'],
        ['label' => 'Presensi', 'route' => 'admin.presensi', 'icon' => 'event_available', 'note' => 'Presensi tentor hari ini'],
    ];

    // Ringkasan Data Induk (TA0.1): hanya data yang sudah ada; tiap kartu menautkan ke menunya.
    $summary = [
        ['label' => 'Sekolah mitra aktif', 'value' => $overview['schools']['active'], 'route' => 'admin.sekolah-mitra',
            'note' => $overview['schools']['without_active_cooperation']
                ? $overview['schools']['without_active_cooperation'].' tanpa kerja sama berjalan'
                : ($overview['schools']['inactive'] ? $overview['schools']['inactive'].' nonaktif' : null),
            'warn' => $overview['schools']['without_active_cooperation'] > 0],
        ['label' => 'Siswa aktif hari ini', 'value' => $overview['students']['active'], 'route' => 'admin.peserta-kelas',
            'note' => $overview['students']['pending_validation'] ? $overview['students']['pending_validation'].' menunggu validasi' : null,
            'warn' => $overview['students']['pending_validation'] > 0],
        ['label' => 'Tentor aktif', 'value' => $overview['tutors']['active'], 'route' => 'admin.tentor',
            'note' => $overview['tutors']['inactive'] ? $overview['tutors']['inactive'].' nonaktif' : null,
            'warn' => false],
        ['label' => 'Kesepakatan Lengkap', 'value' => $overview['schedule_agreements']['complete'], 'route' => 'admin.kesepakatan-kalender',
            'note' => $overview['schedule_agreements']['incomplete'] ? $overview['schedule_agreements']['incomplete'].' belum lengkap' : null,
            'warn' => $overview['schedule_agreements']['incomplete'] > 0],
    ];

    $period = $overview['payroll_period'];
    $ending = $overview['cooperations']['ending_soon'];
@endphp
<x-layouts.admin title="Beranda">
    <div class="grid gap-x-10 gap-y-8 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="flex min-w-0 flex-col gap-8">
            <section aria-labelledby="data-induk">
                <h2 id="data-induk" class="text-[16px] leading-6 font-semibold">Data induk</h2>
                <ul class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($summary as $card)
                        <li>
                            <a href="{{ route($card['route']) }}"
                               class="flex h-full flex-col rounded-card border border-line px-5 py-4 transition-colors hover:border-royal hover:bg-royal-50">
                                <span class="text-caption text-muted">{{ $card['label'] }}</span>
                                <span class="mt-1 text-[28px] leading-9 font-semibold tabular-nums">{{ $card['value'] }}</span>
                                @if ($card['note'])
                                    <span @class(['mt-1 text-caption', 'text-warning' => $card['warn'], 'text-muted' => ! $card['warn']])>{{ $card['note'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="akses-cepat">
                <h2 id="akses-cepat" class="text-[16px] leading-6 font-semibold">Akses cepat</h2>
                <ul class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($quickAccess as $item)
                        <li>
                            <a href="{{ route('admin.'.$item['slug']) }}"
                               class="flex items-start gap-3 rounded-card border border-line px-5 py-4 transition-colors hover:border-royal hover:bg-royal-50">
                                <x-icon :name="$item['icon']" class="mt-0.5 size-5 text-muted" />
                                <span class="min-w-0">
                                    <span class="block font-medium">{{ $item['label'] }}</span>
                                    <span class="block text-caption text-muted">{{ $quickNotes[$item['slug']] ?? '' }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="pintasan" class="border-t border-line pt-6">
                <h2 id="pintasan" class="text-[16px] leading-6 font-semibold">Pintasan lain</h2>
                <ul class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($shortcuts as $shortcut)
                        <li>
                            <a href="{{ route($shortcut['route']) }}"
                               class="flex items-start gap-3 rounded-card border border-line px-5 py-4 transition-colors hover:border-royal hover:bg-royal-50">
                                <x-icon :name="$shortcut['icon']" class="mt-0.5 size-5 text-muted" />
                                <span class="min-w-0">
                                    <span class="block font-medium">{{ $shortcut['label'] }}</span>
                                    <span class="block text-caption text-muted">{{ $shortcut['note'] }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="flex flex-col gap-8">
            <section aria-labelledby="periode-penggajian">
                <h2 id="periode-penggajian" class="text-[16px] leading-6 font-semibold">Periode penggajian</h2>
                <div class="mt-3 rounded-card border border-line px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-medium">{{ \Illuminate\Support\Carbon::create($period['year'], $period['month'])->locale('id')->translatedFormat('F Y') }}</p>
                        <x-chip :tone="$period['status'] === 'open' ? 'info' : 'neutral'">{{ $period['status_label'] }}</x-chip>
                    </div>
                    @unless ($period['exists'])
                        <p class="mt-1 text-caption text-muted">Belum ada periode tercatat; bulan ini dianggap terbuka.</p>
                    @endunless
                </div>
            </section>

            <section aria-labelledby="kerja-sama">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 id="kerja-sama" class="text-[16px] leading-6 font-semibold">Kerja sama berjalan</h2>
                    <span class="text-caption text-muted">{{ $overview['cooperations']['active'] }} aktif</span>
                </div>
                @if ($ending === [])
                    <p class="mt-3 rounded-card border border-line px-5 py-4 text-muted">Belum ada kerja sama yang sedang berjalan.</p>
                @else
                    <ul class="mt-3 divide-y divide-line rounded-card border border-line">
                        @foreach ($ending as $cooperation)
                            <li>
                                <a href="{{ route('admin.sekolah-mitra.show', $cooperation['school_id']) }}" class="flex flex-col px-5 py-3 hover:bg-quiet">
                                    <span class="font-medium">{{ $cooperation['school_name'] }}</span>
                                    <span class="text-caption text-muted">
                                        {{ $cooperation['period_label'] }} · berakhir {{ Format::date($cooperation['end_date'], short: true) }}
                                        ({{ $cooperation['days_left'] === 0 ? 'hari ini' : $cooperation['days_left'].' hari lagi' }})
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-caption text-muted">Diurutkan dari yang paling dekat berakhir.</p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
