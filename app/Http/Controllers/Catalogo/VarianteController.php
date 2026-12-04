<?php

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Concerns\UsaTiendaPropia;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarVarianteRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VarianteController extends Controller
{
    use UsaTiendaPropia;

    public function store(GuardarVarianteRequest $request, int $id): RedirectResponse
    {
        $producto = $this->productoPropio($request, $id);

        $datos = $request->safe()->only(['talla', 'color', 'material', 'precio']);
        $datos['stock_minimo'] = $request->validated('stock_minimo') ?? 0;
        $stockInicial = (int) ($request->validated('stock_inicial') ?? 0);

        try {
            DB::transaction(function () use ($producto, $datos, $stockInicial) {
                $variante = $producto->variantes()->create($datos);

                if ($stockInicial > 0) {
                    $variante->movimientos()->create([
                        'tipo_movimiento' => 'INICIAL',
                        'cantidad' => $stockInicial,
                        'motivo' => 'Stock inicial',
                    ]);
                }
            });
        } catch (QueryException $e) {
            return $this->fallo($e);
        }

        return back()->with('exito', 'La variante se agregó.');
    }

    public function update(GuardarVarianteRequest $request, int $id, int $variante): RedirectResponse
    {
        $producto = $this->productoPropio($request, $id);
        $variante = $producto->variantes()->findOrFail($variante);

        $datos = $request->safe()->only(['talla', 'color', 'material', 'precio']);
        $datos['stock_minimo'] = $request->validated('stock_minimo') ?? 0;

        try {
            $variante->update($datos);
        } catch (QueryException $e) {
            return $this->fallo($e);
        }

        return back()->with('exito', 'La variante se actualizó.');
    }

    public function destroy(Request $request, int $id, int $variante): RedirectResponse
    {
        $producto = $this->productoPropio($request, $id);
        $variante = $producto->variantes()->findOrFail($variante);

        try {
            $variante->delete();
        } catch (QueryException $e) {
            report($e);

            return back()->with('error', 'No se pudo eliminar la variante, por ejemplo porque ya tiene pedidos. Si ya no la vendes, pon el producto en estado inactivo.');
        }

        return back()->with('exito', 'La variante se eliminó.');
    }

    private function fallo(QueryException $e): RedirectResponse
    {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            return back()->withInput()->withErrors(
                ['talla' => 'Ya existe una variante con esa combinación de talla, color y material.'],
                'variante'
            );
        }

        report($e);

        return back()->with('error', 'No se pudo guardar la variante. Revisa los datos e inténtalo de nuevo.');
    }
}