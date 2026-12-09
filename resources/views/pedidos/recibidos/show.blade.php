@extends('layouts.app')

@section('title', 'Pedido #' . $pedido->id_pedido)

@section('content')
    <p><a href="{{ route('recibidos.index') }}">&larr; Volver a pedidos recibidos</a></p>

    <div class="tarjeta tarjeta-ancha">
        <h1>Pedido #{{ $pedido->id_pedido }}</h1>

        <p>
            <span class="insignia {{ $pedido->esNormal() ? 'insignia-normal' : 'insignia-mayor' }}">{{ $pedido->esNormal() ? 'Compra normal' : 'Compra mayorista' }}</span>
            <span class="insignia insignia-{{ strtolower($pedido->estado) }}">{{ $pedido->estado }}</span>
        </p>
        <p>Cliente: {{ $pedido->cliente->nombre }} ({{ $pedido->cliente->correo }})</p>
        <p>Fecha de solicitud: {{ $pedido->fecha_solicitud->format('d/m/Y H:i') }}</p>
        @if ($pedido->plazo_estimado)
            <p>Plazo estimado: {{ $pedido->plazo_estimado->format('d/m/Y') }}</p>
        @endif
        @if ($pedido->condiciones_cotizacion)
            <p>Condiciones: {{ $pedido->condiciones_cotizacion }}</p>
        @endif
        @if ($pedido->motivo_cierre)
            <p>Motivo de cierre: {{ $pedido->motivo_cierre }}</p>
        @endif

        @if ($pedido->estado === 'SOLICITADO')
            <form method="POST" action="{{ route('recibidos.cotizar', $pedido->id_pedido) }}">
                @csrf

                <div class="tabla-envoltura">
                    <table class="tabla">
                        <thead>
                            <tr><th>Producto</th><th>Precio publicado</th><th>Pidió</th><th>En stock</th><th>Tu precio</th><th>Cantidad a ofrecer</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($pedido->detalles as $d)
                                @php $v = $d->variante; @endphp
                                <tr>
                                    <td>{{ $v->producto->nombre }} ({{ $v->etiqueta() }})</td>
                                    <td>${{ number_format($v->precio, 0, ',', '.') }}</td>
                                    <td>{{ $d->cantidad_solicitada }}</td>
                                    <td>{{ $v->stock_actual }}</td>
                                    <td>
                                        <input type="number" step="0.01" min="0" required
                                               name="lineas[{{ $d->id_detalle }}][precio]"
                                               value="{{ old('lineas.' . $d->id_detalle . '.precio', $d->precio_unitario) }}">
                                    </td>
                                    <td>
                                        <input type="number" min="0" max="{{ min($d->cantidad_solicitada, $v->stock_actual) }}" required
                                               name="lineas[{{ $d->id_detalle }}][cantidad]"
                                               value="{{ old('lineas.' . $d->id_detalle . '.cantidad', min($d->cantidad_solicitada, $v->stock_actual)) }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="fila-form">
                    <label>Plazo estimado de entrega
                        <input type="date" name="plazo" min="{{ now()->format('Y-m-d') }}" required
                               value="{{ old('plazo', now()->addDays(7)->format('Y-m-d')) }}">
                    </label>
                </div>
                <label for="condiciones">Condiciones (opcional)</label>
                <textarea id="condiciones" name="condiciones" rows="3" maxlength="500">{{ old('condiciones') }}</textarea>

                <p><small>Usa cantidad 0 para un producto que no puedes atender. Debe quedar al menos uno disponible.</small></p>
                <div class="acciones">
                    <button type="submit" class="boton-chico">Enviar cotización</button>
                </div>
            </form>
        @else
            <div class="tabla-envoltura">
                <table class="tabla">
                    <thead>
                        <tr><th>Producto</th><th>Precio</th><th>Solicitado</th><th>Cotizado</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($pedido->detalles as $d)
                            <tr>
                                <td>{{ $d->variante->producto->nombre }} ({{ $d->variante->etiqueta() }})</td>
                                <td>${{ number_format($d->precio_unitario, 0, ',', '.') }}</td>
                                <td>{{ $d->cantidad_solicitada }}</td>
                                <td>{{ $d->cantidad_cotizada ?? '—' }}</td>
                                <td>${{ number_format($d->subtotal(), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="total-carrito">Total: ${{ number_format($pedido->totalVigente(), 0, ',', '.') }}</p>

            @if ($pedido->estado === 'COTIZADO')
                <p class="aviso-exito">Cotización enviada. Esperando la respuesta del cliente.</p>
            @endif
        @endif

                
        @if ($pedido->estado === 'CONFIRMADO')
            <p><a class="boton-chico" href="{{ route('recibidos.pdf', $pedido->id_pedido) }}" target="_blank" rel="noopener">Descargar resumen (PDF)</a></p>
        @endif

        @if (in_array($pedido->estado, ['SOLICITADO', 'COTIZADO'], true))
            <form method="POST" action="{{ route('recibidos.cancelar', $pedido->id_pedido) }}"
                  onsubmit="return confirm('¿Cancelar este pedido?');">
                @csrf
                <div class="fila-form">
                    <label>Motivo de cancelación (opcional)
                        <input type="text" name="motivo" maxlength="255">
                    </label>
                    <button type="submit" class="boton-chico boton-peligro">Cancelar pedido</button>
                </div>
            </form>
        @endif
    </div>
@endsection