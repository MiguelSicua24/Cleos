<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoStock extends ModeloCleos
{
    protected $table = 'movimiento_stock';
    protected $primaryKey = 'id_movimiento';

    protected $fillable = ['tipo_movimiento', 'cantidad', 'motivo'];

    public function variante(): BelongsTo
    {
        return $this->belongsTo(Variante::class, 'id_variante', 'id_variante');
    }
}