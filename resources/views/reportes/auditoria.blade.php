@extends('layouts.app')

@section('title', 'Reporte de auditoría')

@section('content')
    <p><a href="{{ route('reportes.index') }}">&larr; Volver a reportes</a></p>
    <h1>Reporte de auditoría</h1>

    <form method="GET" action="{{ route('reportes.auditoria') }}" class="filtros">
        <div>
            <label for="tipo">Tipo de evento</label>
            <select id="tipo" name="tipo">
                <option value="">Todos</option>
                @foreach ($tipos as $t)
                    <option value="{{ $t }}" @selected($filtros['tipo'] === $t)>{{ $t }}</option>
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
        <div>
            <label for="q">Buscar</label>
            <input id="q" type="search" name="q" value="{{ $filtros['q'] }}" placeholder="Correo, usuario o descripción">
        </div>
        <div class="filtros-acciones">
            <button type="submit" class="boton-chico">Filtrar</button>
            <a href="{{ route('reportes.auditoria') }}">Limpiar</a>
        </div>
    </form>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('reportes.auditoria.csv', request()->except('page')) }}">Descargar CSV con estos filtros</a>
    </div>

    <p class="resultados">{{ $registros->total() }} {{ $registros->total() === 1 ? 'evento' : 'eventos' }}</p>

    @if ($registros->isEmpty())
        <p>No hay eventos con esos filtros.</p>
    @else
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr><th>Fecha</th><th>Evento</th><th>Descripción</th><th>IP</th><th>Correo intentado</th><th>Usuario</th></tr>
                </thead>
                <tbody>
                    @foreach ($registros as $r)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($r->fecha)->format('d/m/Y H:i') }}</td>
                            <td>{{ $r->tipo_evento }}</td>
                            <td>{{ $r->descripcion }}</td>
                            <td>{{ $r->ip_origen ?? '—' }}</td>
                            <td>{{ $r->correo_intentado ?? '—' }}</td>
                            <td>{{ $r->usuario_nombre ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $registros->links() }}
    @endif
@endsection