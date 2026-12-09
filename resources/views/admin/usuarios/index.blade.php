@extends('layouts.app')

@section('title', 'Gestionar usuarios')

@section('content')
    <h1>Gestionar usuarios</h1>
    <p>Consulta las cuentas de la plataforma. Una cuenta bloqueada no puede ingresar y se le cierran las sesiones abiertas.</p>

    <form method="GET" action="{{ route('admin.usuarios.index') }}" class="buscador">
        <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por nombre o correo…">
        <select name="rol">
            <option value="">Todos los roles</option>
            @foreach ($roles as $r)
                <option value="{{ $r }}" @selected($rol === $r)>{{ ucfirst(strtolower($r)) }}</option>
            @endforeach
        </select>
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
            <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse ($usuarios as $u)
                <tr>
                    <td>{{ $u->nombre }}</td>
                    <td>{{ $u->correo }}</td>
                    <td>{{ $u->roles->pluck('nombre')->join(', ') }}</td>
                    <td><span class="insignia {{ $u->estado === 'ACTIVO' ? 'insignia-activo' : 'insignia-inactivo' }}">{{ $u->estado }}</span></td>
                    <td class="acciones">
                        @if ($u->id_usuario === auth()->user()->id_usuario)
                            <small>Es tu cuenta</small>
                        @elseif ($u->estado === 'BLOQUEADO')
                            <form method="POST" action="{{ route('admin.usuarios.estado', $u->id_usuario) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="estado" value="ACTIVO">
                                <button type="submit" class="boton-chico">Reactivar</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.usuarios.estado', $u->id_usuario) }}"
                                  onsubmit="return confirm('¿Bloquear la cuenta de {{ e($u->nombre) }}?');">
                                @csrf @method('PATCH')
                                <input type="hidden" name="estado" value="BLOQUEADO">
                                <button type="submit" class="boton-chico boton-peligro">Bloquear</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No hay usuarios con estos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $usuarios->links() }}
@endsection
