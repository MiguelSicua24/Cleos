<?php

namespace App\Http\Controllers\Reporte;

use App\Http\Controllers\Controller;
use App\Services\AuditoriaService;
use App\Services\InventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario->tieneRol('ADMINISTRADOR')) {
            $auditoria = new AuditoriaService();

            return view('reportes.admin', [
                'plataforma' => $auditoria->resumenPlataforma(),
                'recientes' => $auditoria->consulta()->limit(10)->get(),
            ]);
        }

        $local = $usuario->local;

        if (! $local) {
            return redirect()->route('mitienda.create')->with('error', 'Primero crea tu tienda.');
        }

        $inventario = new InventarioService($local);
        $barras = $inventario->stockPorProducto();

        return view('reportes.emprendedor', [
            'local' => $local,
            'resumen' => $inventario->resumen(),
            'barras' => $barras,
            'maximo' => max(1, (int) $barras->max('variantes_sum_stock_actual')),
            'alertas' => $inventario->enAlerta(),
            'movimientos' => $inventario->movimientosRecientes(),
        ]);
    }
}