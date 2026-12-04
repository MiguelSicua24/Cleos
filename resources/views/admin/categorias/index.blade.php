@extends('layouts.app')

@section('title', 'Categorías')

@section('content')
    <h1>Categorías</h1>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('categorias.create') }}">Nueva categoría</a>
    </div>

    @forelse ($raices as $r)
        <div class="categoria">
            <div class="categoria-fila">
                <strong>{{ $r->nombre }}</strong>
                <span class="acciones">@include('admin.categorias._acciones', ['c' => $r])</span>
            </div>
            @foreach ($r->hijas as $h)
                <div class="categoria-fila categoria-hija">
                    <span>— {{ $h->nombre }}</span>
                    <span class="acciones">@include('admin.categorias._acciones', ['c' => $h])</span>
                </div>
            @endforeach
        </div>
    @empty
        <p>Aún no hay categorías.</p>
    @endforelse
@endsection