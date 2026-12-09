<?php

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Concerns\UsaTiendaPropia;
use App\Http\Controllers\Controller;
use App\Models\Imagen;
use App\Services\ImagenProductoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImagenController extends Controller
{
    use UsaTiendaPropia;

    public function store(Request $request, int $id, ImagenProductoService $servicio): RedirectResponse
    {
        $producto = $this->productoPropio($request, $id);

        $request->validate([
            'imagenes' => ['required', 'array'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'imagenes.required' => 'Elige al menos una foto.',
            'imagenes.*.image' => 'El archivo debe ser una foto.',
            'imagenes.*.mimes' => 'Las fotos deben ser JPG, PNG o WEBP.',
            'imagenes.*.max' => 'Cada foto puede pesar máximo 2 MB.',
        ]);

        if ($servicio->cuantasQuedan($producto) === 0) {
            return back()->with('error', 'Ya tienes ' . ImagenProductoService::MAX_POR_PRODUCTO . ' fotos. Elimina una para subir otra.');
        }

        $n = $servicio->guardar($producto, $request->file('imagenes'));

        return back()->with('exito', $n === 1 ? 'Se subió 1 foto.' : "Se subieron {$n} fotos.");
    }

    public function destroy(Request $request, int $id, int $imagen, ImagenProductoService $servicio): RedirectResponse
    {
        $producto = $this->productoPropio($request, $id);
        $foto = Imagen::where('id_producto', $producto->id_producto)->findOrFail($imagen);

        $servicio->eliminar($foto);

        return back()->with('exito', 'La foto se eliminó.');
    }
}
