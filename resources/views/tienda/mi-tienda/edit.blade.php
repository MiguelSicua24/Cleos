@extends('layouts.app')

@section('title', 'Editar mi tienda')

@section('content')
    <div class="tarjeta tarjeta-ancha">
        <h1>Editar mi tienda</h1>

        <form method="POST" enctype="multipart/form-data" action="{{ route('mitienda.update') }}">
            @csrf
            @method('PUT')
            @include('tienda.mi-tienda._form', ['esEdicion' => true])
            <button type="submit" class="boton">Guardar cambios</button>
        </form>
    </div>
@endsection