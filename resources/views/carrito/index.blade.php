@extends('layouts.app')

@section('title', 'Mi carrito')

@section('content')
    <h1>Mi carrito</h1>

    @foreach ($carrito['avisos'] as $aviso)
        <div class="aviso-error">{{ $aviso }}</div>
    @endforeach

    @if (empty($carrito['locales']))
        <p>Tu carrito está vacío.</p>
        <p><a class="boton-chico" href="{{ route('catalogo.index') }}">Ver catálogo</a></p>
    @else
        <p>
            Se enviará una solicitud independiente por cada tienda.
            Tienes {{ $carrito['unidades'] }} {{ $carrito['unidades'] === 1 ? 'unidad' : 'unidades' }}
            de {{ count($carrito['locales']) }} {{ count($carrito['locales']) === 1 ? 'tienda' : 'tiendas' }}.
        </p>

        @foreach ($carrito['locales'] as $grupo)
            <div class="seccion">
                <h2>
                    <a href="{{ route('tienda.show', $grupo['local']->url_tienda) }}">{{ $grupo['local']->nombre_tienda }}</a>
                </h2>

                <div class="tabla-envoltura">
                    <table class="tabla">
                        <thead>
                            <tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($grupo['lineas'] as $l)
                                <tr>
                                    <td>
                                        <a href="{{ route('catalogo.show', $l['variante']->id_producto) }}">{{ $l['nombre'] }}</a>
                                    </td>
                                    <td>${{ number_format($l['variante']->precio, 0, ',', '.') }}</td>
                                    <td>
                                        <form method="POST" class="cantidad-form"
                                              action="{{ route('carrito.actualizar', $l['variante']->id_variante) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="number" name="cantidad" value="{{ $l['cantidad'] }}"
                                                   min="1" max="{{ $l['variante']->stock_actual }}" required>
                                            <button type="submit" class="boton-chico">Actualizar</button>
                                        </form>
                                        <small>Disponibles: {{ $l['variante']->stock_actual }}</small>
                                    </td>
                                    <td>${{ number_format($l['subtotal'], 0, ',', '.') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('carrito.quitar', $l['variante']->id_variante) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="boton-chico boton-peligro">Quitar</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="total-carrito">Subtotal de la tienda: ${{ number_format($grupo['subtotal'], 0, ',', '.') }}</p>
            </div>
        @endforeach

        <p class="total-carrito">Total: ${{ number_format($carrito['total'], 0, ',', '.') }}</p>

        <div class="acciones">
            <form method="POST" action="{{ route('carrito.vaciar') }}"
                  onsubmit="return confirm('¿Vaciar el carrito?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="boton-chico boton-peligro">Vaciar carrito</button>
            </form>
            {{-- El botón "Enviar solicitud" se agrega en la Parte B. --}}
        </div>
    @endif
@endsection