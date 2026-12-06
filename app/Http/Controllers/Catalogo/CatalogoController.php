<?php

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\LocalVirtual;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogoController extends Controller
{
    // clave => [texto, columna, dirección]
    private const ORDENES = [
        'nombre' => ['Nombre (A a Z)', 'nombre', 'asc'],
        'precio_asc' => ['Precio: menor a mayor', 'variantes_min_precio', 'asc'],
        'precio_desc' => ['Precio: mayor a menor', 'variantes_min_precio', 'desc'],
        'recientes' => ['Más recientes', 'producto.id_producto', 'desc'],
    ];

    public function index(Request $request): View
    {
        $q = $this->texto($request, 'q');
        $min = $this->numero($request, 'precio_min');
        $max = $this->numero($request, 'precio_max');

        $orden = $this->texto($request, 'orden');
        if (! isset(self::ORDENES[$orden])) {
            $orden = 'nombre';
        }

        $categorias = Categoria::activa()
            ->whereNull('id_categoria_padre')
            ->with(['hijas' => fn ($c) => $c->activa()->orderBy('nombre')])
            ->orderBy('nombre')
            ->get();

        $tiendas = LocalVirtual::activo()->orderBy('nombre_tienda')->get(['id_local', 'nombre_tienda']);

        // La categoría elegida incluye sus subcategorías.
        $categoriaId = $this->entero($request, 'categoria');
        $idsCategoria = null;
        if ($categoriaId) {
            $idsCategoria = Categoria::activa()
                ->where(fn ($c) => $c->where('id_categoria', $categoriaId)
                    ->orWhere('id_categoria_padre', $categoriaId))
                ->pluck('id_categoria')
                ->all();

            if (empty($idsCategoria)) {
                $categoriaId = null;
                $idsCategoria = null;
            }
        }

        $tiendaId = $this->entero($request, 'tienda');
        if ($tiendaId && ! $tiendas->contains('id_local', $tiendaId)) {
            $tiendaId = null;
        }

        [, $columnaOrden, $direccion] = self::ORDENES[$orden];

        $productos = Producto::publico()
            ->with('local:id_local,nombre_tienda,url_tienda,color_primario')
            ->withMin('variantes', 'precio')
            ->withSum('variantes', 'stock_actual')
            ->when($q !== '', fn ($c) => $c->buscar($q))
            ->when($idsCategoria, fn ($c) => $c->whereHas(
                'categorias',
                fn ($k) => $k->whereIn('categoria.id_categoria', $idsCategoria)
            ))
            ->when($tiendaId, fn ($c) => $c->where('producto.id_local', $tiendaId))
            ->when($min !== null || $max !== null, fn ($c) => $c->whereHas(
                'variantes',
                function ($v) use ($min, $max) {
                    if ($min !== null) {
                        $v->where('precio', '>=', $min);
                    }
                    if ($max !== null) {
                        $v->where('precio', '<=', $max);
                    }
                }
            ))
            ->orderBy($columnaOrden, $direccion)
            ->orderBy('producto.id_producto')
            ->paginate(12)
            ->withQueryString();

        return view('catalogo.index', [
            'productos' => $productos,
            'categorias' => $categorias,
            'tiendas' => $tiendas,
            'ordenes' => self::ORDENES,
            'filtros' => [
                'q' => $q,
                'categoria' => $categoriaId,
                'tienda' => $tiendaId,
                'precio_min' => $min,
                'precio_max' => $max,
                'orden' => $orden,
            ],
        ]);
    }

    public function show(int $id): View
    {
        $producto = Producto::publico()
            ->with([
                'local',
                'categorias',
                'variantes' => fn ($q) => $q->orderBy('precio')->orderBy('id_variante'),
            ])
            ->findOrFail($id);

        return view('catalogo.show', compact('producto'));
    }

    private function texto(Request $request, string $clave): string
    {
        $valor = $request->query($clave);

        return is_string($valor) ? trim($valor) : '';
    }

    private function entero(Request $request, string $clave): ?int
    {
        $valor = $request->query($clave);

        return is_string($valor) && ctype_digit($valor) && (int) $valor > 0 ? (int) $valor : null;
    }

    private function numero(Request $request, string $clave): ?float
    {
        $valor = $request->query($clave);

        return is_string($valor) && is_numeric($valor) && (float) $valor >= 0 ? (float) $valor : null;
    }
}