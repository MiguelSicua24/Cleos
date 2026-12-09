@extends('layouts.app')

@section('title', 'Mis productos')

@section('content')
    <h1>Mis productos</h1>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('productos.create') }}">Crear producto</a>
        <a class="boton-chico boton-claro" href="{{ route('sincronizacion.index') }}">Traer desde mi red social</a>
    </div>

    <form method="GET" action="{{ route('productos.index') }}" class="buscador">
        <input type="search" name="q" value="{{ $q }}" placeholder="Buscar por nombre, marca o descripción...">
        <select name="estado">
            <option value="">Todos los estados</option>
            @foreach (['BORRADOR', 'ACTIVO', 'INACTIVO'] as $e)
                <option value="{{ $e }}" @selected($estado === $e)>{{ $e }}</option>
            @endforeach
        </select>
        <button type="submit" class="boton-chico">Filtrar</button>
    </form>

    @if ($productos->isEmpty())
        <p>No hay productos para mostrar.</p>
    @else
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Código</th>
                        <th>Estado</th>
                        <th>Variantes</th>
                        <th>Stock total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($productos as $p)
                        <tr>
                            <td>{{ $p->nombre }}</td>
                            <td>{{ $p->codigo_referencia ?? '—' }}</td>
                            <td><span class="insignia insignia-{{ strtolower($p->estado) }}">{{ $p->estado }}</span></td>
                            <td>{{ $p->variantes_count }}</td>
                            <td>{{ $p->variantes_sum_stock_actual ?? 0 }}</td>
                            <td class="acciones">
                                <a class="boton-chico" href="{{ route('productos.edit', $p->id_producto) }}">Editar</a>
                                @if ($p->estado === 'ACTIVO')
                                    <form method="POST" action="{{ route('productos.estado', $p->id_producto) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="INACTIVO">
                                        <button type="submit" class="boton-chico boton-peligro">Desactivar</button>
                                    </form>
                                @elseif ($p->estado === 'INACTIVO')
                                    <form method="POST" action="{{ route('productos.estado', $p->id_producto) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="ACTIVO">
                                        <button type="submit" class="boton-chico">Activar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $productos->links() }}
    @endif
@endsection