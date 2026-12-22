<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') — Comuna de Cañada Rosquín</title>
    <link rel="icon" href="{{ asset('favicon.png') }}">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; font-family: system-ui, -apple-system, "Segoe UI", Arial, sans-serif; line-height: 1.5; background: #f3f4f6; color: #111827; }
        main { max-width: 640px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 1px 4px rgb(0 0 0 / .1); }
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; font-weight: 600; }
        .brand img { width: 40px; height: 40px; }
        h1 { font-size: 1.4rem; margin: 0 0 8px; }
        h2 { font-size: 1.05rem; margin: 28px 0 8px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
        label { display: block; margin: 12px 0 4px; font-weight: 500; }
        input[type=text], input[type=email], input[type=tel], input[type=file] { width: 100%; padding: 10px; font: inherit; border: 1px solid #9ca3af; border-radius: 8px; background: #fff; }
        input[aria-invalid=true] { border-color: #b91c1c; }
        .help { display: block; color: #4b5563; font-size: .875rem; }
        .error { display: block; color: #b91c1c; font-size: .875rem; }
        .alert { border: 1px solid #b91c1c; background: #fef2f2; color: #991b1b; border-radius: 8px; padding: 12px; margin: 16px 0; }
        .consent { display: flex; gap: 10px; align-items: flex-start; font-weight: normal; }
        .consent input { margin-top: 5px; }
        .notice { font-size: .875rem; color: #374151; background: #f9fafb; border-radius: 8px; padding: 12px; }
        .trap { position: absolute; left: -9999px; }
        button { margin-top: 24px; width: 100%; padding: 14px; font: inherit; font-weight: 600; color: #fff; background: #1d4ed8; border: 0; border-radius: 8px; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } main { box-shadow: none; } button { display: none; } }
    </style>
    @stack('styles')
</head>
<body>
<main>
    <div class="brand"><img src="{{ asset('favicon.png') }}" alt=""> Comuna de Cañada Rosquín</div>
    @yield('content')
</main>
</body>
</html>
