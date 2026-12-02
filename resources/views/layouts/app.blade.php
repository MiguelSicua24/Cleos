<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Cleos') | Centro Comercial Digital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="cabecera">
        <nav class="contenedor">
            <a href="{{ route('home') }}">Cleos</a>
        </nav>
    </header>

    <main class="contenedor">
        @yield('content')
    </main>

    <footer class="pie">Cleos · Proyecto formativo SENA</footer>
</body>
</html>