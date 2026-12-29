<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('services.legal.company') }}</title>
    <style>
        body { margin: 0; background: #f8fafc; color: #0f172a; font: 16px/1.7 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; }
        main { max-width: 760px; margin: 0 auto; padding: 48px 20px 80px; }
        h1 { font-size: 30px; line-height: 1.25; margin: 0 0 6px; }
        h2 { font-size: 19px; margin: 34px 0 8px; }
        p, li { color: #334155; }
        ul { padding-left: 22px; }
        a { color: #4f46e5; }
        .meta { color: #64748b; font-size: 14px; margin-bottom: 28px; }
        .summary { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 20px; font-size: 15px; }
        nav { margin-top: 48px; font-size: 14px; color: #64748b; }
    </style>
</head>
<body>
    <main>
        @yield('content')
        <nav>
            <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a> ·
            <a href="{{ route('legal.terms') }}">Syarat Layanan</a> ·
            {{ config('services.legal.company') }}
        </nav>
    </main>
</body>
</html>
