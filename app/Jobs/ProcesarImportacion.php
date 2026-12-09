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
                'mensaje_resultado' => 'Producto leído. Revísalo y publícalo.' . ($datos['precio'] ? ' Precio que vimos: $' . number_format($datos['precio'], 0, ',', '.') . '.' : ''),
            ]);
        });
    }

    public function failed(\Throwable $e): void
    {
        report($e);
        $mensaje = ($e instanceof \RuntimeException ? $e->getMessage() : 'No se pudo leer el enlace.') . ' Puedes crear el producto a mano.';
        ImportacionCatalogo::where('id_importacion', $this->idImportacion)
            ->update(['estado' => 'FALLIDA', 'mensaje_resultado' => Str::limit($mensaje, 250, '')]);
    }

    private function descargarImagen(string $url, int $idImp, int $n): ?string
    {
        try {
            // Primero se verifica que la dirección sea pública (evita pedir recursos internos); recién después se descarga.
            if (! $this->urlPublicaSegura($url)) {
                return null;
            }

            $r = Http::timeout(15)->withOptions(['allow_redirects' => false])->get($url);
            $tipo = strtolower((string) $r->header('Content-Type'));
            $extension = match (true) {
                str_contains($tipo, 'image/png') => 'png',
                str_contains($tipo, 'image/webp') => 'webp',
                str_contains($tipo, 'image/jpeg'), str_contains($tipo, 'image/jpg') => 'jpg',
                default => null,
            };

            if (! $r->successful() || $extension === null || strlen($r->body()) > 2 * 1024 * 1024) {
                return null;
            }

            $ruta = "importaciones/{$idImp}/{$n}.{$extension}";
            Storage::disk('public')->put($ruta, $r->body());

            return $ruta;
        } catch (\Throwable) {
            return null;
        }
    }

    private function urlPublicaSegura(string $url): bool
{
    $p = parse_url($url);
    if (($p['scheme'] ?? '') !== 'https' || empty($p['host'])) {
        return false;
    }
    $ips = gethostbynamel($p['host']) ?: [];
    if (! $ips) {
        return false;
    }
    foreach ($ips as $ip) {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
    }
    return true;
}
}