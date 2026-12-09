@extends('layouts.app')

@section('title', 'Nuevo producto')

@section('content')
    <div class="tarjeta tarjeta-ancha">
        <h1>Nuevo producto</h1>
        <p>Primero llena los datos y sube tus fotos. En el siguiente paso agregas tallas, colores, precio y cantidad disponible.</p>
        <p class="ayuda">¿Ya publicaste el producto en Instagram, Facebook o TikTok?
            <a href="{{ route('sincronizacion.create') }}">Tráelo desde tu red social</a> y te ahorras escribirlo.</p>

        <form method="POST" action="{{ route('productos.store') }}" enctype="multipart/form-data">
            @csrf
            @include('catalogo.productos._form')

            <label for="imagenes">Fotos del producto (opcional)</label>
            <input id="imagenes" type="file" name="imagenes[]" accept="image/jpeg,image/png,image/webp" multiple>
            <p class="ayuda">Hasta 5 fotos en JPG, PNG o WEBP, de máximo 2 MB cada una. La primera será la principal.</p>
            @error('imagenes') <p class="error">{{ $message }}</p> @enderror
            @error('imagenes.*') <p class="error">{{ $message }}</p> @enderror

            <button type="submit" class="boton">Guardar y continuar</button>
        </form>
    </div>
@endsection
