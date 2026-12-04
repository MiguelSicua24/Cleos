<label for="nombre">Nombre</label>
<input id="nombre" type="text" name="nombre" value="{{ old('nombre', $categoria->nombre) }}" required>
@error('nombre') <p class="error">{{ $message }}</p> @enderror

<label for="descripcion">Descripción (opcional)</label>
<input id="descripcion" type="text" name="descripcion" value="{{ old('descripcion', $categoria->descripcion) }}">
@error('descripcion') <p class="error">{{ $message }}</p> @enderror

<label for="id_categoria_padre">Categoría principal</label>
<select id="id_categoria_padre" name="id_categoria_padre">
    <option value="">Ninguna (es una categoría principal)</option>
    @foreach ($padres as $p)
        <option value="{{ $p->id_categoria }}"
                @selected((string) old('id_categoria_padre', $categoria->id_categoria_padre) === (string) $p->id_categoria)>
            {{ $p->nombre }}
        </option>
    @endforeach
</select>
@error('id_categoria_padre') <p class="error">{{ $message }}</p> @enderror

@if ($categoria->exists)
    <label for="estado">Estado</label>
    <select id="estado" name="estado">
        <option value="ACTIVO" @selected(old('estado', $categoria->estado) === 'ACTIVO')>Activa</option>
        <option value="INACTIVO" @selected(old('estado', $categoria->estado) === 'INACTIVO')>Inactiva</option>
    </select>
    @error('estado') <p class="error">{{ $message }}</p> @enderror
@endif