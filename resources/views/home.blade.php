@extends('layouts.app')

@section('content')
    <h1>Vitrina de tiendas</h1>
        <p><a class="boton-chico" href="{{ route('catalogo.index') }}">Ver catálogo de productos</a></p>

    <form method="GET" action="{{ route('home') }}" class="buscador">
        <input type="search" name="q" value="{{ $q }}" placeholder="Buscar tienda...">
        <button type="submit" class="boton-chico">Buscar</button>
    </form>

    @if ($tiendas->isEmpty())
        <p>No hay tiendas para mostrar.</p>
    @else
        <div class="rejilla">
            @foreach ($tiendas as $t)
                <a class="tarjeta-tienda" href="{{ route('tienda.show', $t->url_tienda) }}"
                   style="border-top-color: {{ $t->color_primario ?? '#4f46e5' }}">
                    <strong>{{ $t->nombre_tienda }}</strong>
                    @if ($t->eslogan) <span>{{ $t->eslogan }}</span> @endif
                    @if ($t->ciudad) <small>{{ $t->ciudad }}</small> @endif
                </a>
            @endforeach
        </div>

        {{ $tiendas->links() }}
    @endif
@endsection