<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f3f4f6; color: #1f2937; margin: 0; display: grid; place-items: center; min-height: 100vh; }
        main { background: #fff; max-width: 34rem; margin: 1rem; padding: 2rem; border-radius: .75rem; box-shadow: 0 1px 4px rgba(0, 0, 0, .1); }
        h1 { font-size: 1.25rem; margin: 0 0 .75rem; }
        p { line-height: 1.5; }
        code, pre { background: #f3f4f6; border-radius: .25rem; padding: .15rem .4rem; white-space: pre-wrap; word-break: break-word; }
        a { color: #b45309; }
    </style>
</head>
<body>
<main>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>
    @if ($hint)
        <p><strong>{{ $hint }}</strong></p>
    @endif
    @if ($detail)
        <pre>{{ $detail }}</pre>
    @endif
    <p><a href="javascript:location.reload()">Reintentar</a></p>
</main>
</body>
</html>
