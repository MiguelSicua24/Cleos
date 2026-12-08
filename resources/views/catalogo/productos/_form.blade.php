<label for="nombre">Nombre</label>
<input id="nombre" type="text" name="nombre" value="{{ old('nombre', $producto->nombre) }}" required>
@error('nombre') <p class="error">{{ $message }}</p> @enderror

<label for="descripcion">Descripción</label>
<input id="descripcion" type="text" name="descripcion" value="{{ old('descripcion', $producto->descripcion) }}">
@error('descripcion') <p class="error">{{ $message }}</p> @enderror

<label for="marca">Marca</label>
<input id="marca" type="text" name="marca" value="{{ old('marca', $producto->marca) }}">
@error('marca') <p class="error">{{ $message }}</p> @enderror

<label for="codigo_referencia">Código de referencia (opcional, único en tu tienda)</label>
<input id="codigo_referencia" type="text" name="codigo_referencia" value="{{ old('codigo_referencia', $producto->codigo_referencia) }}">
@error('codigo_referencia') <p class="error">{{ $message }}</p> @enderror
<label for="cantidad_mayorista">Mínimo mayorista (opcional). Desde esta cantidad por variante, la venta se cotiza</label>
<input id="cantidad_mayorista" type="number" min="2" name="cantidad_mayorista"
       value="{{ old('cantidad_mayorista', $producto->cantidad_mayorista) }}">
@error('cantidad_mayorista') <p class="error">{{ $message }}</p> @enderror

<label>Categorías</label>
<div class="checks">
    @forelse ($categorias as $c)
        <label class="check">
            <input type="checkbox" name="categorias[]" value="{{ $c->id_categoria }}"
                   @checked(in_array($c->id_categoria, old('categorias', $seleccion)))>
            {{ $c->etiqueta() }}
        </label>
    @empty
        <p>No hay categorías activas. Pide al administrador que las cree.</p>
    @endforelse
</div>
@error('categorias.*') <p class="error">{{ $message }}</p> @enderror