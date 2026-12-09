<?php

namespace App\Http\Controllers\Reporte;

use App\Http\Controllers\Controller;
use App\Services\ExportadorCsv;
use App\Services\ExportadorPdf;
use App\Services\ReporteVentasService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

// Reporte del administrador: desempeño comercial de cada tienda.
class VentasTiendasController extends Controller
{
    public function __construct(private ReporteVentasService $servicio) {}

    public function index(Request $request): View
    {
        [$desde, $hasta] = $this->filtros($request);
        $tiendas = $this->servicio->ventasPorTienda($desde, $hasta)->get();

        return view('reportes.tiendas', [
            'tiendas' => $tiendas,
            'totalVendido' => (float) $tiendas->sum('total_vendido'),
            'filtros' => compact('desde', 'hasta'),
        ]);
    }

    public function csv(Request $request): Response
    {
        return ExportadorCsv::descargar('ventas_por_tienda', $this->encabezados(), $this->filas($request));
    }

    public function pdf(Request $request): Response
    {
        return ExportadorPdf::descargar(
            'ventas_por_tienda',
            'Ventas por tienda',
            'Generado el ' . now()->format('d/m/Y H:i'),
            $this->encabezados(),
            $this->filas($request)
        );
    }

    private function encabezados(): array
    {
        return ['Tienda', 'Emprendedor', 'Estado de la tienda', 'Pedidos recibidos', 'Pedidos confirmados', 'Total vendido'];
    }

    private function filas(Request $request): array
    {
        [$desde, $hasta] = $this->filtros($request);

        return $this->servicio->ventasPorTienda($desde, $hasta)->get()->map(fn ($f) => [
            $f->nombre_tienda,
            $f->emprendedor,
            $f->estado,
            (int) $f->pedidos,
            (int) $f->confirmados,
            '$' . number_format((float) $f->total_vendido, 0, ',', '.'),
        ])->all();
    }

    private function filtros(Request $request): array
    {
        $d = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ], [
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'date' => 'Escribe una fecha válida.',
        ]);

        return [$d['desde'] ?? null, $d['hasta'] ?? null];
    }
}
