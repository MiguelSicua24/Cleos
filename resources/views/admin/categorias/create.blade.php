@extends('layouts.app')

@section('title', 'Nueva categoría')

@section('content')
    <div class="tarjeta tarjeta-ancha">
        <h1>Nueva categoría</h1>

        <form method="POST" action="{{ route('categorias.store') }}">
            @csrf
            @include('admin.categorias._form')
            <button type="submit" class="boton">Crear categoría</button>
        </form>
    </div>
@endsection