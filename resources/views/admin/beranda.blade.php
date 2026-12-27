@php
    use App\Domain\Admin\AdminMenu;
    use App\Support\Format;

    // Empat menu paling sering dipakai Admin, urutan mengikuti kartu Akses Cepat di desain Stitch.
    $items = AdminMenu::items();
    $quickAccess = array_map(fn ($slug) => $items[$slug], ['tindak-lanjut', 'verifikasi-laporan', 'pengesahan-pengganti', 'koreksi-presensi']);
    // Ikon mengikuti desain v2 (bukan ikon sidebar).
    $quickIcons = ['tindak-lanjut' => 'assignment_late', 'verifikasi-laporan' => 'task_alt', 'pengesahan-pengganti' => 'how_to_reg', 'koreksi-presensi' => 'edit_calendar'];
    $quickNotes = [
        'tindak-lanjut' => 'Hal yang perlu ditinjau dari jadwal, presensi, dan aset',
        'verifikasi-laporan' => 'Periksa laporan Pertemuan dari tentor',
        'pengesahan-pengganti' => 'Tinjau izin tentor dan sahkan pengganti',
        'koreksi-presensi' => 'Putuskan pengajuan koreksi presensi',
    ];
    // Pintasan ke pekerjaan harian lain.
    $shortcuts = [
        ['label' => 'Jadwal', 'route' => 'admin.jadwal', 'icon' => 'calendar_month', 'note' => 'Susun dan terbitkan jadwal'],
        ['label' => 'Kesiapan Operasional', 'route' => 'admin.kesiapan-operasional', 'icon' => 'checklist', 'note' => 'Kesiapan perangkat dan lokasi Pertemuan'],
        ['label' => 'Verifikasi Dokumen', 'route' => 'admin.verifikasi-dokumen', 'icon' => 'description', 'note' => 'Antrean dokumen tentor yang menunggu diperiksa'],
        ['label' => 'Presensi', 'route' => 'admin.presensi', 'icon' => 'schedule', 'note' => 'Presensi tentor hari ini'],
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
    <div class="flex flex-col gap-8">
        <section aria-labelledby="data-induk" class="flex flex-col gap-3">
            <h2 id="data-induk" class="text-[16px] font-semibold">Data induk</h2>
            <ul class="grid grid-cols-2 overflow-hidden rounded-card border border-line bg-white md:grid-cols-4">
                @foreach ($summary as $card)
                    <li @class([
                        'border-line',
                        'border-r' => $loop->odd,
                        'border-b' => $loop->index < 2,
                        'md:border-b-0 md:border-r' => true,
                        'md:last:border-r-0' => true,
                    ])>
                        <a href="{{ route($card['route']) }}" class="flex h-full min-h-[44px] flex-col gap-1.5 p-4 transition-colors hover:bg-canvas md:gap-2 md:p-6">
                            <span class="text-[13px] text-muted md:text-[14px]">{{ $card['label'] }}</span>
                            <span class="text-[28px] font-semibold leading-none tabular-nums md:text-[32px]">{{ $card['value'] }}</span>
                            @if ($card['note'])
                                <span @class(['text-[12px] md:text-[13px]', 'text-warning' => $card['warn'], 'text-muted' => ! $card['warn']])>{{ $card['note'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,62fr)_minmax(0,38fr)]">
            <div class="flex min-w-0 flex-col gap-8">
                <section aria-labelledby="akses-cepat" class="flex flex-col gap-3">
                    <h2 id="akses-cepat" class="text-[16px] font-semibold">Akses cepat</h2>
                    <ul class="divide-y divide-line rounded-card border border-line bg-white">
                        @foreach ($quickAccess as $item)
                            <li>
                                <a href="{{ route('admin.'.$item['slug']) }}" class="flex min-h-[56px] items-center justify-between gap-3 px-4 py-2 transition-colors hover:bg-canvas md:px-5">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <x-icon :name="$quickIcons[$item['slug']]" class="!size-[18px] text-muted" />
                                        <span class="min-w-0">
                                            <span class="block text-[14px] font-medium">{{ $item['label'] }}</span>
                                            <span class="block text-[13px] text-muted">{{ $quickNotes[$item['slug']] ?? '' }}</span>
                                        </span>
                                    </span>
                                    <x-icon name="chevron_right" class="!size-[18px] text-muted" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section aria-labelledby="pintasan" class="flex flex-col gap-3">
                    <h2 id="pintasan" class="text-[16px] font-semibold">Pintasan lain</h2>
                    <ul class="divide-y divide-line rounded-card border border-line bg-white">
                        @foreach ($shortcuts as $shortcut)
                            <li>
                                <a href="{{ route($shortcut['route']) }}" class="flex min-h-[56px] items-center justify-between gap-3 px-4 py-2 transition-colors hover:bg-canvas md:px-5">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <x-icon :name="$shortcut['icon']" class="!size-[18px] text-muted" />
                                        <span class="min-w-0">
                                            <span class="block text-[14px] font-medium">{{ $shortcut['label'] }}</span>
                                            <span class="block text-[13px] text-muted">{{ $shortcut['note'] }}</span>
                                        </span>
                                    </span>
                                    <x-icon name="chevron_right" class="!size-[18px] text-muted" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <div class="flex min-w-0 flex-col gap-8">
                <section aria-labelledby="periode-penggajian" class="flex flex-col gap-3">
                    <h2 id="periode-penggajian" class="text-[16px] font-semibold">Periode penggajian</h2>
                    <div class="rounded-card border border-line bg-white px-4 py-4 md:px-5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[14px] font-medium tabular-nums">{{ \Illuminate\Support\Carbon::create($period['year'], $period['month'])->locale('id')->translatedFormat('F Y') }}</span>
                            <x-admin.status tone="neutral" class="text-[14px]">{{ $period['status_label'] }}</x-admin.status>
                        </div>
                        @unless ($period['exists'])
                            <p class="mt-1 text-[13px] text-muted">Belum ada periode tercatat; bulan ini dianggap terbuka.</p>
                        @endunless
                    </div>
                </section>

                <section aria-labelledby="kerja-sama" class="flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-4">
                        <h2 id="kerja-sama" class="text-[16px] font-semibold">Kerja sama berjalan</h2>
                        <span class="text-[13px] tabular-nums text-muted">{{ $overview['cooperations']['active'] }} aktif</span>
                    </div>
                    @if ($ending === [])
                        <p class="rounded-card border border-line bg-white px-5 py-4 text-muted">Belum ada kerja sama yang sedang berjalan.</p>
                    @else
                        <ul class="divide-y divide-line rounded-card border border-line bg-white">
                            @foreach ($ending as $cooperation)
                                <li>
                                    <a href="{{ route('admin.sekolah-mitra.show', $cooperation['school_id']) }}" class="flex min-h-[44px] items-center justify-between gap-4 px-4 py-4 transition-colors hover:bg-canvas md:px-5">
                                        <span class="flex min-w-0 flex-col gap-0.5">
                                            <span class="text-[14px] font-medium">{{ $cooperation['school_name'] }}</span>
                                            <span class="text-[13px] tabular-nums text-muted">{{ $cooperation['period_label'] }}</span>
                                        </span>
                                        <span class="flex shrink-0 flex-col items-end gap-0.5">
                                            <span class="text-[14px] font-medium tabular-nums">{{ Format::date($cooperation['end_date'], short: true) }}</span>
                                            <span class="text-[13px] tabular-nums text-muted">{{ $cooperation['days_left'] === 0 ? 'hari ini' : $cooperation['days_left'].' hari lagi' }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <p class="text-[13px] text-muted">Diurutkan dari yang paling dekat berakhir.</p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-layouts.admin>
