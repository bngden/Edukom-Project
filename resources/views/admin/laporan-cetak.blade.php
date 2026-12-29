@php
    // Orientasi mengikuti lebar tabel: banyak kolom → A4 landscape, selebihnya portrait.
    $landscape = count($doc['headers']) > 6;
    $total = count($doc['rows']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $doc['title'] }}</title>
    <style>
        :root { --indigo: #1E2A78; --jingga: #F26B3A; --krem: #F7F2EA; --garis: #E8E2D6; --tinta: #151A3A; --redup: #5C627D; }
        * { box-sizing: border-box; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: var(--krem); color: var(--tinta); font: 12px/1.45 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; font-variant-numeric: tabular-nums; }

        .toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 24px; background: #fff; border-bottom: 1px solid var(--garis); }
        .toolbar p { margin: 0; color: var(--redup); }
        .toolbar button { min-height: 40px; padding: 0 20px; border: 0; border-radius: 8px; background: var(--indigo); color: #fff; font: 600 14px/1 inherit; cursor: pointer; }

        .page { width: {{ $landscape ? '297mm' : '210mm' }}; max-width: 100%; min-height: {{ $landscape ? '210mm' : '297mm' }}; margin: 24px auto; padding: 14mm 14mm 18mm; background: #fff; border: 1px solid var(--garis); overflow-x: auto; }

        .kop { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 10px; border-bottom: 3px solid var(--indigo); }
        .kop img { height: 40px; width: auto; display: block; }
        .kop address { margin: 0; font-style: normal; text-align: right; font-size: 11px; line-height: 1.5; color: var(--redup); }
        .kop address strong { display: block; color: var(--tinta); font-size: 13px; }

        h1 { margin: 18px 0 12px; font-size: 18px; line-height: 24px; font-weight: 800; letter-spacing: -0.2px; text-transform: uppercase; text-align: center; }

        .filter { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 4px 24px; margin: 0 0 14px; padding: 8px 10px; border: 1px solid var(--garis); background: var(--krem); }
        .filter div { display: flex; gap: 6px; }
        .filter dt { color: var(--redup); }
        .filter dt::after { content: ':'; }
        .filter dd { margin: 0; font-weight: 600; }

        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        thead { display: table-header-group; }
        th, td { border: 1px solid #1f2430; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #E9E7F6; color: var(--indigo); font-weight: 700; text-transform: uppercase; font-size: 10px; letter-spacing: .3px; }
        td.no, th.no { width: 32px; text-align: center; }
        tbody tr:nth-child(even) td { background: #FBF9F4; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .kosong { padding: 24px; border: 1px dashed var(--garis); text-align: center; color: var(--redup); }

        .meta { margin: 10px 0 0; color: var(--redup); }
        .meta strong { color: var(--tinta); }

        .ttd { display: flex; justify-content: flex-end; margin-top: 28px; break-inside: avoid; page-break-inside: avoid; }
        .ttd div { width: 220px; text-align: center; }
        .ttd p { margin: 0; }
        .ttd .ruang { height: 64px; }
        .ttd .nama { border-top: 1px solid var(--tinta); padding-top: 4px; font-weight: 700; }

        .footer { display: none; }

        @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: 12mm 12mm 16mm;
            @bottom-right { content: 'Halaman ' counter(page) ' dari ' counter(pages); font: 10px 'Plus Jakarta Sans', sans-serif; color: #5C627D; } }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .page { width: auto; min-height: 0; margin: 0; padding: 0; border: 0; overflow: visible; }
            .footer { display: block; position: fixed; bottom: -10mm; left: 0; font-size: 10px; color: var(--redup); }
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
            <img src="{{ asset('images/landing/logo.svg') }}" alt="CV. Edukom Jaya Abadi">
            <address>
                <strong>CV. Edukom Jaya Abadi</strong>
                Kaliurang, Sumberagung, Kec. Moyudan, Kab. Sleman<br>
                D.I. Yogyakarta 55563 · info@edukom.id
            </address>
        </header>

        <h1>{{ $doc['title'] }}</h1>

        @if ($doc['filters'] !== [])
            <dl class="filter">
                @foreach ($doc['filters'] as [$k, $v])<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endforeach
            </dl>
        @endif

        @if ($doc['rows'] === [])
            <p class="kosong">Tidak ada data pada penyaring ini.</p>
        @else
            <table>
                <thead><tr><th class="no">No</th>@foreach ($doc['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                <tbody>@foreach ($doc['rows'] as $r)<tr><td class="no">{{ $loop->iteration }}</td>@foreach ($r as $c)<td>{{ $c }}</td>@endforeach</tr>@endforeach</tbody>
            </table>
            <p class="meta">Total <strong>{{ $total }}</strong> baris.</p>
        @endif

        <p class="meta">Diekspor oleh {{ $doc['exporter'] }} pada {{ $doc['at'] }}</p>

        <div class="ttd">
            <div>
                <p>Yogyakarta, {{ now()->translatedFormat('j F Y') }}<br>Mengetahui,</p>
                <div class="ruang"></div>
                <p class="nama">{{ $doc['exporter'] }}</p>
            </div>
        </div>

        <div class="footer">Dicetak oleh {{ $doc['exporter'] }} · {{ $doc['at'] }}</div>
    </main>
</body>
</html>
