@extends('layouts.app')

@section('title', 'Reportes')

@section('content')
    @php
        $tiposMov = ['INICIAL' => 'Stock inicial', 'AJUSTE_ENTRADA' => 'Entrada', 'AJUSTE_SALIDA' => 'Salida', 'DESCUENTO_PEDIDO' => 'Descuento por pedido'];
    @endphp

    <h1>Reportes de {{ $local->nombre_tienda }}</h1>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('reportes.inventario') }}">Reporte de inventario</a>
        <a class="boton-chico" href="{{ route('reportes.inventario.csv') }}">Descargar CSV</a>
        <a class="boton-chico boton-claro" href="{{ route('reportes.ventas') }}">Reporte de pedidos y ventas</a>
    </div>

    <div class="kpis">
        <div class="kpi"><strong>{{ $resumen['productos']['ACTIVO'] }}</strong><span>Productos activos</span></div>
        <div class="kpi"><strong>{{ $resumen['productos']['BORRADOR'] }}</strong><span>Productos en borrador</span></div>
        <div class="kpi"><strong>{{ $resumen['variantes'] }}</strong><span>Variantes</span></div>
        <div class="kpi"><strong>{{ number_format($resumen['unidades'], 0, ',', '.') }}</strong><span>Unidades en stock</span></div>
        <div class="kpi"><strong>${{ number_format($resumen['valor'], 0, ',', '.') }}</strong><span>Valor del inventario</span></div>
        <div class="kpi {{ $resumen['bajas'] > 0 ? 'kpi-alerta' : '' }}"><strong>{{ $resumen['bajas'] }}</strong><span>Variantes con stock bajo</span></div>
        <div class="kpi {{ $resumen['agotadas'] > 0 ? 'kpi-alerta' : '' }}"><strong>{{ $resumen['agotadas'] }}</strong><span>Variantes agotadas</span></div>
    </div>

    <div class="seccion">
        <h2>Stock por producto</h2>
        @forelse ($barras as $b)
            @php $n = (int) $b->variantes_sum_stock_actual; @endphp
            <div class="barra-fila">
                <span class="barra-nombre">{{ $b->nombre }}</span>
                <div class="barra"><div class="barra-relleno" style="width: {{ round($n / $maximo * 100) }}%"></div></div>
                <span class="barra-valor">{{ $n }}</span>
            </div>
        @empty
            <p>Aún no tienes productos.</p>
        @endforelse
    </div>

    <div class="seccion">
        <h2>Variantes que necesitan reposición</h2>
        @if ($alertas->isEmpty())
            <p>Todo en orden: ninguna variante activa está agotada o por debajo de su mínimo.</p>
        @else
            <div class="tabla-envoltura">
                <table class="tabla">
                    <thead><tr><th>Producto</th><th>Variante</th><th>Stock</th><th>Mínimo</th><th>Situación</th></tr></thead>
                    <tbody>
                        @foreach ($alertas as $a)
                            @php $sit = \App\Services\InventarioService::situacion((int) $a->stock_actual, (int) $a->stock_minimo); @endphp
                            <tr>
                                <td>{{ $a->producto_nombre }}</td>
                                <td>{{ collect([$a->talla, $a->color, $a->material])->filter()->join(' · ') ?: 'Variante única' }}</td>
                                <td>{{ $a->stock_actual }}</td>
                                <td>{{ $a->stock_minimo }}</td>
                                <td><span class="insignia {{ $sit === 'Agotado' ? 'insignia-inactivo' : 'insignia-suspendido' }}">{{ $sit }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="seccion">
        <h2>Últimos movimientos de stock</h2>
        @if ($movimientos->isEmpty())
            <p>Todavía no hay movimientos.</p>
        @else
            <div class="tabla-envoltura">
                <table class="tabla">
                    <thead><tr><th>Fecha</th><th>Producto</th><th>Variante</th><th>Movimiento</th><th>Cantidad</th><th>Motivo</th></tr></thead>
                    <tbody>
                        @foreach ($movimientos as $m)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($m->fecha)->format('d/m/Y H:i') }}</td>
                                <td>{{ $m->producto_nombre }}</td>
                                <td>{{ collect([$m->talla, $m->color])->filter()->join(' · ') ?: '—' }}</td>
                                <td>{{ $tiposMov[$m->tipo_movimiento] ?? $m->tipo_movimiento }}</td>
                                <td>{{ $m->cantidad }}</td>
                                <td>{{ $m->motivo ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection