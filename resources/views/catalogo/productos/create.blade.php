@extends('layouts.app')

@section('title', 'Nuevo producto')

@section('content')
    <div class="tarjeta tarjeta-ancha">
        <h1>Nuevo producto</h1>
        <p>Se crea como borrador. Después agregas las variantes (talla, color, precio y stock).</p>

        <form method="POST" action="{{ route('productos.store') }}">
            @csrf
            @include('catalogo.productos._form')
            <button type="submit" class="boton">Crear producto</button>
        </form>
    </div>
@endsection