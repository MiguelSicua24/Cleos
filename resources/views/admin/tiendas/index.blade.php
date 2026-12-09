@extends('layouts.app')

@section('title', 'Gestionar tiendas')

@section('content')
    <h1>Gestionar tiendas</h1>
    <p>Consulta todas las tiendas de la plataforma. Si una tienda incumple las normas, puedes suspenderla: dejará de verse en la vitrina y su dueño no podrá reactivarla.</p>

    <form method="GET" action="{{ route('admin.tiendas.index') }}" class="buscador">
        <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por nombre, enlace o ciudad…">
        <select name="estado">
            <option value="">Todos los estados</option>
            @foreach ($estados as $e)
                <option value="{{ $e }}" @selected($estado === $e)>{{ ucfirst(strtolower($e)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="boton-chico">Filtrar</button>
    </form>

    <div class="tabla-envoltura">
        <table class="tabla">
            <thead><tr><th>Tienda</th><th>Emprendedor</th><th>Ciudad</th><th>Productos</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse ($tiendas as $t)
                <tr>
                    <td>
                        @if ($t->estado === 'ACTIVO')
                            <a href="{{ route('tienda.show', $t->url_tienda) }}">{{ $t->nombre_tienda }}</a>
                        @else
                            {{ $t->nombre_tienda }}
                        @endif
                        <br><small>/tienda/{{ $t->url_tienda }}</small>
                    </td>
                    <td>{{ $t->emprendedor?->nombre }}<br><small>{{ $t->emprendedor?->correo }}</small></td>
                    <td>{{ $t->ciudad ?? '—' }}</td>
                    <td>{{ $t->productos_count }}</td>
                    <td><span class="insignia insignia-{{ strtolower($t->estado) }}">{{ $t->estado }}</span></td>
                    <td class="acciones">
                        @if ($t->estado === 'SUSPENDIDO')
                            <form method="POST" action="{{ route('admin.tiendas.estado', $t->id_local) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="estado" value="ACTIVO">
                                <button type="submit" class="boton-chico">Reactivar</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.tiendas.estado', $t->id_local) }}"
                                  onsubmit="return confirm('¿Suspender la tienda {{ e($t->nombre_tienda) }}? Dejará de verse en la vitrina.');">
                                @csrf @method('PATCH')
                                <input type="hidden" name="estado" value="SUSPENDIDO">
                                <button type="submit" class="boton-chico boton-peligro">Suspender</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No hay tiendas con estos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $tiendas->links() }}
@endsection
