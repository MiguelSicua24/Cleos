<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalVirtual extends ModeloCleos
{
    protected $table = 'local_virtual';
    protected $primaryKey = 'id_local';

    // id_emprendedor no está aquí: lo asigna la relación Usuario::local().
    protected $fillable = [
        'nombre_tienda', 'url_tienda', 'descripcion', 'telefono_whatsapp',
        'logo_url', 'banner_url', 'eslogan', 'color_primario', 'color_secundario',
        'historia_marca', 'direccion', 'ciudad', 'estado',
    ];

    public function emprendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_emprendedor', 'id_usuario');
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'id_local', 'id_local');
    }

    public function scopeActivo(Builder $consulta): Builder
    {
        return $consulta->where('estado', 'ACTIVO');
    }
}