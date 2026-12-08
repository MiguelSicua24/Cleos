<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Variante extends ModeloCleos
{
    protected $table = 'variante';
    protected $primaryKey = 'id_variante';

    protected $fillable = ['talla', 'color', 'material', 'precio', 'stock_minimo'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class, 'id_variante', 'id_variante');
    }

    public function etiqueta(): string
    {
        return collect([$this->talla, $this->color, $this->material])->filter()->join(' · ')
            ?: 'Variante única';
    }

    // Una línea es mayorista cuando su cantidad alcanza el mínimo mayorista del producto.
    public function esMayorista(int $cantidad): bool
    {
        $umbral = $this->producto?->cantidad_mayorista;

        return $umbral !== null && $cantidad >= (int) $umbral;
    }
}