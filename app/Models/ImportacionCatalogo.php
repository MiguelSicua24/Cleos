<?php

namespace App\Models;

class ImportacionCatalogo extends ModeloCleos
{
    protected $table = 'importacion_catalogo';
    protected $primaryKey = 'id_importacion';
    protected $fillable = ['url_red_social', 'estado', 'mensaje_resultado', 'id_local'];
    protected $casts = ['fecha_solicitud' => 'datetime'];

    public function local(): \Illuminate\Database\Eloquent\Relations\BelongsTo
        {
            return $this->belongsTo(LocalVirtual::class, 'id_local', 'id_local');
        }
    
    public function productos(): \Illuminate\Database\Eloquent\Relations\HasMany
        {
          return $this->hasMany(Producto::class, 'id_importacion', 'id_importacion');
        }
}

