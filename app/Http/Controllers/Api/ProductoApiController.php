<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarProductoRequest;
use App\Models\LocalVirtual;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductoApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $local = $this->local($request);

        $q = trim((string) $request->query('q'));
        $estado = $request->query('estado');

        $productos = $local->productos()
            ->with('categorias')
            ->withCount('variantes')
            ->withSum('variantes', 'stock_actual')
            ->when($q !== '', fn ($consulta) => $consulta->buscar($q))
            ->when(
                is_string($estado) && in_array($estado, ['BORRADOR', 'ACTIVO', 'INACTIVO'], true),
                fn ($consulta) => $consulta->where('estado', $estado)
            )
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Producto $p) => $this->resumen($p));

        return response()->json($productos);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $producto = $this->local($request)->productos()
            ->with(['categorias', 'variantes' => fn ($q) => $q->orderBy('id_variante')])
            ->findOrFail($id);

        return response()->json(['data' => $this->detalle($producto), 'cantidad_mayorista' => $producto->cantidad_mayorista]);
    }

    public function store(GuardarProductoRequest $request): JsonResponse
    {
        $local = $this->local($request);

        $producto = DB::transaction(function () use ($request, $local) {
            $producto = $local->productos()->create($request->safe()->except(['categorias', 'imagenes']));
            $producto->categorias()->sync($request->input('categorias', []));

            return $producto;
        });

        $producto->load(['categorias', 'variantes']);

        return response()->json([
            'message' => 'Producto creado como borrador. Para activarlo necesita al menos una variante y una categoría.',
            'data' => $this->detalle($producto),
        ], 201);
    }

    public function update(GuardarProductoRequest $request, int $id): JsonResponse
    {
        $producto = $this->local($request)->productos()->findOrFail($id);

        $request->validate(['estado' => ['sometimes', Rule::in(['ACTIVO', 'INACTIVO'])]]);

        if ($request->input('estado') === 'ACTIVO') {
            $tendraCategorias = $request->has('categorias')
                ? count($request->input('categorias', [])) > 0
                : $producto->categorias()->exists();

            if (! $producto->variantes()->exists()) {
                return $this->rechazo('estado', 'Para activar el producto agrega al menos una variante.');
            }
            if (! $tendraCategorias) {
                return $this->rechazo('estado', 'Para activar el producto elige al menos una categoría.');
            }
        }

        DB::transaction(function () use ($request, $producto) {
            $producto->update($request->safe()->except(['categorias', 'imagenes']));

            if ($request->has('categorias')) {
                $producto->categorias()->sync($request->input('categorias', []));
            }

            if ($request->has('estado')) {
                $producto->update(['estado' => $request->input('estado')]);
            }
        });

        $producto->load(['categorias', 'variantes']);

        return response()->json([
            'message' => 'Producto actualizado.',
            'data' => $this->detalle($producto),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $producto = $this->local($request)->productos()->findOrFail($id);

        $producto->update(['estado' => 'INACTIVO']);

        return response()->json(['message' => 'Producto desactivado (estado INACTIVO).']);
    }

    private function local(Request $request): LocalVirtual
    {
        $local = $request->user()->local;

        abort_if(! $local, 409, 'Primero crea tu tienda desde la aplicación web.');

        return $local;
    }

    private function rechazo(string $campo, string $mensaje): JsonResponse
    {
        return response()->json([
            'message' => $mensaje,
            'errors' => [$campo => [$mensaje]],
        ], 422);
    }

    private function resumen(Producto $p): array
    {
        return [
            'id' => $p->id_producto,
            'nombre' => $p->nombre,
            'marca' => $p->marca,
            'codigo_referencia' => $p->codigo_referencia,
            'estado' => $p->estado,
            'categorias' => $p->categorias->pluck('nombre'),
            'variantes' => (int) ($p->variantes_count ?? 0),
            'stock_total' => (int) ($p->variantes_sum_stock_actual ?? 0),
        ];
    }

    private function detalle(Producto $p): array
    {
        return [
            'id' => $p->id_producto,
            'nombre' => $p->nombre,
            'descripcion' => $p->descripcion,
            'marca' => $p->marca,
            'codigo_referencia' => $p->codigo_referencia,
            'estado' => $p->estado,
            'categorias' => $p->categorias->map(fn ($c) => [
                'id' => $c->id_categoria,
                'nombre' => $c->nombre,
            ])->values(),
            'variantes' => $p->variantes->map(fn ($v) => [
                'id' => $v->id_variante,
                'talla' => $v->talla,
                'color' => $v->color,
                'material' => $v->material,
                'precio' => (float) $v->precio,
                'stock_actual' => (int) $v->stock_actual,
                'stock_minimo' => (int) $v->stock_minimo,
            ])->values(),
        ];
    }
}