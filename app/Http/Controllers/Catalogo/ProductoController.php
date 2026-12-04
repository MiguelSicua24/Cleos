<?php

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Concerns\UsaTiendaPropia;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarProductoRequest;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductoController extends Controller
{
    use UsaTiendaPropia;

    public function index(Request $request): View
    {
        $local = $this->localPropio($request);

        $q = trim((string) $request->query('q'));
        $estado = $request->query('estado');

        $productos = $local->productos()
            ->withCount('variantes')
            ->withSum('variantes', 'stock_actual')
            ->when($q !== '', fn ($consulta) => $consulta->buscar($q))
            ->when(
                in_array($estado, ['BORRADOR', 'ACTIVO', 'INACTIVO'], true),
                fn ($consulta) => $consulta->where('estado', $estado)
            )
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('catalogo.productos.index', compact('productos', 'q', 'estado'));
    }

    public function create(Request $request): View
    {
        $this->localPropio($request);

        return view('catalogo.productos.create', [
            'producto' => new Producto(),
            'categorias' => $this->categoriasActivas(),
            'seleccion' => [],
        ]);
    }

    public function store(GuardarProductoRequest $request): RedirectResponse
    {
        $local = $this->localPropio($request);

        $producto = DB::transaction(function () use ($request, $local) {
            $producto = $local->productos()->create($request->safe()->except('categorias'));
            $producto->categorias()->sync($request->input('categorias', []));

            return $producto;
        });

        return redirect()
            ->route('productos.edit', $producto->id_producto)
            ->with('exito', 'Producto creado como borrador. Agrega al menos una variante y una categoría para poder activarlo.');
    }

    public function edit(Request $request, int $id): View
    {
        $producto = $this->productoPropio($request, $id);
        $producto->load([
            'variantes' => fn ($q) => $q->orderBy('id_variante'),
            'categorias',
        ]);

        return view('catalogo.productos.edit', [
            'producto' => $producto,
            'categorias' => $this->categoriasActivas(),
            'seleccion' => $producto->categorias->pluck('id_categoria')->all(),
        ]);
    }

    public function update(GuardarProductoRequest $request, int $id): RedirectResponse
    {
        $producto = $this->productoPropio($request, $id);

        DB::transaction(function () use ($request, $producto) {
            $producto->update($request->safe()->except('categorias'));
            $producto->categorias()->sync($request->input('categorias', []));
        });

        return redirect()
            ->route('productos.edit', $producto->id_producto)
            ->with('exito', 'Los cambios se guardaron.');
    }

    public function cambiarEstado(Request $request, int $id): RedirectResponse
    {
        $producto = $this->productoPropio($request, $id);

        $request->validate(['estado' => ['required', Rule::in(['ACTIVO', 'INACTIVO'])]]);

        if ($request->input('estado') === 'ACTIVO') {
            if (! $producto->variantes()->exists()) {
                return back()->with('error', 'Para activar el producto agrega al menos una variante.');
            }
            if (! $producto->categorias()->exists()) {
                return back()->with('error', 'Para activar el producto elige al menos una categoría.');
            }
        }

        try {
            $producto->update(['estado' => $request->input('estado')]);
        } catch (QueryException $e) {
            report($e);

            return back()->with('error', 'No se pudo cambiar el estado del producto.');
        }

        return back()->with('exito', 'El estado del producto se actualizó.');
    }

    private function categoriasActivas()
    {
        return Categoria::activa()->with('padre')->orderBy('nombre')->get();
    }
}