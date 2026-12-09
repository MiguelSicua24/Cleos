<?php

namespace App\Services;

use App\Models\Pedido;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class PedidoPdf
{
    /** Devuelve el contenido binario del PDF de resumen de un pedido confirmado (folio = id_pedido). */
    public function generar(Pedido $pedido): string
    {
        $pedido->loadMissing(['local', 'cliente', 'detalles.variante.producto']);

        $html = view('pedidos.pdf', ['pedido' => $pedido])->render();

        $opciones = new Options();
        $opciones->set('defaultFont', 'DejaVu Sans');   // incluye tildes y ñ
        $opciones->set('isRemoteEnabled', false);        // el documento no descarga nada externo

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }

    public function respuesta(Pedido $pedido): Response
    {
        return response($this->generar($pedido), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="pedido-' . $pedido->id_pedido . '.pdf"',
        ]);
    }
}