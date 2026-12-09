@extends('layouts.app')

@section('title', $producto->nombre)

@section('content')
    @php
        $local = $producto->local;
        $inicial = $producto->variantes->first(fn ($v) => $v->stock_actual > 0) ?? $producto->variantes->first();
    @endphp

    <div style="--color-primario: {{ $local->color_primario ?? '#4f46e5' }}; --color-secundario: {{ $local->color_secundario ?? '#e0e7ff' }}">
        <p class="migas">
            <a href="{{ route('catalogo.index') }}">Catálogo</a> /
            <a href="{{ route('tienda.show', $local->url_tienda) }}">{{ $local->nombre_tienda }}</a>
        </p>

        <div class="ficha">
            @php($fotos = $producto->imagenes()->whereNull('id_variante')->get())
            @if ($fotos->isNotEmpty())
                <div class="ficha-fotos">
                    <img class="ficha-foto-principal" src="{{ $fotos->first()->url_publica }}" alt="{{ $producto->nombre }}">
                    @if ($fotos->count() > 1)
                        <div class="ficha-miniaturas">
                            @foreach ($fotos->skip(1) as $f)
                                <img src="{{ $f->url_publica }}" alt="Otra foto de {{ $producto->nombre }}">
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="ficha-imagen">{{ mb_strtoupper(mb_substr($producto->nombre, 0, 1)) }}</div>
            @endif

            <div>
                <h1>{{ $producto->nombre }}</h1>
                @if ($producto->marca) <p>Marca: {{ $producto->marca }}</p> @endif
                @if ($producto->descripcion) <p>{{ $producto->descripcion }}</p> @endif

                @if ($producto->categorias->isNotEmpty())
                    <div class="chips">
                        @foreach ($producto->categorias as $c)
                            <a class="chip" href="{{ route('catalogo.index', ['categoria' => $c->id_categoria]) }}">{{ $c->nombre }}</a>
                        @endforeach
                    </div>
                @endif

                @if ($producto->variantes->isEmpty())
                    <p>Este producto no tiene variantes disponibles por ahora.</p>
                @else
                    <label for="variante">Variante</label>
                    <select id="variante" name="id_variante" form="form-carrito">
                        @foreach ($producto->variantes as $v)
                            <option value="{{ $v->id_variante }}"
                                    data-precio="${{ number_format($v->precio, 0, ',', '.') }}"
                                    data-stock="{{ $v->stock_actual }}"
                                    @selected($inicial && $inicial->id_variante === $v->id_variante)>
                                {{ $v->etiqueta() }}
                            </option>
                        @endforeach
                    </select>

                    <p class="precio-grande" id="v-precio">${{ number_format($inicial->precio, 0, ',', '.') }}</p>

                    @if ($producto->cantidad_mayorista)
                        <p class="resultados">Compra mayorista desde {{ $producto->cantidad_mayorista }} unidades por variante: se cotiza con la tienda.</p>
                    @endif
                    
                    <p id="v-stock" class="{{ $inicial->stock_actual > 0 ? 'stock-ok' : 'stock-bajo' }}">
                        {{ $inicial->stock_actual > 0 ? 'Disponible: ' . $inicial->stock_actual . ' unidades' : 'Agotado' }}
                    </p>

                                        @auth
                        @if (auth()->user()->tieneRol('CLIENTE'))
                            <form id="form-carrito" method="POST" action="{{ route('carrito.agregar') }}" class="fila-form">
                                @csrf
                                <label>Cantidad
                                    <input type="number" name="cantidad" min="1" max="1000" value="1" required>
                                </label>
                                <button type="submit" class="boton-chico">Agregar al carrito</button>
                            </form>
                        @else
                            <p class="resultados">Las cuentas de emprendedor y administrador no realizan compras.</p>
                        @endif
                    @else
                        <p>
                            <a href="{{ route('login') }}">Ingresa</a> o
                            <a href="{{ route('registro') }}">regístrate como cliente</a> para comprar.
                        </p>
                    @endauth
                @endif

                <p class="contacto">
                    Vendido por <a href="{{ route('tienda.show', $local->url_tienda) }}">{{ $local->nombre_tienda }}</a>
                    @if ($local->telefono_whatsapp)
                        · <a href="https://wa.me/{{ preg_replace('/\D/', '', $local->telefono_whatsapp) }}" target="_blank" rel="noopener">Escribir por WhatsApp</a>
                    @endif
                </p>
            </div>
        </div>

        @if ($producto->variantes->isNotEmpty())
            <h2>Todas las variantes</h2>
            <div class="tabla-envoltura">
                <table class="tabla">
                    <thead>
                        <tr><th>Variante</th><th>Precio</th><th>Disponibilidad</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($producto->variantes as $v)
                            <tr>
                                <td>{{ $v->etiqueta() }}</td>
                                <td>${{ number_format($v->precio, 0, ',', '.') }}</td>
                                <td>{{ $v->stock_actual > 0 ? $v->stock_actual . ' disponibles' : 'Agotado' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <script>
        (function () {
            var selector = document.getElementById('variante');
            if (!selector) { return; }
            var precio = document.getElementById('v-precio');
            var stock = document.getElementById('v-stock');

            function actualizar() {
                var opcion = selector.options[selector.selectedIndex];
                var n = parseInt(opcion.dataset.stock, 10);
                precio.textContent = opcion.dataset.precio;
                stock.textContent = n > 0 ? 'Disponible: ' + n + ' unidades' : 'Agotado';
                stock.className = n > 0 ? 'stock-ok' : 'stock-bajo';
            }

            selector.addEventListener('change', actualizar);
        })();
    </script>
@endsection