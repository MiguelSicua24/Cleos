@extends('layouts.app')

@section('title', 'Reportes')

@section('content')
    @php
        $r = $plataforma;
        $n = fn (array $datos, string $clave) => $datos[$clave] ?? 0;
    @endphp

    <h1>Reportes de la plataforma</h1>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('reportes.auditoria') }}">Reporte de auditoría</a>
        <a class="boton-chico" href="{{ route('reportes.auditoria.csv') }}">Descargar CSV</a>
        <a class="boton-chico boton-claro" href="{{ route('reportes.tiendas') }}">Ventas por tienda</a>
    </div>

    <h2>Usuarios y tiendas</h2>
    <div class="kpis">
        <div class="kpi"><strong>{{ $n($r['roles'], 'CLIENTE') }}</strong><span>Clientes</span></div>
        <div class="kpi"><strong>{{ $n($r['roles'], 'EMPRENDEDOR') }}</strong><span>Emprendedores</span></div>
        <div class="kpi"><strong>{{ $n($r['roles'], 'ADMINISTRADOR') }}</strong><span>Administradores</span></div>
        <div class="kpi {{ $n($r['usuarios'], 'BLOQUEADO') > 0 ? 'kpi-alerta' : '' }}"><strong>{{ $n($r['usuarios'], 'BLOQUEADO') }}</strong><span>Usuarios bloqueados</span></div>
        <div class="kpi"><strong>{{ $n($r['tiendas'], 'ACTIVO') }}</strong><span>Tiendas activas</span></div>
        <div class="kpi {{ $n($r['tiendas'], 'SUSPENDIDO') > 0 ? 'kpi-alerta' : '' }}"><strong>{{ $n($r['tiendas'], 'SUSPENDIDO') }}</strong><span>Tiendas suspendidas</span></div>
    </div>

    <h2>Catálogo</h2>
    <div class="kpis">
        <div class="kpi"><strong>{{ $n($r['productos'], 'ACTIVO') }}</strong><span>Productos activos</span></div>
        <div class="kpi"><strong>{{ $n($r['productos'], 'BORRADOR') }}</strong><span>Productos en borrador</span></div>
        <div class="kpi"><strong>{{ $n($r['productos'], 'INACTIVO') }}</strong><span>Productos inactivos</span></div>
        <div class="kpi"><strong>{{ $r['categorias'] }}</strong><span>Categorías activas</span></div>
    </div>

    <h2>Seguridad (últimas 24 horas)</h2>
    <div class="kpis">
        <div class="kpi"><strong>{{ $n($r['eventos24h'], 'LOGIN_EXITOSO') }}</strong><span>Inicios de sesión correctos</span></div>
        <div class="kpi {{ $n($r['eventos24h'], 'LOGIN_FALLIDO') > 0 ? 'kpi-alerta' : '' }}"><strong>{{ $n($r['eventos24h'], 'LOGIN_FALLIDO') }}</strong><span>Inicios de sesión fallidos</span></div>
        <div class="kpi {{ $n($r['eventos24h'], 'ACCESO_DENEGADO') > 0 ? 'kpi-alerta' : '' }}"><strong>{{ $n($r['eventos24h'], 'ACCESO_DENEGADO') }}</strong><span>Accesos denegados</span></div>
        <div class="kpi {{ $n($r['eventos24h'], 'ERROR_CRITICO') > 0 ? 'kpi-alerta' : '' }}"><strong>{{ $n($r['eventos24h'], 'ERROR_CRITICO') }}</strong><span>Errores críticos</span></div>
    </div>

    <div class="seccion">
        <h2>Últimos eventos</h2>
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead><tr><th>Fecha</th><th>Evento</th><th>Descripción</th><th>Usuario o correo</th></tr></thead>
                <tbody>
                    @foreach ($recientes as $e)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($e->fecha)->format('d/m/Y H:i') }}</td>
                            <td>{{ $e->tipo_evento }}</td>
                            <td>{{ $e->descripcion }}</td>
                            <td>{{ $e->usuario_nombre ?? $e->correo_intentado ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p><a href="{{ route('reportes.auditoria') }}">Ver todos los eventos</a></p>
    </div>
@endsection