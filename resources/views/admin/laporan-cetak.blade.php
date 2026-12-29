@php
    // Kolom Sekolah / Tahun ajaran yang nilainya sama di semua baris naik ke blok keterangan (sesuai template), bukan diulang di tabel.
    $headers = $doc['headers'];
    $rows = $doc['rows'];
    // Periode tanpa batas ('awal s.d. akhir') tidak informatif, jadi tidak ditampilkan.
    $meta = collect($doc['filters'])->reject(fn ($f) => $f[0] === 'Periode' && $f[1] === 'awal s.d. akhir')->map(fn ($f) => [$f[0], $f[1]])->values();
    foreach (['Sekolah', 'Tahun ajaran'] as $kolom) {
        $i = array_search($kolom, $headers, true);
        if ($i === false || $rows === []) {
            continue;
        }
        $nilai = collect($rows)->pluck($i)->unique();
        if ($nilai->count() === 1) {
            if (! $meta->contains(fn ($m) => $m[0] === $kolom)) {
                $meta->push([$kolom, (string) $nilai->first()]);
            }
            unset($headers[$i]);
            $rows = array_map(function ($r) use ($i) { unset($r[$i]); return array_values($r); }, $rows);
            $headers = array_values($headers);
        }
    }

    $title = $doc['title'];
    $grouped = isset($doc['groups']);
    $summary = $doc['summary'] ?? [];
    $landscape = in_array($title, ['Laporan Realisasi Pertemuan', 'Laporan Jadwal'], true) || count($headers) > 7;
    $padat = ! $grouped && count($headers) > 12;
    $total = count($rows);
    $jumlahLabel = $title === 'Laporan Peserta' ? 'Jumlah peserta' : 'Jumlah data';
    $dicetak = 'Dicetak oleh '.$doc['exporter'].', '.now()->translatedFormat('j F Y').' pukul '.now()->format('H.i');

    // Tanda tangan sesuai template per jenis laporan; jenis lain tanpa blok tanda tangan.
    $tentorNama = $meta->first(fn ($m) => $m[0] === 'Tentor')[1] ?? null;
    $ttd = match ($title) {
        'Jadwal Mengajar Resmi' => [['Mengetahui', 'Kepala Sekolah'], ['', 'Tentor', $tentorNama], ['', 'Pimpinan Edukom']],
        'Laporan Kelengkapan Dokumen Tentor' => [['', 'Tentor', $tentorNama], ['Yogyakarta, '.now()->translatedFormat('j F Y'), 'Admin Edukom', $doc['exporter']]],
        'Rekap Nilai Siswa' => [['', 'Pimpinan Edukom', 'Nama Pimpinan'], ['Mengetahui', 'Kepala Sekolah'], ['Yogyakarta, '.now()->translatedFormat('j F Y'), 'Tentor', $tentorNama]],
        'Rekap Portofolio Siswa' => [['Mengetahui', 'Kepala Sekolah'], ['Yogyakarta, '.now()->translatedFormat('j F Y'), 'Tentor', $tentorNama]],
        default => [],
    };

    $fontCss = '';
    foreach ([400, 700] as $w) {
        $f = glob(public_path("build/assets/plus-jakarta-sans-latin-{$w}-normal-*.woff2"))[0] ?? null;
        if ($f) {
            $fontCss .= "@font-face{font-family:'Plus Jakarta Sans';font-weight:{$w};src:url('".asset('build/assets/'.basename($f))."') format('woff2');}\n";
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        {!! $fontCss !!}
        :root { --indigo: #1E2A78; --tinta: #111; --redup: #555; --garis: #d9d9d9; --krem: #F7F2EA; }
        * { box-sizing: border-box; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: var(--krem); color: var(--tinta); font: 9.5pt/1.4 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; font-variant-numeric: tabular-nums; }

        .toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 24px; background: #fff; border-bottom: 1px solid #E8E2D6; font-size: 14px; }
        .toolbar p { margin: 0; color: var(--redup); }
        .toolbar button { min-height: 40px; padding: 0 20px; border: 0; border-radius: 8px; background: var(--indigo); color: #fff; font: 600 14px/1 inherit; cursor: pointer; }

        .page { width: {{ $landscape ? '297mm' : '210mm' }}; max-width: 100%; min-height: {{ $landscape ? '210mm' : '297mm' }}; margin: 24px auto; padding: 14mm; background: #fff; border: 1px solid #E8E2D6; overflow-x: auto; }

        .kop { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 8px; border-bottom: 2px solid #1E2A78; }
        .kop img { height: 34px; width: auto; display: block; }
        .kop address { margin: 0; font-style: normal; text-align: right; font-size: 8.5pt; line-height: 1.35; color: #444; }
        .kop address strong { color: var(--tinta); font-weight: 700; }

        h1 { margin: 14px 0 8px; font-size: 15pt; line-height: 1.25; font-weight: 400; text-align: left; }

        dl.meta { display: grid; grid-template-columns: max-content 1fr; gap: 1px 18px; margin: 0 0 14px; }
        dl.meta dt { color: var(--redup); }
        dl.meta dd { margin: 0; }

        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th, td { padding: 6px; text-align: left; vertical-align: top; border: 0; }
        thead th { font-size: 8.5pt; font-weight: 700; border-top: 1px solid var(--tinta); border-bottom: 1px solid var(--tinta); }
        tbody td { border-bottom: 1px solid var(--garis); }
        tr.jumlah td { font-weight: 700; border-top: 1px solid var(--garis); border-bottom: 1px solid var(--tinta); }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .no { width: 34px; }
        @if ($padat)
        table { font-size: 7.5pt; } th, td { padding: 3px 2px; text-align: center; } th:nth-child(2), td:nth-child(2) { text-align: left; white-space: nowrap; }
        th:nth-last-child(3), td:nth-last-child(3) { border-left: 1px solid var(--tinta); }
        td { font-weight: 600; }
        @endif
        table.nilai { font-size: 8pt; } table.nilai th, table.nilai td { padding: 3px 4px; } table.nilai .c { text-align: center; }
        table.nilai thead th { border: 1px solid var(--tinta); } table.nilai td { border: 1px solid var(--garis); }
        tr.ringkas td { font-weight: 700; border-top: 1px solid var(--tinta); }
        .kosong { padding: 24px 0; border-top: 1px solid var(--tinta); border-bottom: 1px solid var(--tinta); color: var(--redup); }
        .oleh { margin: 10px 0 0; color: var(--redup); font-size: 8pt; }

        .ttd { display: flex; justify-content: space-between; gap: 24px; margin-top: 28px; break-inside: avoid; page-break-inside: avoid; }
        .ttd > div { min-width: 170px; text-align: center; }
        .ttd p { margin: 0; }
        .ttd .tgl { color: var(--redup); }
        .ttd .ruang { height: 56px; }
        .ttd .nama { border-top: 1px solid var(--tinta); padding-top: 3px; }

        @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: 14mm 14mm 16mm;
            @bottom-left { content: {!! json_encode($dicetak, JSON_UNESCAPED_UNICODE) !!}; font: 7.5pt 'Plus Jakarta Sans', sans-serif; color: #555; }
            @bottom-right { content: 'Halaman ' counter(page) ' dari ' counter(pages); font: 7.5pt 'Plus Jakarta Sans', sans-serif; color: #555; } }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .page { width: auto; min-height: 0; margin: 0; padding: 0; border: 0; overflow: visible; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <p>Pratinjau cetak · {{ $landscape ? 'A4 lanskap' : 'A4 potret' }}</p>
        <button type="button" onclick="window.print()">Cetak</button>
    </div>

    <main class="page">
        <header class="kop">
            <img src="{{ asset('favicon.svg') }}" alt="CV. Edukom Jaya Abadi">
            <address>
                <strong>CV. Edukom Jaya Abadi</strong><br>
                Kaliurang, Sumberagung, Kec. Moyudan, Kab. Sleman, D.I. Yogyakarta 55563<br>
                WhatsApp 0896-5061-6979, info@edukom.id
            </address>
        </header>

        <h1>{{ $title }}</h1>

        @if ($meta->isNotEmpty())
            <dl class="meta">
                @foreach ($meta as [$k, $v])<dt>{{ $k }}</dt><dd>{{ $v }}</dd>@endforeach
            </dl>
        @endif

        @if ($rows === [])
            <p class="kosong">Tidak ada data pada penyaring ini.</p>
        @else
            @if ($grouped)
                {{-- Rekap Nilai Siswa: header dua baris seperti template (Ulangan Harian, Nilai Praktik, UTS, PAS, Nilai Akhir). --}}
                @php $sub = collect($headers)->slice(2)->values(); $pos = 0; @endphp
                <table class="nilai">
                    <thead>
                        <tr>
                            <th rowspan="2" class="no">No</th><th rowspan="2">Nama siswa</th><th rowspan="2">Kelompok</th>
                            @foreach ($doc['groups'] as [$label, $span])@if ($span > 0)<th colspan="{{ $span }}" class="c">{{ $label }}</th>@endif @endforeach
                        </tr>
                        <tr>
                            @foreach ($doc['groups'] as $gi => [$label, $span])
                                @for ($i = 0; $i < $span; $i++)<th class="c">{{ $gi < 2 ? preg_replace('/^(Teori|Praktik) /', '', $sub[$pos]) : '' }}</th>@php $pos++; @endphp @endfor
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)<tr><td class="no">{{ $loop->iteration }}</td>@foreach ($r as $ci => $c)<td @class(['c' => $ci > 1])>{{ $c }}</td>@endforeach</tr>@endforeach
                        @foreach ($summary as $r)<tr class="ringkas"><td></td><td colspan="2">{{ $r[0] }}</td>@foreach (array_slice($r, 2) as $c)<td class="c">{{ $c }}</td>@endforeach</tr>@endforeach
                    </tbody>
                </table>
            @else
            <table>
                <thead><tr><th class="no">No</th>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($rows as $r)<tr><td class="no">{{ $loop->iteration }}</td>@foreach ($r as $c)<td>{{ $c }}</td>@endforeach</tr>@endforeach
                    <tr class="jumlah"><td colspan="{{ count($headers) }}">{{ $jumlahLabel }}</td><td>{{ $total }}</td></tr>
                </tbody>
            </table>
            @endif
        @endif

        @if ($title === 'Rekap Absen Siswa' && $rows !== [])
            <p class="oleh">. = hadir, S = sakit, I = izin, A = tanpa keterangan; sel kosong = tidak ada pertemuan.</p>
        @endif
        <p class="oleh">Diekspor oleh {{ $doc['exporter'] }} pada {{ $doc['at'] }}</p>

        @if ($ttd !== [])
            <div class="ttd">
                @foreach ($ttd as $t)
                    <div>
                        <p class="tgl">{{ $t[0] ?: "\u{00a0}" }}</p>
                        <p>{{ $t[1] }}</p>
                        <div class="ruang"></div>
                        <p class="nama">{{ ($t[2] ?? null) ?: "\u{00a0}" }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </main>
</body>
</html>
