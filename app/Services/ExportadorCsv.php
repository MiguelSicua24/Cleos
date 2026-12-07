<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\Response;

class ExportadorCsv
{
    public static function descargar(string $nombreBase, array $encabezados, iterable $filas): Response
    {
        $nombre = $nombreBase . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($encabezados, $filas) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $encabezados, ';', '"', '');

            foreach ($filas as $fila) {
                fputcsv($salida, array_map([self::class, 'limpiar'], $fila), ';', '"', '');
            }

            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function limpiar(mixed $valor): string
    {
        $texto = (string) ($valor ?? '');

        if ($texto !== '' && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $texto;
        }

        return $texto;
    }
}