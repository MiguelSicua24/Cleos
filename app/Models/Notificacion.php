<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notificacion extends ModeloCleos
{
    protected $table = 'notificacion';
    protected $primaryKey = 'id_notificacion';

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_destinatario', 'id_usuario');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(Variante::class, 'id_variante', 'id_variante');
    }
}