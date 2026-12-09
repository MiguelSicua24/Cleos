@extends('layouts.app')

@section('title', 'Mi panel')

@section('content')
    <h1>Hola, {{ $usuario->nombre }}</h1>
    <p>Correo: {{ $usuario->correo }}</p>
    <p>Rol: {{ $usuario->roles->pluck('nombre')->join(', ') }}</p>

    @if ($usuario->tieneRol('EMPRENDEDOR'))
        <h2>¿Qué quieres hacer hoy?</h2>
        <div class="rejilla">
            <a class="tarjeta-tienda" href="{{ route('mitienda.index') }}"><strong>Mi tienda</strong><span>Cambia tu nombre, logo y colores</span></a>
            <a class="tarjeta-tienda" href="{{ route('productos.create') }}"><strong>Crear un producto</strong><span>Con fotos, precio y cantidad</span></a>
            <a class="tarjeta-tienda" href="{{ route('sincronizacion.create') }}"><strong>Traer de mi red social</strong><span>Pega el enlace de tu publicación</span></a>
            <a class="tarjeta-tienda" href="{{ route('recibidos.index') }}"><strong>Pedidos</strong><span>Responde las solicitudes de tus clientes</span></a>
        </div>
    @endif
@endsection