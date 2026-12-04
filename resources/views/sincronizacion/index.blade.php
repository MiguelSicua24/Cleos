@extends('layouts.app')
@section('content')
<h1>Sincronización de productos</h1>
@if(session('ok')) <p style="color:green">{{ session('ok') }}</p> @endif
@if(session('error')) <p style="color:red">{{ session('error') }}</p> @endif

<a href="{{ route('sincronizacion.create') }}">Importar desde un enlace</a>

@if($importaciones->contains('estado', 'EN_PROCESO'))
    <meta http-equiv="refresh" content="5">
    <p>Procesando importaciones… esta página se actualiza sola.</p>
@endif

<table>
    <thead><tr><th>Fecha</th><th>Enlace</th><th>Estado</th><th>Resultado</th><th></th></tr></thead>
    <tbody>
    @forelse($importaciones as $i)
        <tr>
            <td>{{ $i->fecha_solicitud?->format('d/m/Y H:i') }}</td>
            <td>{{ \Illuminate\Support\Str::limit($i->url_red_social, 50) }}</td>
            <td>{{ $i->estado }}</td>
            <td>{{ $i->mensaje_resultado }}</td>
            <td>@if($i->productos_count) <a href="{{ route('sincronizacion.show', $i->id_importacion) }}">Ver productos</a> @endif</td>
        </tr>
    @empty
        <tr><td colspan="5">Aún no has importado nada.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $importaciones->links() }}
@endsection