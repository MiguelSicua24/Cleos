<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends ModeloCleos
{
    protected $table = 'pedido';
    protected $primaryKey = 'id_pedido';

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'datetime',
            'fecha_cotizacion' => 'datetime',
            'fecha_confirmacion' => 'datetime',
            'fecha_cierre' => 'datetime',
            'plazo_estimado' => 'date',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_cliente', 'id_usuario');
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(LocalVirtual::class, 'id_local', 'id_local');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'id_pedido', 'id_pedido');
    }

    public function esNormal(): bool
    {
        return $this->tipo === 'NORMAL';
    }

    // Total vigente: usa la cantidad cotizada si existe; si no, la solicitada.
    public function totalVigente(): float
    {
        return (float) $this->detalles->sum(fn (DetallePedido $d) => $d->subtotal());
    }
}