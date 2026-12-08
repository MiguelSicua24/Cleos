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
            Se enviará un pedido independiente por cada tienda.
            Tienes {{ $carrito['unidades'] }} {{ $carrito['unidades'] === 1 ? 'unidad' : 'unidades' }}
            de {{ count($carrito['locales']) }} {{ count($carrito['locales']) === 1 ? 'tienda' : 'tiendas' }}.
        </p>

        @foreach ($carrito['locales'] as $grupo)
            @php $esMayor = $grupo['tipo'] === 'MAYOR'; @endphp
            <div class="seccion">
                <h2>
                    <a href="{{ route('tienda.show', $grupo['local']->url_tienda) }}">{{ $grupo['local']->nombre_tienda }}</a>
                    <span class="insignia {{ $esMayor ? 'insignia-mayor' : 'insignia-normal' }}">
                        {{ $esMayor ? 'Compra mayorista' : 'Compra normal' }}
                    </span>
                </h2>

                <p class="resultados">
                    @if ($esMayor)
                        Este pedido se cotiza: el emprendedor te enviará el precio final y el plazo, y tú decides si lo aceptas.
                    @else
                        Se confirma al enviarla, al precio publicado. El pago y la entrega los coordinas con la tienda.
                    @endif
                </p>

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
                                        @if ($l['mayorista']) <small class="etiqueta-tienda">Cantidad mayorista</small> @endif
                                    </td>
                                    <td>${{ number_format($l['variante']->precio, 0, ',', '.') }}</td>
                                    <td>
                                        <form method="POST" class="cantidad-form"
                                              action="{{ route('carrito.actualizar', $l['variante']->id_variante) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="number" name="cantidad" value="{{ $l['cantidad'] }}" min="1" max="1000" required>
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

                <p class="total-carrito">
                    {{ $esMayor ? 'Total solicitado (referencia)' : 'Total' }}: ${{ number_format($grupo['subtotal'], 0, ',', '.') }}
                </p>

                <form method="POST" action="{{ route('pedidos.store', $grupo['local']->id_local) }}"
                      onsubmit="return confirm('{{ $esMayor ? '¿Enviar la solicitud de cotización a esta tienda?' : '¿Confirmar la compra? Se descontará el stock.' }}');">
                    @csrf
                    <button type="submit" class="boton">
                        {{ $esMayor ? 'Solicitar cotización' : 'Confirmar compra' }}
                    </button>
                </form>
            </div>
        @endforeach

        <p class="total-carrito">Total del carrito: ${{ number_format($carrito['total'], 0, ',', '.') }}</p>

        <div class="acciones">
            <form method="POST" action="{{ route('carrito.vaciar') }}"
                  onsubmit="return confirm('¿Vaciar el carrito?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="boton-chico boton-peligro">Vaciar carrito</button>
            </form>
        </div>
    @endif
@endsection