@extends('layouts.app')
@section('content')
<h1>Revisar producto importado</h1>
@error('general') <p style="color:red">{{ $message }}</p> @enderror
@foreach($imagenes as $img)
    <img src="{{ asset('storage/' . $img->url_imagen) }}" alt="" style="max-width:160px">
@endforeach

<form method="POST" action="{{ route('sincronizacion.borrador.confirm', $producto->id_producto) }}">
    @csrf @method('PUT')
    <label>Nombre <input name="nombre" value="{{ old('nombre', $producto->nombre) }}" required></label>
    <label>Descripción <textarea name="descripcion">{{ old('descripcion', $producto->descripcion) }}</textarea></label>
    <label>Marca <input name="marca" value="{{ old('marca', $producto->marca) }}"></label>
    <label>Categoría
        <select name="id_categoria" required>
            <option value="">Selecciona…</option>
            @foreach($categorias as $c)
                <option value="{{ $c->id_categoria }}" @selected(old('id_categoria') == $c->id_categoria)>{{ $c->nombre }}</option>
            @endforeach
        </select>
    </label>
    <label>Talla <input name="talla" value="{{ old('talla') }}"></label>
    <label>Color <input name="color" value="{{ old('color') }}"></label>
    <label>Precio <input type="number" step="0.01" min="0" name="precio" value="{{ old('precio') }}" required></label>
    <label>Stock inicial <input type="number" min="0" name="stock_inicial" value="{{ old('stock_inicial', 0) }}" required></label>
    <label>Stock mínimo (alerta) <input type="number" min="0" name="stock_minimo" value="{{ old('stock_minimo', 0) }}" required></label>

    @foreach($errors->except('general')->all() as $e) <p style="color:red">{{ $e }}</p> @endforeach
    <button type="submit">Confirmar y publicar</button>
</form>

<form method="POST" action="{{ route('sincronizacion.borrador.discard', $producto->id_producto) }}">
    @csrf <button type="submit">Descartar borrador</button>
</form>
@endsection