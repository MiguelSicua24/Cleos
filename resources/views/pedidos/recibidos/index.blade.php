@extends('layouts.app')

@section('title', 'Pedidos recibidos')

@section('content')
    <h1>Pedidos recibidos</h1>

    <p class="filtros-estado">
        <a href="{{ route('recibidos.index') }}">Todos</a>
        @foreach ($estados as $e)
            · <a href="{{ route('recibidos.index', ['estado' => $e]) }}">{{ ucfirst(strtolower($e)) }}</a>
        @endforeach
    </p>

    @if ($pedidos->isEmpty())
        <p>No hay pedidos{{ $estado ? ' en estado ' . strtolower($estado) : '' }}.</p>
    @else
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr><th>N.°</th><th>Fecha</th><th>Cliente</th><th>Tipo</th><th>Estado</th><th>Total</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($pedidos as $p)
                        <tr>
                            <td>#{{ $p->id_pedido }}</td>
                            <td>{{ $p->fecha_solicitud->format('d/m/Y H:i') }}</td>
                            <td>{{ $p->cliente->nombre }}</td>
                            <td><span class="insignia {{ $p->esNormal() ? 'insignia-normal' : 'insignia-mayor' }}">{{ $p->esNormal() ? 'Normal' : 'Mayorista' }}</span></td>
                            <td><span class="insignia insignia-{{ strtolower($p->estado) }}">{{ $p->estado }}</span></td>
                            <td>${{ number_format($p->totalVigente(), 0, ',', '.') }}</td>
                            <td>
                                <a class="boton-chico" href="{{ route('recibidos.show', $p->id_pedido) }}">
                                    {{ $p->estado === 'SOLICITADO' ? 'Cotizar' : 'Ver' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $pedidos->links() }}
    @endif
@endsection