<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') | Cleos</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f9fafb; color: #111827; margin: 0; }
        .caja { max-width: 460px; margin: 15vh auto; padding: 32px; background: #fff;
                border: 1px solid #e5e7eb; border-radius: 12px; text-align: center; }
        .codigo { font-size: 48px; font-weight: 700; color: #4f46e5; margin: 0; }
        h1 { font-size: 22px; margin: 8px 0; }
        p { color: #4b5563; }
        a { display: inline-block; margin-top: 16px; padding: 10px 18px; background: #4f46e5;
            color: #fff; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="caja">
        <p class="codigo">@yield('codigo')</p>
        <h1>@yield('titulo')</h1>
        <p>@yield('mensaje')</p>
        <a href="/">Volver al inicio</a>
    </div>
</body>
</html>