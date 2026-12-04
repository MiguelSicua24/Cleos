@extends('layouts.app')

@section('title', 'Editar producto')

@section('content')
    <p><a href="{{ route('productos.index') }}">&larr; Volver a mis productos</a></p>

    <div class="tarjeta tarjeta-ancha">
        <h1>{{ $producto->nombre }}</h1>
        <p>Estado: <span class="insignia insignia-{{ strtolower($producto->estado) }}">{{ $producto->estado }}</span></p>

        <div class="acciones">
            @if ($producto->estado !== 'ACTIVO')
                <form method="POST" action="{{ route('productos.estado', $producto->id_producto) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="estado" value="ACTIVO">
                    <button type="submit" class="boton-chico">Activar producto</button>
                </form>
            @else
                <form method="POST" action="{{ route('productos.estado', $producto->id_producto) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="estado" value="INACTIVO">
                    <button type="submit" class="boton-chico boton-peligro">Desactivar producto</button>
                </form>
            @endif
        </div>

        <form method="POST" action="{{ route('productos.update', $producto->id_producto) }}">
            @csrf
            @method('PUT')
            @include('catalogo.productos._form')
            <button type="submit" class="boton">Guardar cambios</button>
        </form>
    </div>

    <div class="tarjeta tarjeta-ancha">
        <h2>Variantes y stock</h2>

        @if ($errors->variante->any())
            <div class="aviso-error">
                @foreach ($errors->variante->all() as $mensaje) <div>{{ $mensaje }}</div> @endforeach
            </div>
        @endif
        @if ($errors->stock->any())
            <div class="aviso-error">
                @foreach ($errors->stock->all() as $mensaje) <div>{{ $mensaje }}</div> @endforeach
            </div>
        @endif

        @forelse ($producto->variantes as $v)
            <div class="variante">
                <div class="variante-resumen">
                    <strong>{{ collect([$v->talla, $v->color, $v->material])->filter()->join(' · ') ?: 'Variante única' }}</strong>
                    <span>${{ number_format($v->precio, 0, ',', '.') }}</span>
                    <span class="{{ $v->stock_actual <= $v->stock_minimo ? 'stock-bajo' : '' }}">Stock: {{ $v->stock_actual }}</span>
                </div>

                <details>
                    <summary>Editar o ajustar stock</summary>

                    <form method="POST" class="fila-form"
                          action="{{ route('productos.variantes.update', [$producto->id_producto, $v->id_variante]) }}">
                        @csrf
                        @method('PUT')
                        <label>Talla <input type="text" name="talla" value="{{ $v->talla }}" maxlength="20"></label>
                        <label>Color <input type="text" name="color" value="{{ $v->color }}" maxlength="30"></label>
                        <label>Material <input type="text" name="material" value="{{ $v->material }}" maxlength="50"></label>
                        <label>Precio <input type="number" name="precio" value="{{ $v->precio }}" min="0" step="0.01" required></label>
                        <label>Stock mínimo <input type="number" name="stock_minimo" value="{{ $v->stock_minimo }}" min="0"></label>
                        <button type="submit" class="boton-chico">Guardar variante</button>
                    </form>

                    <form method="POST" class="fila-form"
                          action="{{ route('productos.stock.store', [$producto->id_producto, $v->id_variante]) }}">
                        @csrf
                        <label>Movimiento
                            <select name="tipo_movimiento" required>
                                <option value="AJUSTE_ENTRADA">Entrada</option>
                                <option value="AJUSTE_SALIDA">Salida</option>
                            </select>
                        </label>
                        <label>Cantidad <input type="number" name="cantidad" min="1" required></label>
                        <label>Motivo <input type="text" name="motivo" maxlength="255" required></label>
                        <button type="submit" class="boton-chico">Registrar movimiento</button>
                    </form>

                    <form method="POST" class="fila-form"
                          action="{{ route('productos.variantes.destroy', [$producto->id_producto, $v->id_variante]) }}"
                          onsubmit="return confirm('¿Eliminar esta variante?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="boton-chico boton-peligro">Eliminar variante</button>
                    </form>
                </details>
            </div>
        @empty
            <p>Este producto aún no tiene variantes.</p>
        @endforelse

        <h3>Nueva variante</h3>
        <form method="POST" class="fila-form"
              action="{{ route('productos.variantes.store', $producto->id_producto) }}">
            @csrf
            <label>Talla <input type="text" name="talla" maxlength="20"></label>
            <label>Color <input type="text" name="color" maxlength="30"></label>
            <label>Material <input type="text" name="material" maxlength="50"></label>
            <label>Precio <input type="number" name="precio" min="0" step="0.01" required></label>
            <label>Stock inicial <input type="number" name="stock_inicial" min="0" value="0"></label>
            <label>Stock mínimo <input type="number" name="stock_minimo" min="0" value="0"></label>
            <button type="submit" class="boton-chico">Agregar variante</button>
        </form>
    </div>
@endsection