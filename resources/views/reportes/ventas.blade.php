@extends('layouts.app')

@section('title', 'Reporte de pedidos y ventas')

@section('content')
    @php
        $nombres = ['SOLICITADO' => 'Solicitados', 'COTIZADO' => 'Cotizados', 'CONFIRMADO' => 'Confirmados', 'RECHAZADO' => 'Rechazados', 'CANCELADO' => 'Cancelados'];
        $clases = ['SOLICITADO' => 'insignia-borrador', 'COTIZADO' => 'insignia-suspendido', 'CONFIRMADO' => 'insignia-activo', 'RECHAZADO' => 'insignia-inactivo', 'CANCELADO' => 'insignia-inactivo'];
    @endphp

    <p><a href="{{ route('reportes.index') }}">&larr; Volver a reportes</a></p>
    <h1>Pedidos y ventas de {{ $local->nombre_tienda }}</h1>

    @if ($errors->any())
        <div class="aviso-error">@foreach ($errors->all() as $m) <div>{{ $m }}</div> @endforeach</div>
    @endif

    <form method="GET" action="{{ route('reportes.ventas') }}" class="filtros">
        <div>
            <label for="estado">Estado del pedido</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach ($estados as $e)
                    <option value="{{ $e }}" @selected($filtros['estado'] === $e)>{{ $nombres[$e] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="desde">Desde</label>
            <input id="desde" type="date" name="desde" value="{{ $filtros['desde'] }}">
        </div>
        <div>
            <label for="hasta">Hasta</label>
            <input id="hasta" type="date" name="hasta" value="{{ $filtros['hasta'] }}">
        </div>
        <div class="filtros-acciones">
            <button type="submit" class="boton-chico">Filtrar</button>
            <a href="{{ route('reportes.ventas') }}">Limpiar</a>
        </div>
    </form>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('reportes.ventas.csv', request()->except('page')) }}">Descargar Excel (CSV)</a>
        <a class="boton-chico boton-claro" href="{{ route('reportes.ventas.pdf', request()->except('page')) }}">Descargar PDF</a>
    </div>

    <div class="kpis">
        <div class="kpi"><strong>{{ $resumen['total_pedidos'] }}</strong><span>Pedidos recibidos</span></div>
        <div class="kpi"><strong>{{ $resumen['por_estado']['CONFIRMADO'] ?? 0 }}</strong><span>Confirmados</span></div>
        <div class="kpi"><strong>{{ ($resumen['por_estado']['SOLICITADO'] ?? 0) + ($resumen['por_estado']['COTIZADO'] ?? 0) }}</strong><span>En negociación</span></div>
        <div class="kpi"><strong>${{ number_format($resumen['vendido'], 0, ',', '.') }}</strong><span>Total vendido (confirmados)</span></div>
    </div>

    <div class="seccion">
        <h2>Productos más vendidos</h2>
        @if ($masVendidos->isEmpty())
            <p>Aún no hay ventas confirmadas en este periodo.</p>
        @else
            <div class="tabla-envoltura">
                <table class="tabla">
                    <thead><tr><th>Producto</th><th>Unidades</th><th>Total vendido</th></tr></thead>
                    <tbody>
                    @foreach ($masVendidos as $m)
                        <tr><td>{{ $m->nombre }}</td><td>{{ (int) $m->unidades }}</td><td>${{ number_format((float) $m->total, 0, ',', '.') }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="seccion">
        <h2>Detalle de pedidos</h2>
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead><tr><th>Pedido</th><th>Fecha</th><th>Cliente</th><th>Estado</th><th>Productos</th><th>Total solicitado</th><th>Total cotizado</th></tr></thead>
                <tbody>
                @forelse ($pedidos as $p)
                    <tr>
                        <td><a href="{{ route('recibidos.show', $p->id_pedido) }}">#{{ $p->id_pedido }}</a></td>
                        <td>{{ \Illuminate\Support\Carbon::parse($p->fecha_solicitud)->format('d/m/Y H:i') }}</td>
                        <td>{{ $p->cliente }}</td>
                        <td><span class="insignia {{ $clases[$p->estado] ?? '' }}">{{ $p->estado }}</span></td>
                        <td>{{ (int) $p->items }}</td>
                        <td>${{ number_format((float) $p->total_solicitado, 0, ',', '.') }}</td>
                        <td>${{ number_format((float) $p->total_cotizado, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No hay pedidos con estos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $pedidos->links() }}
    </div>
@endsection
