<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetallePedido extends ModeloCleos
{
    protected $table = 'detalle_pedido';
    protected $primaryKey = 'id_detalle';

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(Variante::class, 'id_variante', 'id_variante');
    }

    public function cantidadVigente(): int
    {
        return (int) ($this->cantidad_cotizada ?? $this->cantidad_solicitada);
    }

    public function subtotal(): float
    {
        return (float) $this->precio_unitario * $this->cantidadVigente();
    }
}