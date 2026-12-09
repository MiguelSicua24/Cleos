<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends ModeloCleos
{
    protected $table = 'producto';
    protected $primaryKey = 'id_producto';

    protected $fillable = ['nombre', 'descripcion', 'marca', 'codigo_referencia', 'cantidad_mayorista', 'estado'];

    public function local(): BelongsTo
    {
        return $this->belongsTo(LocalVirtual::class, 'id_local', 'id_local');
    }

    public function variantes(): HasMany
    {
        return $this->hasMany(Variante::class, 'id_producto', 'id_producto');
    }

    // Galería del producto (RF-17). El orden 1 es la imagen principal.
    public function imagenes(): HasMany
    {
        return $this->hasMany(Imagen::class, 'id_producto', 'id_producto')->orderBy('orden');
    }

    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'categoria_producto', 'id_producto', 'id_categoria');
    }

    public function scopeActivo(Builder $consulta): Builder
    {
        return $consulta->where('estado', 'ACTIVO');
    }

    // Vitrina pública: producto activo y de una tienda activa.
    public function scopePublico(Builder $consulta): Builder
    {
        return $consulta
            ->where('producto.estado', 'ACTIVO')
            ->whereHas('local', fn (Builder $l) => $l->where('estado', 'ACTIVO'));
    }

    public function scopeBuscar(Builder $consulta, string $texto): Builder
    {
        return $consulta->where(function (Builder $q) use ($texto) {
            $q->where('nombre', 'like', "%{$texto}%")
              ->orWhere('descripcion', 'like', "%{$texto}%")
              ->orWhere('marca', 'like', "%{$texto}%");
        });
    }
}