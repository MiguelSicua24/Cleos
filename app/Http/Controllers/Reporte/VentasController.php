<?php

namespace App\Http\Controllers\Reporte;

use App\Http\Controllers\Concerns\UsaTiendaPropia;
use App\Http\Controllers\Controller;
use App\Services\ExportadorCsv;
use App\Services\ExportadorPdf;
use App\Services\ReporteVentasService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

// Reporte de pedidos y ventas del emprendedor (su tienda únicamente).
class VentasController extends Controller
{
    use UsaTiendaPropia;

    public function __construct(private ReporteVentasService $servicio) {}

    public function index(Request $request): View
    {
        $local = $this->localPropio($request);
        [$estado, $desde, $hasta] = $this->filtros($request);

        return view('reportes.ventas', [
            'local' => $local,
            'pedidos' => $this->servicio->pedidosDeTienda($local->id_local, $estado, $desde, $hasta)->paginate(15)->withQueryString(),
            'resumen' => $this->servicio->resumen($local->id_local, $desde, $hasta),
            'masVendidos' => $this->servicio->masVendidos($local->id_local, $desde, $hasta),
            'estados' => ReporteVentasService::ESTADOS,
            'filtros' => compact('estado', 'desde', 'hasta'),
        ]);
    }

    public function csv(Request $request): Response
    {
        $local = $this->localPropio($request);

        return ExportadorCsv::descargar('pedidos', $this->encabezados(), $this->filas($local->id_local, $request));
    }

    public function pdf(Request $request): Response
    {
        $local = $this->localPropio($request);

        return ExportadorPdf::descargar(
            'pedidos',
            'Reporte de pedidos · ' . $local->nombre_tienda,
            'Generado el ' . now()->format('d/m/Y H:i'),
            $this->encabezados(),
            $this->filas($local->id_local, $request)
        );
    }

    private function encabezados(): array
    {
        return ['Pedido', 'Fecha', 'Cliente', 'Estado', 'Productos', 'Total solicitado', 'Total cotizado'];
    }

    private function filas(int $idLocal, Request $request): array
    {
        [$estado, $desde, $hasta] = $this->filtros($request);

        return $this->servicio->pedidosDeTienda($idLocal, $estado, $desde, $hasta)->get()->map(fn ($f) => [
            '#' . $f->id_pedido,
            \Illuminate\Support\Carbon::parse($f->fecha_solicitud)->format('d/m/Y H:i'),
            $f->cliente,
            $f->estado,
            (int) $f->items,
            '$' . number_format((float) $f->total_solicitado, 0, ',', '.'),
            '$' . number_format((float) $f->total_cotizado, 0, ',', '.'),
        ])->all();
    }

    private function filtros(Request $request): array
    {
        $d = $request->validate([
            'estado' => ['nullable', Rule::in(ReporteVentasService::ESTADOS)],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ], [
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'date' => 'Escribe una fecha válida.',
        ]);

        return [$d['estado'] ?? null, $d['desde'] ?? null, $d['hasta'] ?? null];
    }
}
