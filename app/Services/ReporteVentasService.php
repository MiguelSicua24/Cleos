<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Consultas de los reportes de pedidos y ventas (RF-38, RF-42).
 * Cada consulta recibe el id de la tienda: el emprendedor solo ve lo suyo.
 */
class ReporteVentasService
{
    public const ESTADOS = ['SOLICITADO', 'COTIZADO', 'CONFIRMADO', 'RECHAZADO', 'CANCELADO'];

    public function pedidosDeTienda(int $idLocal, ?string $estado, ?string $desde, ?string $hasta): Builder
    {
        $consulta = DB::table('pedido as p')
            ->join('usuario as c', 'c.id_usuario', '=', 'p.id_cliente')
            ->leftJoin('detalle_pedido as d', 'd.id_pedido', '=', 'p.id_pedido')
            ->where('p.id_local', $idLocal)
            ->when($estado, fn ($q) => $q->where('p.estado', $estado))
            ->selectRaw('p.id_pedido, p.estado, p.fecha_solicitud, c.nombre AS cliente,
                         COUNT(d.id_detalle) AS items,
                         IFNULL(SUM(d.precio_unitario * d.cantidad_solicitada), 0) AS total_solicitado,
                         IFNULL(SUM(d.precio_unitario * IFNULL(d.cantidad_cotizada, 0)), 0) AS total_cotizado')
            ->groupBy('p.id_pedido', 'p.estado', 'p.fecha_solicitud', 'c.nombre')
            ->orderByDesc('p.id_pedido');

        return $this->fechas($consulta, 'p.fecha_solicitud', $desde, $hasta);
    }

    public function resumen(int $idLocal, ?string $desde, ?string $hasta): array
    {
        $porEstado = $this->fechas(
            DB::table('pedido as p')->where('p.id_local', $idLocal)
                ->selectRaw('p.estado, COUNT(*) AS total')->groupBy('p.estado'),
            'p.fecha_solicitud', $desde, $hasta
        )->pluck('total', 'estado')->map(fn ($v) => (int) $v)->all();

        $vendido = $this->fechas(
            DB::table('pedido as p')
                ->join('detalle_pedido as d', 'd.id_pedido', '=', 'p.id_pedido')
                ->where('p.id_local', $idLocal)->where('p.estado', 'CONFIRMADO'),
            'p.fecha_solicitud', $desde, $hasta
        )->sum(DB::raw('d.precio_unitario * d.cantidad_cotizada'));

        return [
            'por_estado' => $porEstado,
            'total_pedidos' => array_sum($porEstado),
            'vendido' => (float) $vendido,
        ];
    }

    public function masVendidos(int $idLocal, ?string $desde, ?string $hasta, int $limite = 5)
    {
        return $this->fechas(
            DB::table('detalle_pedido as d')
                ->join('pedido as p', 'p.id_pedido', '=', 'd.id_pedido')
                ->join('variante as v', 'v.id_variante', '=', 'd.id_variante')
                ->join('producto as pr', 'pr.id_producto', '=', 'v.id_producto')
                ->where('p.id_local', $idLocal)->where('p.estado', 'CONFIRMADO')
                ->selectRaw('pr.id_producto, pr.nombre, SUM(d.cantidad_cotizada) AS unidades,
                             SUM(d.precio_unitario * d.cantidad_cotizada) AS total')
                ->groupBy('pr.id_producto', 'pr.nombre')
                ->orderByDesc('total')->limit($limite),
            'p.fecha_solicitud', $desde, $hasta
        )->get();
    }

    // Vista del administrador: desempeño de todas las tiendas.
    public function ventasPorTienda(?string $desde, ?string $hasta): Builder
    {
        return DB::table('local_virtual as l')
            ->join('usuario as u', 'u.id_usuario', '=', 'l.id_emprendedor')
            ->leftJoin('pedido as p', function ($join) use ($desde, $hasta) {
                $join->on('p.id_local', '=', 'l.id_local');
                if ($desde) {
                    $join->where('p.fecha_solicitud', '>=', $desde . ' 00:00:00');
                }
                if ($hasta) {
                    $join->where('p.fecha_solicitud', '<', Carbon::parse($hasta)->addDay()->format('Y-m-d') . ' 00:00:00');
                }
            })
            ->leftJoin('detalle_pedido as d', 'd.id_pedido', '=', 'p.id_pedido')
            ->selectRaw("l.id_local, l.nombre_tienda, u.nombre AS emprendedor, l.estado,
                         COUNT(DISTINCT p.id_pedido) AS pedidos,
                         COUNT(DISTINCT CASE WHEN p.estado = 'CONFIRMADO' THEN p.id_pedido END) AS confirmados,
                         IFNULL(SUM(CASE WHEN p.estado = 'CONFIRMADO' THEN d.precio_unitario * d.cantidad_cotizada END), 0) AS total_vendido")
            ->groupBy('l.id_local', 'l.nombre_tienda', 'u.nombre', 'l.estado')
            ->orderByDesc('total_vendido')
            ->orderBy('l.nombre_tienda');
    }

    private function fechas(Builder $consulta, string $columna, ?string $desde, ?string $hasta): Builder
    {
        return $consulta
            ->when($desde, fn ($q) => $q->where($columna, '>=', $desde . ' 00:00:00'))
            ->when($hasta, fn ($q) => $q->where($columna, '<', Carbon::parse($hasta)->addDay()->format('Y-m-d') . ' 00:00:00'));
    }
}
