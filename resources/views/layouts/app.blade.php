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
        <nav class="contenedor barra">
            <a href="{{ route('home') }}">Cleos</a>
            <div class="barra-acciones">
                <a href="{{ route('catalogo.index') }}">Catálogo</a>
                @auth
                    @if (auth()->user()->tieneRol('EMPRENDEDOR'))
                        <a href="{{ route('mitienda.index') }}">Mi tienda</a>
                        <a href="{{ route('productos.index') }}">Productos</a>
                        <a href="{{ route('sincronizacion.index') }}">Traer de mi red social</a>
                        <a href="{{ route('recibidos.index') }}">Pedidos</a>
                        <a href="{{ route('reportes.index') }}">Reportes</a>
                    @endif
                    @if (auth()->user()->tieneRol('ADMINISTRADOR'))
                        <a href="{{ route('categorias.index') }}">Categorías</a>
                        <a href="{{ route('admin.tiendas.index') }}">Tiendas</a>
                        <a href="{{ route('admin.usuarios.index') }}">Usuarios</a>
                        <a href="{{ route('reportes.index') }}">Reportes</a>
                    @endif
                    <a href="{{ route('panel') }}">{{ auth()->user()->nombre }}</a>

                    @if (auth()->user()->tieneRol('CLIENTE'))
                        <a href="{{ route('pedidos.index') }}">Mis pedidos</a>
                        <a href="{{ route('carrito.index') }}">Carrito ({{ app(\App\Services\Carrito::class)->totalUnidades() }})</a>
                    @endif
                    
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="boton-enlace">Cerrar sesión</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Ingresar</a>
                    <a href="{{ route('registro') }}">Registrarse</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="contenedor">
        @if (session('exito'))
            <div class="aviso-exito">{{ session('exito') }}</div>
        @endif
        @if (session('error'))
            <div class="aviso-error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="pie">Cleos · Proyecto formativo SENA</footer>
</body>
</html>