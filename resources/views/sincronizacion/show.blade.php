@extends('layouts.app')

@section('title', 'Producto traído')

@section('content')
    <p><a href="{{ route('sincronizacion.index') }}">&larr; Volver</a></p>
    <h1>Producto traído de tu red social</h1>
    <ul>
    @foreach($productos as $p)
        <li>{{ $p->nombre }}
            @if($p->estado === 'BORRADOR')
                — <a href="{{ route('sincronizacion.borrador.edit', $p->id_producto) }}">Revisar y publicar</a>
            @else
                — {{ $p->estado === 'ACTIVO' ? 'Ya está publicado' : 'Descartado' }}
            @endif
        </li>
    @endforeach
    </ul>
@endsection
