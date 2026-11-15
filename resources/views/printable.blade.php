<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        @page { size: A4; margin: 18mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px 16px; background: #f4f4f5; color: #18181b; font: 14px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .sheet { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #e4e4e7; border-radius: 12px; padding: 48px 56px; }
        .brand { font-size: 13px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #52525b; }
        h1 { margin: 28px 0 4px; font-size: 28px; line-height: 1.2; }
        .subtitle { margin: 0; color: #52525b; }
        .statement { margin: 32px 0; font-size: 15px; }
        .statement strong { font-weight: 600; }
        .parties { display: flex; justify-content: space-between; gap: 32px; margin: 32px 0; }
        .parties p { margin: 0; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 28px; }
        th, td { padding: 10px 0; border-bottom: 1px solid #e4e4e7; text-align: left; vertical-align: top; }
        th { width: 45%; font-weight: 500; color: #52525b; }
        td.amount, th.amount { text-align: right; }
        tr.total td { font-size: 16px; font-weight: 600; border-bottom: 0; }
        h2 { margin: 0 0 4px; font-size: 15px; }
        .muted { color: #71717a; font-size: 12px; }
        .footer { display: flex; justify-content: space-between; gap: 24px; margin-top: 40px; padding-top: 20px; border-top: 1px solid #e4e4e7; font-size: 12px; color: #52525b; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: 0; border-radius: 0; padding: 0; max-width: none; }
        }
    </style>
</head>
<body>
<main class="sheet">
    <div class="brand">{{ config('legal.brand') }}</div>
    @yield('content')
</main>
</body>
</html>
