<?php
#cambiosgit
namespace App\Http\Controllers\Reporte;

use App\Http\Controllers\Concerns\UsaTiendaPropia;
use App\Http\Controllers\Controller;
use App\Services\ExportadorCsv;
use App\Services\InventarioService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InventarioController extends Controller
{
    use UsaTiendaPropia;

    public function index(Request $request): View
    {
        $servicio = new InventarioService($this->localPropio($request));
        [$q, $estado, $alerta] = $this->filtros($request);

        return view('reportes.inventario', [
            'filas' => $servicio->detalle($q, $estado, $alerta)->paginate(25)->withQueryString(),
            'resumen' => $servicio->resumen(),
            'filtros' => compact('q', 'estado', 'alerta'),
        ]);
    }

    public function exportar(Request $request): Response
    {
        $servicio = new InventarioService($this->localPropio($request));
        [$q, $estado, $alerta] = $this->filtros($request);

        $filas = $servicio->detalle($q, $estado, $alerta)->cursor()->map(function ($f) {
            $stock = (int) $f->stock_actual;
            $minimo = (int) $f->stock_minimo;

            return [
                $f->producto_nombre,
                $f->codigo_referencia,
                $f->producto_estado,
                $f->talla,
                $f->color,
                $f->material,
                number_format((float) $f->precio, 2, ',', ''),
                $stock,
                $minimo,
                number_format((float) $f->precio * $stock, 2, ',', ''),
                InventarioService::situacion($stock, $minimo),
            ];
        });

        return ExportadorCsv::descargar('inventario', [
            'Producto', 'Código', 'Estado del producto', 'Talla', 'Color', 'Material',
            'Precio', 'Stock actual', 'Stock mínimo', 'Valor en inventario', 'Situación',
        ], $filas);
    }

    private function filtros(Request $request): array
    {
        $q = $request->query('q');
        $estado = $request->query('estado');
        $alerta = $request->query('alerta');

        return [
            is_string($q) ? trim($q) : '',
            is_string($estado) && in_array($estado, InventarioService::ESTADOS, true) ? $estado : null,
            is_string($alerta) && in_array($alerta, InventarioService::ALERTAS, true) ? $alerta : null,
        ];
    }
}