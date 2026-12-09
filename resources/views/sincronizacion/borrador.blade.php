@extends('layouts.app')

@section('title', 'Revisar producto')

@section('content')
    <div class="tarjeta tarjeta-ancha">
        <h1>Revisa tu producto antes de publicarlo</h1>
        <p>Esto fue lo que encontramos en tu publicación. Corrige lo que haga falta y completa lo que está vacío.</p>
        @error('general') <div class="aviso-error">{{ $message }}</div> @enderror

        @if($imagenes->isNotEmpty())
            <div class="galeria">
                @foreach($imagenes as $img)
                    <figure class="galeria-item"><img src="{{ asset('storage/' . $img->url_imagen) }}" alt="Foto traída de tu publicación"></figure>
                @endforeach
            </div>
        @else
            <p class="ayuda">No pudimos copiar fotos de la publicación. Puedes subir las tuyas aquí abajo.</p>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ route('sincronizacion.borrador.confirm', $producto->id_producto) }}">
            @csrf @method('PUT')

            <label for="nombre">Nombre del producto</label>
            <input id="nombre" name="nombre" maxlength="100" required placeholder="Ej. Camiseta de algodón"
                   value="{{ old('nombre', $producto->nombre) }}">
            @error('nombre') <p class="error">{{ $message }}</p> @enderror

            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="3" maxlength="255"
                      placeholder="Cuéntale al cliente cómo es tu producto">{{ old('descripcion', $producto->descripcion) }}</textarea>
            @error('descripcion') <p class="error">{{ $message }}</p> @enderror

            <label for="marca">Marca (si tiene)</label>
            <input id="marca" name="marca" maxlength="80" placeholder="Ej. Nova Wear" value="{{ old('marca', $producto->marca) }}">
            @error('marca') <p class="error">{{ $message }}</p> @enderror

            <label for="id_categoria">¿En qué categoría va?</label>
            <select id="id_categoria" name="id_categoria" required>
                <option value="">Elige una categoría…</option>
                @foreach($categorias as $c)
                    <option value="{{ $c->id_categoria }}" @selected(old('id_categoria') == $c->id_categoria)>{{ $c->nombre }}</option>
                @endforeach
            </select>
            @error('id_categoria') <p class="error">{{ $message }}</p> @enderror

            <label for="talla">Talla (si aplica)</label>
            <input id="talla" name="talla" maxlength="20" placeholder="Ej. M, 38, Única" value="{{ old('talla') }}">
            @error('talla') <p class="error">{{ $message }}</p> @enderror

            <label for="color">Color (si aplica)</label>
            <input id="color" name="color" maxlength="30" placeholder="Ej. Blanco" value="{{ old('color') }}">
            @error('color') <p class="error">{{ $message }}</p> @enderror

            <label for="precio">Precio en pesos</label>
            <input id="precio" type="number" step="1" min="0" name="precio" required placeholder="Ej. 45000" value="{{ old('precio') }}">
            <p class="ayuda">Escríbelo sin puntos ni signos. Ejemplo: 45000.</p>
            @error('precio') <p class="error">{{ $message }}</p> @enderror

            <label for="stock_inicial">¿Cuántas unidades tienes?</label>
            <input id="stock_inicial" type="number" min="0" name="stock_inicial" required placeholder="Ej. 10" value="{{ old('stock_inicial', 0) }}">
            @error('stock_inicial') <p class="error">{{ $message }}</p> @enderror

            <label for="stock_minimo">Avísame cuando queden menos de…</label>
            <input id="stock_minimo" type="number" min="0" name="stock_minimo" required placeholder="Ej. 3" value="{{ old('stock_minimo', 0) }}">
            <p class="ayuda">Te avisaremos cuando las unidades bajen de este número. Escribe 0 si no quieres aviso.</p>
            @error('stock_minimo') <p class="error">{{ $message }}</p> @enderror

            <label for="imagenes">Agregar más fotos (opcional)</label>
            <input id="imagenes" type="file" name="imagenes[]" accept="image/jpeg,image/png,image/webp" multiple>
            <p class="ayuda">JPG, PNG o WEBP, máximo 2 MB cada una.</p>
            @error('imagenes.*') <p class="error">{{ $message }}</p> @enderror

            <button type="submit" class="boton">Publicar en mi tienda</button>
        </form>

        <form method="POST" action="{{ route('sincronizacion.borrador.discard', $producto->id_producto) }}"
              onsubmit="return confirm('¿Descartar este producto? No se publicará.');">
            @csrf
            <button type="submit" class="boton-chico boton-peligro">Descartar</button>
        </form>
    </div>
@endsection
