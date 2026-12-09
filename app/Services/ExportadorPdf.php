<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

/** Convierte una tabla de reporte en un PDF descargable (RF-42). */
class ExportadorPdf
{
    public static function descargar(string $nombreBase, string $titulo, string $subtitulo, array $encabezados, iterable $filas): Response
    {
        $html = view('reportes.pdf_tabla', [
            'titulo' => $titulo,
            'subtitulo' => $subtitulo,
            'encabezados' => $encabezados,
            'filas' => is_array($filas) ? $filas : iterator_to_array($filas, false),
        ])->render();

        $opciones = new Options();
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $nombreBase . '_' . now()->format('Ymd_His') . '.pdf"',
        ]);
    }
}
