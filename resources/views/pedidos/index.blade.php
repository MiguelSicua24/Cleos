@extends('layouts.app')

@section('title', 'Mis pedidos')

@section('content')
    <h1>Mis pedidos</h1>

    @if ($pedidos->isEmpty())
        <p>Todavía no tienes pedidos.</p>
        <p><a class="boton-chico" href="{{ route('catalogo.index') }}">Ver catálogo</a></p>
    @else
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr><th>N.°</th><th>Fecha</th><th>Tienda</th><th>Tipo</th><th>Estado</th><th>Total</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($pedidos as $p)
                        <tr>
                            <td>#{{ $p->id_pedido }}</td>
                            <td>{{ $p->fecha_solicitud->format('d/m/Y H:i') }}</td>
                            <td>{{ $p->local->nombre_tienda }}</td>
                            <td><span class="insignia {{ $p->esNormal() ? 'insignia-normal' : 'insignia-mayor' }}">{{ $p->esNormal() ? 'Normal' : 'Mayorista' }}</span></td>
                            <td><span class="insignia insignia-{{ strtolower($p->estado) }}">{{ $p->estado }}</span></td>
                            <td>${{ number_format($p->totalVigente(), 0, ',', '.') }}</td>
                            <td><a class="boton-chico" href="{{ route('pedidos.show', $p->id_pedido) }}">Ver</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $pedidos->links() }}
    @endif
@endsection