<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends ModeloCleos
{
    protected $table = 'categoria';
    protected $primaryKey = 'id_categoria';

    // padre_clave es una columna generada por MySQL: nunca se escribe.
    protected $fillable = [
        'nombre', 'descripcion', 'icono', 'estado',
        'id_categoria_padre', 'id_administrador',
    ];

    public function padre(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria_padre', 'id_categoria');
    }

    public function hijas(): HasMany
    {
        return $this->hasMany(Categoria::class, 'id_categoria_padre', 'id_categoria');
    }

    public function scopeActiva(Builder $consulta): Builder
    {
        return $consulta->where('estado', 'ACTIVO');
    }

    public function etiqueta(): string
    {
        return $this->padre ? $this->padre->nombre . ' / ' . $this->nombre : $this->nombre;
    }
}