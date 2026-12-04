@php
    $campos = [
        'nombre_tienda'     => ['Nombre de la tienda', 'text'],
        'url_tienda'        => ['Dirección web (minúsculas, números y guiones)', 'text'],
        'eslogan'           => ['Eslogan', 'text'],
        'descripcion'       => ['Descripción corta', 'text'],
        'telefono_whatsapp' => ['WhatsApp con código de país (ej. +573001234567)', 'text'],
        'ciudad'            => ['Ciudad', 'text'],
        'direccion'         => ['Dirección', 'text'],
        'logo_url'          => ['Enlace del logo (https://...)', 'url'],
        'banner_url'        => ['Enlace del banner (https://...)', 'url'],
    ];
@endphp

@foreach ($campos as $nombre => [$etiqueta, $tipo])
    <label for="{{ $nombre }}">{{ $etiqueta }}</label>
    <input id="{{ $nombre }}" type="{{ $tipo }}" name="{{ $nombre }}"
           value="{{ old($nombre, $local->$nombre) }}"
           @if (in_array($nombre, ['nombre_tienda', 'url_tienda'])) required @endif>
    @error($nombre) <p class="error">{{ $message }}</p> @enderror
@endforeach

<label for="color_primario">Color principal</label>
<input id="color_primario" type="color" name="color_primario"
       value="{{ old('color_primario', $local->color_primario ?? '#4f46e5') }}">
@error('color_primario') <p class="error">{{ $message }}</p> @enderror

<label for="color_secundario">Color secundario</label>
<input id="color_secundario" type="color" name="color_secundario"
       value="{{ old('color_secundario', $local->color_secundario ?? '#e0e7ff') }}">
@error('color_secundario') <p class="error">{{ $message }}</p> @enderror

<label for="historia_marca">Historia de la marca</label>
<textarea id="historia_marca" name="historia_marca" rows="4">{{ old('historia_marca', $local->historia_marca) }}</textarea>
@error('historia_marca') <p class="error">{{ $message }}</p> @enderror

@if ($esEdicion && $local->estado !== 'SUSPENDIDO')
    <label for="estado">Estado de la tienda</label>
    <select id="estado" name="estado">
        <option value="ACTIVO" @selected(old('estado', $local->estado) === 'ACTIVO')>Activa (visible en la vitrina)</option>
        <option value="INACTIVO" @selected(old('estado', $local->estado) === 'INACTIVO')>Inactiva (oculta)</option>
    </select>
    @error('estado') <p class="error">{{ $message }}</p> @enderror
@endif