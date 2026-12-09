@extends('layouts.app')

@section('title', 'Mi tienda')

@section('content')
    <h1>{{ $local->nombre_tienda }}</h1>

    <p>
        Estado:
        <span class="insignia insignia-{{ strtolower($local->estado) }}">{{ $local->estado }}</span>
    </p>
    <p>Enlace para compartir con tus clientes: <strong>{{ url('/tienda/' . $local->url_tienda) }}</strong></p>

    @if ($local->estado === 'SUSPENDIDO')
        <p class="error">Tu tienda fue suspendida por el administrador. No puedes cambiar su estado.</p>
    @endif

    <div class="acciones">
        @if ($local->estado === 'ACTIVO')
            <a class="boton-chico" href="{{ route('tienda.show', $local->url_tienda) }}">Ver mi tienda</a>
        @endif
        <a class="boton-chico" href="{{ route('mitienda.edit') }}">Editar</a>
        <a class="boton-chico boton-claro" href="{{ route('productos.index') }}">Mis productos</a>
        <a class="boton-chico boton-claro" href="{{ route('sincronizacion.create') }}">Traer de mi red social</a>

        @if ($local->estado === 'ACTIVO')
            <form method="POST" action="{{ route('mitienda.destroy') }}"
                  onsubmit="return confirm('¿Desactivar tu tienda? Dejará de verse en la vitrina.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="boton-chico boton-peligro">Desactivar</button>
            </form>
        @endif
    </div>
@endsection