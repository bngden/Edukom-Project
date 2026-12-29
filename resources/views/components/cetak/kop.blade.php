@props(['title', 'dicetak', 'landscape' => false])
{{-- Kop dan gaya cetak A4 bersama (template Laporan Cetak Edukom). Hanya tampil saat dicetak; layar biasa tidak berubah. --}}
<style>
    #cetak { display: none; }
    @media print {
        body *:not(:has(#cetak)):not(#cetak):not(#cetak *) { display: none !important; }
        body *:has(#cetak), body:has(#cetak) { display: block !important; position: static !important; width: auto !important; height: auto !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important; background: #fff !important; box-shadow: none !important; overflow: visible !important; transform: none !important; }
        #cetak { display: block; width: 100%; color: #111; font: 9.5pt/1.4 'Plus Jakarta Sans', system-ui, sans-serif; font-variant-numeric: tabular-nums; background: #fff; }
        #cetak .kop { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 8px; border-bottom: 2px solid #1E2A78; }
        #cetak .kop img { height: 34px; width: auto; }
        #cetak address { margin: 0; font-style: normal; text-align: right; font-size: 8.5pt; line-height: 1.35; color: #444; }
        #cetak h1 { margin: 14px 0 8px; font-size: 15pt; line-height: 1.25; font-weight: 400; }
        #cetak dl.meta { display: grid; grid-template-columns: max-content 1fr; gap: 1px 18px; margin: 0 0 14px; }
        #cetak dl.meta dt { color: #555; } #cetak dl.meta dd { margin: 0; }
        #cetak table { width: 100%; border-collapse: collapse; }
        #cetak thead { display: table-header-group; }
        #cetak th, #cetak td { padding: 6px; text-align: left; vertical-align: top; }
        #cetak thead th { font-size: 8.5pt; font-weight: 700; border-top: 1px solid #111; border-bottom: 1px solid #111; }
        #cetak tbody td { border-bottom: 1px solid #d9d9d9; }
        #cetak tr { break-inside: avoid; }
        #cetak tr.jumlah td { font-weight: 700; border-bottom: 1px solid #111; }
        #cetak .ttd { display: flex; justify-content: space-between; gap: 24px; margin-top: 28px; break-inside: avoid; }
        #cetak .ttd > div { min-width: 170px; text-align: center; } #cetak .ttd p { margin: 0; }
        #cetak .ttd .ruang { height: 56px; } #cetak .ttd .nama { border-top: 1px solid #111; padding-top: 3px; }
        @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: 14mm 14mm 16mm;
            @bottom-left { content: {!! json_encode($dicetak, JSON_UNESCAPED_UNICODE) !!}; font: 7.5pt 'Plus Jakarta Sans', sans-serif; color: #555; }
            @bottom-right { content: 'Halaman ' counter(page) ' dari ' counter(pages); font: 7.5pt 'Plus Jakarta Sans', sans-serif; color: #555; } }
    }
</style>
<header class="kop">
    <img src="{{ asset('favicon.svg') }}" alt="CV. Edukom Jaya Abadi">
    <address>
        <strong>CV. Edukom Jaya Abadi</strong><br>
        Kaliurang, Sumberagung, Kec. Moyudan, Kab. Sleman, D.I. Yogyakarta 55563<br>
        WhatsApp 0896-5061-6979, info@edukom.id
    </address>
</header>
<h1>{{ $title }}</h1>
