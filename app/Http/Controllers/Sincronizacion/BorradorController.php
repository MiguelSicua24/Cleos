<?php

namespace App\Http\Controllers\Sincronizacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sincronizacion\ConfirmarBorradorRequest;
use App\Models\Producto;
use App\Services\ImagenProductoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BorradorController extends Controller
{
    private function borrador(Request $request, int $id)
    {
        $local = $request->user()->local;
        abort_if(! $local, 403);

        return DB::table('producto')
            ->where('id_producto', $id)
            ->where('id_local', $local->id_local)
            ->where('estado', 'BORRADOR')
            ->firstOrFail();
    }

    public function edit(Request $request, int $id)
    {
        $producto = $this->borrador($request, $id);
        $imagenes = DB::table('imagen')->where('id_producto', $id)->orderBy('orden')->get();
        $categorias = DB::table('categoria')->where('estado', 'ACTIVO')->orderBy('nombre')->get(['id_categoria', 'nombre']);

        return view('sincronizacion.borrador', compact('producto', 'imagenes', 'categorias'));
    }

    public function confirm(ConfirmarBorradorRequest $request, int $id, ImagenProductoService $servicioImagenes)
    {
        $this->borrador($request, $id);
        $d = $request->validated();

        DB::transaction(function () use ($id, $d) {
            DB::table('producto')->where('id_producto', $id)->update([
                'nombre' => $d['nombre'],
                'descripcion' => $d['descripcion'] ?? null,
                'marca' => $d['marca'] ?? null,
            ]);

            DB::table('categoria_producto')->insert([
                'id_producto' => $id,
                'id_categoria' => $d['id_categoria'],
            ]);

            $idVariante = DB::table('variante')->insertGetId([
                'talla' => $d['talla'] ?? null,
                'color' => $d['color'] ?? null,
                'precio' => $d['precio'],
                'stock_minimo' => $d['stock_minimo'],
                'id_producto' => $id,
            ]);

            if ($d['stock_inicial'] > 0) {
                DB::table('movimiento_stock')->insert([
                    'tipo_movimiento' => 'INICIAL',
                    'cantidad' => $d['stock_inicial'],
                    'motivo' => 'Stock inicial al confirmar importación',
                    'id_variante' => $idVariante,
                ]);
            }

            // El trigger exige variante y categoría; por eso va al final.
            DB::table('producto')->where('id_producto', $id)->update(['estado' => 'ACTIVO']);
        });

        if ($request->hasFile('imagenes')) {
            $servicioImagenes->guardar(Producto::findOrFail($id), $request->file('imagenes'));
        }

        return redirect()->route('productos.edit', $id)->with('exito', '¡Listo! Tu producto ya está publicado en tu tienda.');
    }

    public function discard(Request $request, int $id)
    {
        $this->borrador($request, $id);
        DB::table('producto')->where('id_producto', $id)->update(['estado' => 'INACTIVO']);

        return redirect()->route('sincronizacion.index')->with('exito', 'Listo, descartamos ese producto importado.');
    }
}