@extends('layouts.app')

@section('title', 'Crear mi tienda')

@section('content')
    <div class="tarjeta tarjeta-ancha">
        <h1>Crea tu tienda</h1>
        <p>Solo necesitas el nombre para empezar. Lo demás lo puedes completar después.</p>

        <form method="POST" enctype="multipart/form-data" action="{{ route('mitienda.store') }}">
            @csrf
            @include('tienda.mi-tienda._form', ['esEdicion' => false])
            <button type="submit" class="boton">Crear tienda</button>
        </form>
    </div>
@endsection