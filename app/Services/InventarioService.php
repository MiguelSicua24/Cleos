<?php

namespace App\Services;

use App\Models\LocalVirtual;
use App\Models\MovimientoStock;
use App\Models\Variante;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class InventarioService
{
    public const ESTADOS = ['BORRADOR', 'ACTIVO', 'INACTIVO'];
    public const ALERTAS = ['agotado', 'bajo', 'alerta'];

    public function __construct(private readonly LocalVirtual $local)
    {
    }

    public static function situacion(int $stock, int $minimo): string
    {
        if ($stock === 0) {
            return 'Agotado';
        }

        return $stock <= $minimo ? 'Bajo' : 'Normal';
    }

    private function base(): Builder
    {
        return Variante::query()
            ->join('producto', 'producto.id_producto', '=', 'variante.id_producto')
            ->where('producto.id_local', $this->local->id_local);
    }

    public function detalle(string $q = '', ?string $estado = null, ?string $alerta = null): Builder
    {
        return $this->base()
            ->select([
                'variante.id_variante', 'variante.talla', 'variante.color', 'variante.material',
                'variante.precio', 'variante.stock_actual', 'variante.stock_minimo',
                'producto.nombre as producto_nombre',
                'producto.codigo_referencia',
                'producto.estado as producto_estado',
            ])
            ->when($q !== '', function (Builder $c) use ($q) {
                $c->where(function (Builder $d) use ($q) {
                    $d->where('producto.nombre', 'like', "%{$q}%")
                      ->orWhere('producto.marca', 'like', "%{$q}%")
                      ->orWhere('producto.codigo_referencia', 'like', "%{$q}%");
                });
            })
            ->when(in_array($estado, self::ESTADOS, true), fn (Builder $c) => $c->where('producto.estado', $estado))
            ->when($alerta === 'agotado', fn (Builder $c) => $c->where('variante.stock_actual', 0))
            ->when($alerta === 'bajo', fn (Builder $c) => $c
                ->where('variante.stock_actual', '>', 0)
                ->whereColumn('variante.stock_actual', '<=', 'variante.stock_minimo'))
            ->when($alerta === 'alerta', fn (Builder $c) => $c
                ->whereColumn('variante.stock_actual', '<=', 'variante.stock_minimo'))
            ->orderBy('producto.nombre')
            ->orderBy('variante.id_variante');
    }

    public function resumen(): array
    {
        $fila = $this->base()->selectRaw(
            'COUNT(*) AS variantes,
             COALESCE(SUM(variante.stock_actual), 0) AS unidades,
             COALESCE(SUM(variante.precio * variante.stock_actual), 0) AS valor,
             COALESCE(SUM(variante.stock_actual = 0), 0) AS agotadas,
             COALESCE(SUM(variante.stock_actual > 0 AND variante.stock_actual <= variante.stock_minimo), 0) AS bajas'
        )->first();

        $porEstado = $this->local->productos()
            ->selectRaw('estado, COUNT(*) AS total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return [
            'variantes' => (int) $fila->variantes,
            'unidades' => (int) $fila->unidades,
            'valor' => (float) $fila->valor,
            'agotadas' => (int) $fila->agotadas,
            'bajas' => (int) $fila->bajas,
            'productos' => [
                'BORRADOR' => (int) ($porEstado['BORRADOR'] ?? 0),
                'ACTIVO' => (int) ($porEstado['ACTIVO'] ?? 0),
                'INACTIVO' => (int) ($porEstado['INACTIVO'] ?? 0),
            ],
        ];
    }

    public function stockPorProducto(int $limite = 8): Collection
    {
        return $this->local->productos()
            ->withSum('variantes', 'stock_actual')
            ->orderByDesc('variantes_sum_stock_actual')
            ->orderBy('nombre')
            ->limit($limite)
            ->get();
    }

    public function enAlerta(int $limite = 10): Collection
    {
        return $this->detalle()
            ->where('producto.estado', 'ACTIVO')
            ->whereColumn('variante.stock_actual', '<=', 'variante.stock_minimo')
            ->limit($limite)
            ->get();
    }

    public function movimientosRecientes(int $limite = 10): Collection
    {
        return MovimientoStock::query()
            ->join('variante', 'variante.id_variante', '=', 'movimiento_stock.id_variante')
            ->join('producto', 'producto.id_producto', '=', 'variante.id_producto')
            ->where('producto.id_local', $this->local->id_local)
            ->select([
                'movimiento_stock.tipo_movimiento', 'movimiento_stock.cantidad',
                'movimiento_stock.fecha', 'movimiento_stock.motivo',
                'variante.talla', 'variante.color',
                'producto.nombre as producto_nombre',
            ])
            ->orderByDesc('movimiento_stock.fecha')
            ->orderByDesc('movimiento_stock.id_movimiento')
            ->limit($limite)
            ->get();
    }
}