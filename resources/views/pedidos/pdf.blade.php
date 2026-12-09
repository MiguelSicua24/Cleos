<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pedido #{{ $pedido->id_pedido }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #111827; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .sub { color: #6b7280; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; }
        .der { text-align: right; }
        .total { font-size: 15px; font-weight: bold; text-align: right; margin-top: 10px; }
        .nota { margin-top: 18px; padding: 8px 10px; background: #f9fafb; border: 1px solid #e5e7eb; }
    </style>
</head>
<body>
    <h1>Resumen de pedido #{{ $pedido->id_pedido }}</h1>
    <div class="sub">Cleos · Centro Comercial Digital</div>

    <p><strong>Tienda:</strong> {{ $pedido->local->nombre_tienda }}
        @if ($pedido->local->telefono_whatsapp) · WhatsApp {{ $pedido->local->telefono_whatsapp }} @endif</p>
    <p><strong>Cliente:</strong> {{ $pedido->cliente->nombre }} ({{ $pedido->cliente->correo }})</p>
    <p><strong>Tipo:</strong> {{ $pedido->esNormal() ? 'Compra normal' : 'Compra mayorista' }}
        · <strong>Estado:</strong> {{ $pedido->estado }}</p>
    <p><strong>Solicitado:</strong> {{ $pedido->fecha_solicitud->format('d/m/Y H:i') }}
        @if ($pedido->fecha_cotizacion) · <strong>Cotizado:</strong> {{ $pedido->fecha_cotizacion->format('d/m/Y H:i') }} @endif
        @if ($pedido->fecha_confirmacion) · <strong>Confirmado:</strong> {{ $pedido->fecha_confirmacion->format('d/m/Y H:i') }} @endif</p>
    @if ($pedido->plazo_estimado)
        <p><strong>Plazo estimado:</strong> {{ $pedido->plazo_estimado->format('d/m/Y') }}</p>
    @endif
    @if ($pedido->condiciones_cotizacion)
        <p><strong>Condiciones:</strong> {{ $pedido->condiciones_cotizacion }}</p>
    @endif

    <table>
        <thead>
            <tr><th>Producto</th><th class="der">Precio</th><th class="der">Cantidad</th><th class="der">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($pedido->detalles->filter(fn ($d) => $d->cantidadVigente() > 0) as $d)
                <tr>
                    <td>{{ $d->variante->producto->nombre }} ({{ $d->variante->etiqueta() }})</td>
                    <td class="der">${{ number_format($d->precio_unitario, 0, ',', '.') }}</td>
                    <td class="der">{{ $d->cantidadVigente() }}</td>
                    <td class="der">${{ number_format($d->subtotal(), 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total">Total: ${{ number_format($pedido->totalVigente(), 0, ',', '.') }}</div>

    <div class="nota">
        Este documento no es una factura. El pago y la entrega se coordinan directamente con la tienda.
    </div>
</body>
</html>