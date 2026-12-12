<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label perangkat</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; padding: 16px; color: #111; }
        .bar { display: flex; gap: 12px; align-items: center; margin-bottom: 16px; }
        .bar button, .bar a { font: inherit; padding: 8px 14px; border: 1px solid #333; border-radius: 8px; background: #fff; color: #111; text-decoration: none; cursor: pointer; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, 5.5cm); gap: 6px; }
        .label { width: 5.5cm; height: 3.2cm; border: 1px solid #999; border-radius: 4px; padding: 4px; display: flex; gap: 6px; align-items: center; break-inside: avoid; box-sizing: border-box; }
        .label svg { width: 2.4cm; height: 2.4cm; flex: none; }
        .code { font: 700 13px/1.2 ui-monospace, monospace; letter-spacing: .02em; }
        .meta { font-size: 10px; color: #333; margin-top: 2px; }
        @media print { .bar { display: none; } body { padding: 0; } .label { border-color: #000; } }
    </style>
</head>
<body>
    <div class="bar">
        <button type="button" onclick="window.print()">Cetak {{ $labels->count() }} label</button>
        <a href="{{ route('admin.inventaris') }}">Kembali ke Inventaris</a>
    </div>
    <div class="grid">
        @foreach ($labels as $label)
            <div class="label">
                {!! $label['svg'] !!}
                <div>
                    <div class="code">{{ $label['device']->asset_code }}</div>
                    <div class="meta">{{ $label['device']->type->name }}</div>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
