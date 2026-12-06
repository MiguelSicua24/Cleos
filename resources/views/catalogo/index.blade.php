@extends('layouts.app')

@section('title', 'Catálogo')

@section('content')
    <h1>Catálogo de productos</h1>

    <form method="GET" action="{{ route('catalogo.index') }}" class="filtros">
        <div>
            <label for="q">Buscar</label>
            <input id="q" type="search" name="q" value="{{ $filtros['q'] }}" placeholder="Nombre, marca o descripción">
        </div>

        <div>
            <label for="categoria">Categoría</label>
            <select id="categoria" name="categoria">
                <option value="">Todas</option>
                @foreach ($categorias as $c)
                    <option value="{{ $c->id_categoria }}" @selected($filtros['categoria'] === $c->id_categoria)>{{ $c->nombre }}</option>
                    @foreach ($c->hijas as $h)
                        <option value="{{ $h->id_categoria }}" @selected($filtros['categoria'] === $h->id_categoria)>— {{ $h->nombre }}</option>
                    @endforeach
                @endforeach
            </select>
        </div>

        <div>
            <label for="tienda">Tienda</label>
            <select id="tienda" name="tienda">
                <option value="">Todas</option>
                @foreach ($tiendas as $t)
                    <option value="{{ $t->id_local }}" @selected($filtros['tienda'] === $t->id_local)>{{ $t->nombre_tienda }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="precio_min">Precio mínimo</label>
            <input id="precio_min" type="number" name="precio_min" min="0" step="1" value="{{ $filtros['precio_min'] }}">
        </div>

        <div>
            <label for="precio_max">Precio máximo</label>
            <input id="precio_max" type="number" name="precio_max" min="0" step="1" value="{{ $filtros['precio_max'] }}">
        </div>

        <div>
            <label for="orden">Ordenar por</label>
            <select id="orden" name="orden">
                @foreach ($ordenes as $clave => $datos)
                    <option value="{{ $clave }}" @selected($filtros['orden'] === $clave)>{{ $datos[0] }}</option>
                @endforeach
            </select>
        </div>

        <div class="filtros-acciones">
            <button type="submit" class="boton-chico">Filtrar</button>
            <a href="{{ route('catalogo.index') }}">Limpiar</a>
        </div>
    </form>

    <p class="resultados">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}</p>

    @if ($productos->isEmpty())
        <p>No encontramos productos con esos filtros.</p>
    @else
        <div class="rejilla">
            @foreach ($productos as $p)
                <a class="producto" href="{{ route('catalogo.show', $p->id_producto) }}">
                    <strong>{{ $p->nombre }}</strong>
                    @if ($p->marca) <small>{{ $p->marca }}</small> @endif
                    <span class="etiqueta-tienda">{{ $p->local->nombre_tienda }}</span>
                    @if ($p->variantes_min_precio !== null)
                        <span>Desde ${{ number_format($p->variantes_min_precio, 0, ',', '.') }}</span>
                    @endif
                    @if ((int) $p->variantes_sum_stock_actual <= 0)
                        <small class="stock-bajo">Agotado</small>
                    @endif
                </a>
            @endforeach
        </div>

        {{ $productos->links() }}
    @endif
@endsection