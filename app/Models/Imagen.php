<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Imagen extends ModeloCleos
{
    protected $table = 'imagen';
    protected $primaryKey = 'id_imagen';

    protected $fillable = ['url_imagen', 'orden', 'id_producto', 'id_variante'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    // Ruta pública lista para usar en <img src="...">.
    public function getUrlPublicaAttribute(): string
    {
        // Los datos de prueba guardan enlaces completos; las fotos subidas guardan una ruta en el disco público.
        return preg_match('#^https?://#i', $this->url_imagen)
            ? $this->url_imagen
            : asset('storage/' . $this->url_imagen);
    }
}
