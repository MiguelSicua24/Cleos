@extends('layouts.app')

@section('title', 'Pedido #' . $pedido->id_pedido)

@section('content')
    @php
        $local = $pedido->local;
        $whatsapp = $local->telefono_whatsapp
            ? 'https://wa.me/' . preg_replace('/\D/', '', $local->telefono_whatsapp)
                . '?text=' . rawurlencode('Hola, hice el pedido #' . $pedido->id_pedido . ' en Cleos.')
            : null;
    @endphp

    <p><a href="{{ route('pedidos.index') }}">&larr; Volver a mis pedidos</a></p>

    <div class="tarjeta tarjeta-ancha">
        <h1>Pedido #{{ $pedido->id_pedido }}</h1>

        <p>
            <span class="insignia {{ $pedido->esNormal() ? 'insignia-normal' : 'insignia-mayor' }}">{{ $pedido->esNormal() ? 'Compra normal' : 'Compra mayorista' }}</span>
            <span class="insignia insignia-{{ strtolower($pedido->estado) }}">{{ $pedido->estado }}</span>
        </p>
        <p>Tienda: <a href="{{ route('tienda.show', $local->url_tienda) }}">{{ $local->nombre_tienda }}</a></p>
        <p>Fecha de solicitud: {{ $pedido->fecha_solicitud->format('d/m/Y H:i') }}</p>
        @if ($pedido->fecha_confirmacion)
            <p>Fecha de confirmación: {{ $pedido->fecha_confirmacion->format('d/m/Y H:i') }}</p>
        @endif

        @if ($pedido->esNormal() && $pedido->estado === 'CONFIRMADO')
            <p class="aviso-exito">Tu compra está confirmada. El pago y la entrega los coordinas directamente con la tienda.</p>
        @elseif (! $pedido->esNormal() && $pedido->estado === 'SOLICITADO')
            <p class="aviso-exito">El emprendedor revisará tu solicitud y te enviará una cotización con el precio final y el plazo.</p>
        @endif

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

        @if ($whatsapp)
            <p><a class="boton-chico" href="{{ $whatsapp }}" target="_blank" rel="noopener">Escribir a la tienda por WhatsApp</a></p>
        @endif
    </div>
@endsection