<?php

namespace App\Services;

use App\Models\Imagen;
use App\Models\Producto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda y elimina las fotos de un producto.
 * Cada tienda tiene su propia carpeta: productos/{id_local}/{id_producto}/
 * así las fotos de un emprendedor nunca se mezclan con las de otro.
 */
class ImagenProductoService
{
    public const MAX_POR_PRODUCTO = 5;

    /** @param  UploadedFile[]  $archivos */
    public function guardar(Producto $producto, array $archivos): int
    {
        $guardadas = 0;

        DB::transaction(function () use ($producto, $archivos, &$guardadas) {
            $existentes = Imagen::where('id_producto', $producto->id_producto)->whereNull('id_variante');
            $orden = (int) $existentes->max('orden');
            $cupo = self::MAX_POR_PRODUCTO - $existentes->count();

            foreach (array_slice($archivos, 0, max($cupo, 0)) as $archivo) {
                $ruta = $archivo->store("productos/{$producto->id_local}/{$producto->id_producto}", 'public');

                Imagen::create([
                    'url_imagen' => $ruta,
                    'orden' => ++$orden,
                    'id_producto' => $producto->id_producto,
                    'id_variante' => null,
                ]);
                $guardadas++;
            }
        });

        return $guardadas;
    }

    public function cuantasQuedan(Producto $producto): int
    {
        return max(self::MAX_POR_PRODUCTO - $producto->imagenes()->whereNull('id_variante')->count(), 0);
    }

    public function eliminar(Imagen $imagen): void
    {
        Storage::disk('public')->delete($imagen->url_imagen);
        $imagen->delete();
    }
}
