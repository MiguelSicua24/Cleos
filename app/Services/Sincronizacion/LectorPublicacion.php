<?php

namespace App\Services\Sincronizacion;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LectorPublicacion
{
    public function leer(string $url): array
    {
        $resp = Http::timeout(15)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124 Safari/537.36',
                'Accept-Language' => 'es-CO,es;q=0.9',
            ])
            ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https']]])
            ->get($url);

        if (! $resp->successful()) {
            throw new \RuntimeException('La publicación es privada o no responde (código ' . $resp->status() . ').');
        }

        $meta = $this->metaTags($resp->body());
        $titulo = trim($meta['og:title'] ?? '');
        $texto = trim($meta['og:description'] ?? '');

        if ($titulo === '' && $texto === '') {
            throw new \RuntimeException('No se encontró información pública en el enlace.');
        }

        return [
            'nombre' => Str::limit($titulo !== '' ? $titulo : Str::before($texto, "\n"), 100, ''),
            'descripcion' => Str::limit($texto, 255, ''),
            'imagenes' => array_values(array_filter([$meta['og:image'] ?? null])),
            'precio' => $this->extraerPrecio($titulo . ' ' . $texto),
        ];
    }

    private function metaTags(string $html): array
    {
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $out = [];
        foreach ($dom->getElementsByTagName('meta') as $m) {
            $clave = $m->getAttribute('property') ?: $m->getAttribute('name');
            if (str_starts_with($clave, 'og:') && ! isset($out[$clave])) {
                $out[$clave] = $m->getAttribute('content');
            }
        }
        return $out;
    }

    private function extraerPrecio(string $texto): ?float
    {
        if (preg_match('/\$\s?(\d{1,3}(?:[.,]\d{3})+|\d{4,})/', $texto, $m)) {
            return (float) str_replace(['.', ','], '', $m[1]);
        }
        return null;
    }
}