@extends('layouts.app')

@section('title', 'Editar categoría')

@section('content')
    <div class="tarjeta tarjeta-ancha">
        <h1>Editar categoría</h1>

        <form method="POST" action="{{ route('categorias.update', $categoria->id_categoria) }}">
            @csrf
            @method('PUT')
            @include('admin.categorias._form')
            <button type="submit" class="boton">Guardar cambios</button>
        </form>
    </div>
@endsection