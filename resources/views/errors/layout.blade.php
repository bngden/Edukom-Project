<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Edukom</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f6f7fb; color: #1b1f2a; font-family: system-ui, sans-serif; }
        main { max-width: 440px; padding: 2rem; text-align: center; }
        .code { font-size: 3rem; font-weight: 700; color: #3a56c4; margin: 0; }
        h1 { font-size: 1.25rem; margin: .5rem 0; }
        p { color: #5b6275; line-height: 1.6; }
        a { display: inline-block; margin-top: 1rem; padding: .6rem 1.2rem; border-radius: 10px; background: #3a56c4; color: #fff; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
