<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\LocalVirtual;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Lectura pública (solo GET): lo que ve un visitante en la vitrina.
class CatalogoApiController extends Controller
{
    public function productos(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        $tienda = $request->query('tienda');

        $productos = Producto::publico()
            ->with(['local:id_local,nombre_tienda,url_tienda', 'imagenes'])
            ->withMin('variantes', 'precio')
            ->when($q !== '', fn ($c) => $c->buscar($q))
            ->when(is_string($tienda) && ctype_digit($tienda), fn ($c) => $c->where('producto.id_local', (int) $tienda))
            ->orderBy('producto.nombre')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Producto $p) => [
                'id' => $p->id_producto,
                'nombre' => $p->nombre,
                'marca' => $p->marca,
                'precio_desde' => $p->variantes_min_precio !== null ? (float) $p->variantes_min_precio : null,
                'foto' => $p->imagenes->whereNull('id_variante')->first()?->url_publica,
                'tienda' => ['id' => $p->local->id_local, 'nombre' => $p->local->nombre_tienda, 'enlace' => $p->local->url_tienda],
            ]);

        return response()->json($productos);
    }

    public function producto(int $id): JsonResponse
    {
        $p = Producto::publico()
            ->with(['local', 'categorias:id_categoria,nombre', 'variantes' => fn ($q) => $q->orderBy('precio'), 'imagenes'])
            ->findOrFail($id);

        return response()->json(['data' => [
            'id' => $p->id_producto,
            'nombre' => $p->nombre,
            'descripcion' => $p->descripcion,
            'marca' => $p->marca,
            'cantidad_mayorista' => $p->cantidad_mayorista,
            'categorias' => $p->categorias->pluck('nombre'),
            'fotos' => $p->imagenes->whereNull('id_variante')->map->url_publica->values(),
            'variantes' => $p->variantes->map(fn ($v) => [
                'id' => $v->id_variante,
                'talla' => $v->talla,
                'color' => $v->color,
                'material' => $v->material,
                'precio' => (float) $v->precio,
                'disponibles' => (int) $v->stock_actual,
            ])->values(),
            'tienda' => ['id' => $p->local->id_local, 'nombre' => $p->local->nombre_tienda, 'enlace' => $p->local->url_tienda],
        ]]);
    }

    public function tiendas(Request $request): JsonResponse
    {
        $tiendas = LocalVirtual::activo()
            ->orderBy('nombre_tienda')
            ->paginate(12)
            ->through(fn (LocalVirtual $t) => $this->tienda($t));

        return response()->json($tiendas);
    }

    public function tienda(LocalVirtual|string $slug): array|JsonResponse
    {
        if ($slug instanceof LocalVirtual) {
            return [
                'id' => $slug->id_local,
                'nombre' => $slug->nombre_tienda,
                'enlace' => $slug->url_tienda,
                'eslogan' => $slug->eslogan,
                'ciudad' => $slug->ciudad,
                'logo' => $slug->logo_url,
                'color_principal' => $slug->color_primario,
            ];
        }

        $local = LocalVirtual::activo()->where('url_tienda', $slug)->firstOrFail();

        return response()->json(['data' => $this->tienda($local) + [
            'descripcion' => $local->descripcion,
            'historia' => $local->historia_marca,
            'whatsapp' => $local->telefono_whatsapp,
            'productos_activos' => $local->productos()->activo()->count(),
        ]]);
    }

    public function categorias(): JsonResponse
    {
        $arbol = Categoria::activa()
            ->whereNull('id_categoria_padre')
            ->with(['hijas' => fn ($c) => $c->activa()->orderBy('nombre')])
            ->orderBy('nombre')
            ->get()
            ->map(fn (Categoria $c) => [
                'id' => $c->id_categoria,
                'nombre' => $c->nombre,
                'subcategorias' => $c->hijas->map(fn ($h) => ['id' => $h->id_categoria, 'nombre' => $h->nombre])->values(),
            ]);

        return response()->json(['data' => $arbol]);
    }
}
