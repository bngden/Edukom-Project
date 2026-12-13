<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $doc['title'] }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; margin: 24px; }
        table { border-collapse: collapse; width: 100%; margin-top: 12px; }
        th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; }
        th { background: #eee; }
        @media print { body { margin: 0; } }
    </style>
</head>
<body>
    <h1>{{ $doc['title'] }}</h1>
    <dl>
        @foreach ($doc['filters'] as [$k, $v])<dt style="display:inline"><strong>{{ $k }}:</strong></dt> <dd style="display:inline;margin:0 16px 0 0">{{ $v }}</dd>@endforeach
    </dl>
    <p>Diekspor oleh {{ $doc['exporter'] }} pada {{ $doc['at'] }}</p>
    @if ($doc['rows'] === [])
        <p>Tidak ada data pada penyaring ini.</p>
    @else
        <table>
            <thead><tr>@foreach ($doc['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($doc['rows'] as $r)<tr>@foreach ($r as $c)<td>{{ $c }}</td>@endforeach</tr>@endforeach</tbody>
        </table>
    @endif
</body>
</html>
