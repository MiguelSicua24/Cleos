<label for="nombre_tienda">¿Cómo se llama tu tienda?</label>
<input id="nombre_tienda" type="text" name="nombre_tienda" maxlength="100" required autofocus
       placeholder="Ej. Dulce Aroma Postres"
       value="{{ old('nombre_tienda', $local->nombre_tienda) }}">
@error('nombre_tienda') <p class="error">{{ $message }}</p> @enderror

<label for="url_tienda">Enlace de tu tienda</label>
<div class="enlace-tienda">
    <span class="enlace-base">{{ request()->getSchemeAndHttpHost() }}/tienda/</span>
    <input id="url_tienda" type="text" name="url_tienda" maxlength="100" required
           placeholder="dulce-aroma-postres" autocomplete="off"
           pattern="[a-z0-9]+(-[a-z0-9]+)*"
           title="Solo letras minúsculas, números y guiones. Ejemplo: dulce-aroma-postres"
           value="{{ old('url_tienda', $local->url_tienda) }}">
</div>
<p class="ayuda">Es la dirección que le compartes a tus clientes. Se escribe sola a partir del nombre; si quieres, cámbiala.
    Usa letras sin tildes, números y guiones (sin espacios).</p>
<p class="ayuda" id="vista-enlace"></p>
@error('url_tienda') <p class="error">{{ $message }}</p> @enderror

<label for="eslogan">Frase corta de tu tienda (opcional)</label>
<input id="eslogan" type="text" name="eslogan" maxlength="150"
       placeholder="Ej. Postres hechos en casa, con cariño"
       value="{{ old('eslogan', $local->eslogan) }}">
@error('eslogan') <p class="error">{{ $message }}</p> @enderror

<label for="descripcion">¿Qué vendes? (opcional)</label>
<input id="descripcion" type="text" name="descripcion" maxlength="255"
       placeholder="Ej. Tortas, cupcakes y postres para tus celebraciones"
       value="{{ old('descripcion', $local->descripcion) }}">
@error('descripcion') <p class="error">{{ $message }}</p> @enderror

<label for="telefono_whatsapp">Tu WhatsApp para que los clientes te escriban (opcional)</label>
<input id="telefono_whatsapp" type="tel" name="telefono_whatsapp" inputmode="tel" maxlength="20"
       placeholder="Ej. 300 123 4567"
       value="{{ old('telefono_whatsapp', $local->telefono_whatsapp) }}">
<p class="ayuda">Escribe tu número normal, con 10 dígitos. Nosotros le agregamos el indicativo de Colombia.</p>
@error('telefono_whatsapp') <p class="error">{{ $message }}</p> @enderror

<label for="ciudad">Ciudad (opcional)</label>
<input id="ciudad" type="text" name="ciudad" maxlength="80" placeholder="Ej. Bogotá"
       value="{{ old('ciudad', $local->ciudad) }}">
@error('ciudad') <p class="error">{{ $message }}</p> @enderror

<label for="direccion">Dirección del local (opcional)</label>
<input id="direccion" type="text" name="direccion" maxlength="150" placeholder="Ej. Calle 10 # 5-20, local 3"
       value="{{ old('direccion', $local->direccion) }}">
@error('direccion') <p class="error">{{ $message }}</p> @enderror

<label for="logo">Logo de tu tienda (opcional)</label>
@if ($local->logo_url)
    <img class="logo" src="{{ $local->logo_url }}" alt="Logo actual">
@endif
<input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
<p class="ayuda">Una imagen cuadrada se ve mejor. JPG, PNG o WEBP, máximo 2 MB.</p>
@error('logo') <p class="error">{{ $message }}</p> @enderror

<label for="banner">Imagen de portada (opcional)</label>
@if ($local->banner_url)
    <img class="portada" src="{{ $local->banner_url }}" alt="Portada actual">
@endif
<input id="banner" type="file" name="banner" accept="image/jpeg,image/png,image/webp">
<p class="ayuda">Una imagen ancha, como un paisaje. JPG, PNG o WEBP, máximo 2 MB.</p>
@error('banner') <p class="error">{{ $message }}</p> @enderror

<label for="color_primario">Color principal de tu tienda</label>
<input id="color_primario" type="color" name="color_primario"
       value="{{ old('color_primario', $local->color_primario ?? '#4f46e5') }}">
@error('color_primario') <p class="error">{{ $message }}</p> @enderror

<label for="color_secundario">Color de apoyo</label>
<input id="color_secundario" type="color" name="color_secundario"
       value="{{ old('color_secundario', $local->color_secundario ?? '#e0e7ff') }}">
@error('color_secundario') <p class="error">{{ $message }}</p> @enderror

<label for="historia_marca">Cuenta la historia de tu marca (opcional)</label>
<textarea id="historia_marca" name="historia_marca" rows="4" maxlength="1000"
          placeholder="Ej. Empezamos en la cocina de casa en 2022 y hoy llevamos dulces a toda la ciudad.">{{ old('historia_marca', $local->historia_marca) }}</textarea>
@error('historia_marca') <p class="error">{{ $message }}</p> @enderror

@if ($esEdicion && $local->estado !== 'SUSPENDIDO')
    <label for="estado">¿Tu tienda se ve en la vitrina?</label>
    <select id="estado" name="estado">
        <option value="ACTIVO" @selected(old('estado', $local->estado) === 'ACTIVO')>Sí, está abierta (visible en la vitrina)</option>
        <option value="INACTIVO" @selected(old('estado', $local->estado) === 'INACTIVO')>No, está cerrada (oculta)</option>
    </select>
    @error('estado') <p class="error">{{ $message }}</p> @enderror
@endif

<script>
(function () {
    var nombre = document.getElementById('nombre_tienda');
    var enlace = document.getElementById('url_tienda');
    var vista = document.getElementById('vista-enlace');
    var base = @json(request()->getSchemeAndHttpHost() . '/tienda/');
    var editadoAMano = enlace.value !== '';

    function aEnlace(t) {
        return t.toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 100);
    }
    function pintar() {
        vista.textContent = enlace.value ? 'Tus clientes entrarán a: ' + base + enlace.value : '';
    }
    nombre.addEventListener('input', function () {
        if (!editadoAMano) { enlace.value = aEnlace(nombre.value); }
        pintar();
    });
    enlace.addEventListener('input', function () {
        editadoAMano = true;
        enlace.value = enlace.value.toLowerCase().replace(/[^a-z0-9-]/g, '');
        pintar();
    });
    pintar();
})();
</script>
