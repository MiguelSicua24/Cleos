@extends('layouts.app')

@section('title', 'Traer producto desde mi red social')

@section('content')
    <p><a href="{{ route('sincronizacion.index') }}">&larr; Volver a mis importaciones</a></p>

    <div class="tarjeta tarjeta-ancha">
        <h1>Trae un producto desde tu red social</h1>
        <p>Pega el enlace de una publicación de Instagram, Facebook o TikTok donde muestras tu producto.
            Nosotros copiamos la foto y la descripción para que no tengas que escribirlas.</p>

        <ol class="pasos">
            <li>Abre tu publicación en la red social.</li>
            <li>Toca <strong>Compartir</strong> y luego <strong>Copiar enlace</strong>.</li>
            <li>Pega el enlace aquí abajo y toca <strong>Traer producto</strong>.</li>
        </ol>

        @if(session('duplicado'))
            <div class="aviso-error">Ese enlace ya lo habías traído antes. Si quieres traerlo otra vez, marca la casilla de abajo.</div>
        @endif

        <form method="POST" action="{{ route('sincronizacion.store') }}">
            @csrf
            <label for="url_red_social">Enlace de tu publicación</label>
            <input id="url_red_social" type="url" name="url_red_social" required maxlength="500"
                   placeholder="https://www.instagram.com/p/XXXXXXXXXXX/"
                   pattern="https?://.*(instagram\.com|facebook\.com|fb\.com|fb\.watch|tiktok\.com).*"
                   title="Pega un enlace de Instagram, Facebook o TikTok"
                   value="{{ old('url_red_social') }}">
            <p class="ayuda">Solo funciona con publicaciones públicas.</p>
            @error('url_red_social') <p class="error">{{ $message }}</p> @enderror

            @if(session('duplicado'))
                <label class="check"><input type="checkbox" name="forzar" value="1"> Sí, traerlo de nuevo</label>
            @endif

            <button type="submit" class="boton">Traer producto</button>
        </form>

        <p class="ayuda">¿Prefieres escribirlo tú? <a href="{{ route('productos.create') }}">Crear el producto a mano</a>.</p>
    </div>
@endsection
