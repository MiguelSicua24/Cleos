@extends('layouts.app')
@section('content')
<h1>Productos de la importación #{{ $importacion->id_importacion }}</h1>
<ul>
@foreach($productos as $p)
    <li>{{ $p->nombre }} ({{ $p->estado }})
        @if($p->estado === 'BORRADOR')
            <a href="{{ route('sincronizacion.borrador.edit', $p->id_producto) }}">Revisar y publicar</a>
        @endif
    </li>
@endforeach
</ul>
<a href="{{ route('sincronizacion.index') }}">Volver</a>
@endsection