<label for="nombre">¿Cómo se llama tu producto?</label>
<input id="nombre" type="text" name="nombre" maxlength="100" required
       placeholder="Ej. Camiseta de algodón"
       value="{{ old('nombre', $producto->nombre) }}">
@error('nombre') <p class="error">{{ $message }}</p> @enderror

<label for="descripcion">Cuéntale al cliente cómo es</label>
<textarea id="descripcion" name="descripcion" rows="3" maxlength="255"
          placeholder="Ej. Tela suave y fresca, ideal para el día a día. Lavable a máquina.">{{ old('descripcion', $producto->descripcion) }}</textarea>
<p class="ayuda">Máximo 255 letras. Es opcional, pero ayuda a vender.</p>
@error('descripcion') <p class="error">{{ $message }}</p> @enderror

<label for="marca">Marca (si tiene)</label>
<input id="marca" type="text" name="marca" maxlength="80" placeholder="Ej. Nova Wear"
       value="{{ old('marca', $producto->marca) }}">
@error('marca') <p class="error">{{ $message }}</p> @enderror

<label for="codigo_referencia">Código para ubicarlo en tu inventario (opcional)</label>
<input id="codigo_referencia" type="text" name="codigo_referencia" maxlength="50" placeholder="Ej. CAM-001"
       value="{{ old('codigo_referencia', $producto->codigo_referencia) }}">
<p class="ayuda">Es un código tuyo, para reconocerlo rápido. No puede repetirse en tu tienda.</p>
@error('codigo_referencia') <p class="error">{{ $message }}</p> @enderror

<label for="cantidad_mayorista">¿Desde cuántas unidades vendes al por mayor? (opcional)</label>
<input id="cantidad_mayorista" type="number" min="2" max="1000000" placeholder="Ej. 12"
       name="cantidad_mayorista" value="{{ old('cantidad_mayorista', $producto->cantidad_mayorista) }}">
<p class="ayuda">Si un cliente pide esta cantidad o más, tú le envías el precio especial.</p>
@error('cantidad_mayorista') <p class="error">{{ $message }}</p> @enderror

<label>¿En qué categoría va?</label>
<div class="checks">
    @forelse ($categorias as $c)
        <label class="check">
            <input type="checkbox" name="categorias[]" value="{{ $c->id_categoria }}"
                   @checked(in_array($c->id_categoria, old('categorias', $seleccion)))>
            {{ $c->etiqueta() }}
        </label>
    @empty
        <p>Todavía no hay categorías disponibles. Pídele al administrador que las cree.</p>
    @endforelse
</div>
@error('categorias.*') <p class="error">{{ $message }}</p> @enderror
