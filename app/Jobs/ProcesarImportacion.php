<?php

namespace App\Jobs;

use App\Models\ImportacionCatalogo;
use App\Services\Sincronizacion\LectorPublicacion;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProcesarImportacion implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 90;

    public function __construct(public int $idImportacion) {}

    public function handle(LectorPublicacion $lector): void
    {
        $imp = ImportacionCatalogo::find($this->idImportacion);
        if (! $imp || $imp->estado !== 'EN_PROCESO') {
            return;
        }

        $datos = $lector->leer($imp->url_red_social);

        DB::transaction(function () use ($imp, $datos) {
            $idProducto = DB::table('producto')->insertGetId([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'],
                'estado' => 'BORRADOR',
                'id_local' => $imp->id_local,
                'id_importacion' => $imp->id_importacion,
            ]);

            $orden = 1;
            foreach (array_slice($datos['imagenes'], 0, 5) as $urlImg) {
                $ruta = $this->descargarImagen($urlImg, $imp->id_importacion, $orden);
                if ($ruta) {
                    DB::table('imagen')->insert([
                        'url_imagen' => $ruta,
                        'orden' => $orden++,
                        'id_producto' => $idProducto,
                    ]);
                }
            }

            $imp->update([
                'estado' => 'EXITOSA',
                'mensaje_resultado' => '1 borrador extraído' . ($datos['precio'] ? ' (precio sugerido: $' . number_format($datos['precio'], 0, ',', '.') . ')' : ''),
            ]);
        });
    }

    public function failed(\Throwable $e): void
    {
        report($e);
        $mensaje = $e instanceof \RuntimeException ? $e->getMessage() : 'No se pudo leer el enlace.';
        ImportacionCatalogo::where('id_importacion', $this->idImportacion)
            ->update(['estado' => 'FALLIDA', 'mensaje_resultado' => Str::limit($mensaje, 250, '')]);
    }

    private function descargarImagen(string $url, int $idImp, int $n): ?string
    {
        try {
            $r = Http::timeout(15)->get($url);
            $tipo = $r->header('Content-Type');
            if (! $r->successful() || ! str_starts_with((string) $tipo, 'image/') || strlen($r->body()) > 5_000_000) {
                return null;
            }
            $ruta = "importaciones/{$idImp}/{$n}.jpg";
            Storage::disk('public')->put($ruta, $r->body());
            return $ruta;
        } catch (\Throwable) {
            return null;
        }
    }
}