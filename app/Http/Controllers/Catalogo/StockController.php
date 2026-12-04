<?php

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Concerns\UsaTiendaPropia;
use App\Http\Controllers\Controller;
use App\Http\Requests\AjusteStockRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;

class StockController extends Controller
{
    use UsaTiendaPropia;

    public function store(AjusteStockRequest $request, int $id, int $variante): RedirectResponse
    {
        $producto = $this->productoPropio($request, $id);
        $variante = $producto->variantes()->findOrFail($variante);

        $tipo = $request->validated('tipo_movimiento');
        $cantidad = (int) $request->validated('cantidad');

        if ($tipo === 'AJUSTE_SALIDA' && $cantidad > $variante->stock_actual) {
            return back()->withErrors(
                ['cantidad' => "No puedes sacar más de {$variante->stock_actual} unidades: es el stock actual."],
                'stock'
            );
        }

        try {
            $variante->movimientos()->create([
                'tipo_movimiento' => $tipo,
                'cantidad' => $cantidad,
                'motivo' => $request->validated('motivo'),
            ]);
        } catch (QueryException $e) {
            report($e);

            return back()->with('error', 'No se pudo registrar el movimiento de stock.');
        }

        return back()->with('exito', 'El movimiento de stock quedó registrado.');
    }
}