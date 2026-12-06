@extends('layouts.app')

@section('title', 'Reporte de inventario')

@section('content')
    <p><a href="{{ route('reportes.index') }}">&larr; Volver a reportes</a></p>
    <h1>Reporte de inventario</h1>

    <form method="GET" action="{{ route('reportes.inventario') }}" class="filtros">
        <div>
            <label for="q">Buscar</label>
            <input id="q" type="search" name="q" value="{{ $filtros['q'] }}" placeholder="Producto, marca o código">
        </div>
        <div>
            <label for="estado">Estado del producto</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach (['BORRADOR', 'ACTIVO', 'INACTIVO'] as $e)
                    <option value="{{ $e }}" @selected($filtros['estado'] === $e)>{{ $e }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="alerta">Situación del stock</label>
            <select id="alerta" name="alerta">
                <option value="">Todas</option>
                <option value="alerta" @selected($filtros['alerta'] === 'alerta')>Agotado o bajo</option>
                <option value="agotado" @selected($filtros['alerta'] === 'agotado')>Solo agotado</option>
                <option value="bajo" @selected($filtros['alerta'] === 'bajo')>Solo bajo</option>
            </select>
        </div>
        <div class="filtros-acciones">
            <button type="submit" class="boton-chico">Filtrar</button>
            <a href="{{ route('reportes.inventario') }}">Limpiar</a>
        </div>
    </form>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('reportes.inventario.csv', request()->except('page')) }}">Descargar CSV con estos filtros</a>
    </div>

    <p class="resultados">
        {{ $filas->total() }} {{ $filas->total() === 1 ? 'variante' : 'variantes' }} en el reporte.
        Toda la tienda: {{ number_format($resumen['unidades'], 0, ',', '.') }} unidades, valor ${{ number_format($resumen['valor'], 0, ',', '.') }}.
    </p>

    @if ($filas->isEmpty())
        <p>No hay variantes con esos filtros.</p>
    @else
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Producto</th><th>Código</th><th>Estado</th><th>Variante</th>
                        <th>Precio</th><th>Stock</th><th>Mínimo</th><th>Valor</th><th>Situación</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($filas as $f)
                        @php
                            $stock = (int) $f->stock_actual;
                            $sit = \App\Services\InventarioService::situacion($stock, (int) $f->stock_minimo);
                            $clase = ['Agotado' => 'insignia-inactivo', 'Bajo' => 'insignia-suspendido', 'Normal' => 'insignia-activo'][$sit];
                        @endphp
                        <tr>
                            <td>{{ $f->producto_nombre }}</td>
                            <td>{{ $f->codigo_referencia ?? '—' }}</td>
                            <td><span class="insignia insignia-{{ strtolower($f->producto_estado) }}">{{ $f->producto_estado }}</span></td>
                            <td>{{ collect([$f->talla, $f->color, $f->material])->filter()->join(' · ') ?: 'Variante única' }}</td>
                            <td>${{ number_format($f->precio, 0, ',', '.') }}</td>
                            <td>{{ $stock }}</td>
                            <td>{{ $f->stock_minimo }}</td>
                            <td>${{ number_format($f->precio * $stock, 0, ',', '.') }}</td>
                            <td><span class="insignia {{ $clase }}">{{ $sit }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $filas->links() }}
    @endif
@endsection