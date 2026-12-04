<span class="insignia insignia-{{ strtolower($c->estado) }}">{{ $c->estado }}</span>
<a class="boton-chico" href="{{ route('categorias.edit', $c->id_categoria) }}">Editar</a>
@if ($c->estado === 'ACTIVO')
    <form method="POST" action="{{ route('categorias.destroy', $c->id_categoria) }}"
          onsubmit="return confirm('¿Dejar esta categoría inactiva?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="boton-chico boton-peligro">Desactivar</button>
    </form>
@endif