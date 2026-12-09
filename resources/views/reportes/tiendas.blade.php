@extends('layouts.app')

@section('title', 'Ventas por tienda')

@section('content')
    <p><a href="{{ route('reportes.index') }}">&larr; Volver a reportes</a></p>
    <h1>Ventas por tienda</h1>

    @if ($errors->any())
        <div class="aviso-error">@foreach ($errors->all() as $m) <div>{{ $m }}</div> @endforeach</div>
    @endif

    <form method="GET" action="{{ route('reportes.tiendas') }}" class="filtros">
        <div><label for="desde">Desde</label><input id="desde" type="date" name="desde" value="{{ $filtros['desde'] }}"></div>
        <div><label for="hasta">Hasta</label><input id="hasta" type="date" name="hasta" value="{{ $filtros['hasta'] }}"></div>
        <div class="filtros-acciones">
            <button type="submit" class="boton-chico">Filtrar</button>
            <a href="{{ route('reportes.tiendas') }}">Limpiar</a>
        </div>
    </form>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('reportes.tiendas.csv', request()->except('page')) }}">Descargar Excel (CSV)</a>
        <a class="boton-chico boton-claro" href="{{ route('reportes.tiendas.pdf', request()->except('page')) }}">Descargar PDF</a>
    </div>

    <div class="kpis">
        <div class="kpi"><strong>{{ $tiendas->count() }}</strong><span>Tiendas</span></div>
        <div class="kpi"><strong>{{ (int) $tiendas->sum('confirmados') }}</strong><span>Pedidos confirmados</span></div>
        <div class="kpi"><strong>${{ number_format($totalVendido, 0, ',', '.') }}</strong><span>Total vendido en la plataforma</span></div>
    </div>

    <div class="tabla-envoltura">
        <table class="tabla">
            <thead><tr><th>Tienda</th><th>Emprendedor</th><th>Estado</th><th>Pedidos recibidos</th><th>Confirmados</th><th>Total vendido</th></tr></thead>
            <tbody>
            @forelse ($tiendas as $t)
                <tr>
                    <td>{{ $t->nombre_tienda }}</td>
                    <td>{{ $t->emprendedor }}</td>
                    <td><span class="insignia insignia-{{ strtolower($t->estado) }}">{{ $t->estado }}</span></td>
                    <td>{{ (int) $t->pedidos }}</td>
                    <td>{{ (int) $t->confirmados }}</td>
                    <td>${{ number_format((float) $t->total_vendido, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Todavía no hay tiendas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
