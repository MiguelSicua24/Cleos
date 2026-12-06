@extends('layouts.app')

@section('title', $local->nombre_tienda)

@section('content')
    <div class="tienda" style="--color-primario: {{ $local->color_primario ?? '#4f46e5' }}; --color-secundario: {{ $local->color_secundario ?? '#e0e7ff' }}">
        @if ($local->banner_url)
            <img class="portada" src="{{ $local->banner_url }}" alt="Banner de {{ $local->nombre_tienda }}">
        @else
            <div class="portada portada-vacia"></div>
        @endif

        <div class="tienda-cabecera">
            @if ($local->logo_url)
                <img class="logo" src="{{ $local->logo_url }}" alt="Logo de {{ $local->nombre_tienda }}">
            @endif
            <div>
                <h1>{{ $local->nombre_tienda }}</h1>
                @if ($local->eslogan) <p class="eslogan">{{ $local->eslogan }}</p> @endif
            </div>
        </div>

        @if ($local->descripcion) <p>{{ $local->descripcion }}</p> @endif
        @if ($local->historia_marca) <p>{{ $local->historia_marca }}</p> @endif

        <p class="contacto">
            @if ($local->ciudad || $local->direccion)
                {{ collect([$local->direccion, $local->ciudad])->filter()->join(', ') }}
            @endif
            @if ($local->telefono_whatsapp)
                · <a href="https://wa.me/{{ preg_replace('/\D/', '', $local->telefono_whatsapp) }}" target="_blank" rel="noopener">Escribir por WhatsApp</a>
            @endif
        </p>

        <h2>Productos</h2>

        <form method="GET" action="{{ route('tienda.show', $local->url_tienda) }}" class="buscador">
            <input type="search" name="q" value="{{ $q }}" placeholder="Buscar en esta tienda...">
            <button type="submit" class="boton-chico">Buscar</button>
        </form>

        @if ($productos->isEmpty())
            <p>{{ $q !== '' ? 'No encontramos productos con ese texto.' : 'Esta tienda aún no tiene productos publicados.' }}</p>
        @else
            <div class="rejilla">
                @foreach ($productos as $p)
                    @php $precio = $p->variantes->min('precio'); @endphp
                    <a class="producto" href="{{ route('catalogo.show', $p->id_producto) }}">
                        <strong>{{ $p->nombre }}</strong>
                        @if ($p->marca) <small>{{ $p->marca }}</small> @endif
                        @if ($precio !== null)
                            <span>Desde ${{ number_format($precio, 0, ',', '.') }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{ $productos->links() }}
        @endif
    </div>
@endsection