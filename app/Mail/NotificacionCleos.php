<?php

namespace App\Mail;

use App\Models\Notificacion;
use App\Services\PedidoPdf;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NotificacionCleos extends Mailable
{
    public function __construct(public Notificacion $notificacion) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->textos()['asunto']);
    }

    public function content(): Content
    {
        $textos = $this->textos();

        return new Content(
            view: 'correos.notificacion',
            with: ['titulo' => $textos['asunto'], 'texto' => $textos['texto'], 'enlace' => $this->enlace()],
        );
    }

    public function attachments(): array
    {
        $pedido = $this->notificacion->pedido;

        // El correo de pedido confirmado lleva el PDF de resumen (RF-36).
        if ($this->notificacion->tipo === 'PEDIDO_CONFIRMADO' && $pedido && $pedido->estado === 'CONFIRMADO') {
            $bytes = app(PedidoPdf::class)->generar($pedido);

            return [Attachment::fromData(fn () => $bytes, 'pedido-' . $pedido->id_pedido . '.pdf')
                ->withMime('application/pdf')];
        }

        return [];
    }

    private function textos(): array
    {
        $n = $this->notificacion;
        $p = $n->pedido;
        $num = $p ? '#' . $p->id_pedido : '';

        if ($n->tipo === 'STOCK_BAJO') {
            $v = $n->variante;

            return [
                'asunto' => 'Stock bajo en tu tienda',
                'texto' => $v
                    ? "La variante {$v->producto->nombre} ({$v->etiqueta()}) tiene {$v->stock_actual} unidades; tu mínimo es {$v->stock_minimo}."
                    : 'Una de tus variantes llegó a su stock mínimo.',
            ];
        }

        return match ($n->tipo) {
            'SOLICITUD_RECIBIDA' => ['asunto' => "Nueva solicitud de pedido {$num}", 'texto' => 'Recibiste una solicitud de compra mayorista. Cotízala desde tu panel.'],
            'COTIZACION_ENVIADA' => ['asunto' => "Cotización del pedido {$num}", 'texto' => 'La cotización ya fue enviada. El cliente puede aceptarla o rechazarla.'],
            'PEDIDO_CONFIRMADO' => ['asunto' => "Pedido {$num} confirmado", 'texto' => 'El pedido quedó confirmado. Adjuntamos el resumen en PDF. El pago y la entrega se coordinan con la tienda.'],
            'PEDIDO_RECHAZADO' => ['asunto' => "Pedido {$num} rechazado", 'texto' => 'La cotización fue rechazada.' . ($p?->motivo_cierre ? " Motivo: {$p->motivo_cierre}" : '')],
            'PEDIDO_CANCELADO' => ['asunto' => "Pedido {$num} cancelado", 'texto' => 'El pedido fue cancelado.' . ($p?->motivo_cierre ? " Motivo: {$p->motivo_cierre}" : '')],
            default => ['asunto' => 'Aviso de Cleos', 'texto' => 'Tienes una novedad en Cleos.'],
        };
    }

    private function enlace(): ?string
    {
        $n = $this->notificacion;

        if ($n->tipo === 'STOCK_BAJO') {
            return route('productos.index');
        }

        $p = $n->pedido;

        if (! $p) {
            return null;
        }

        return (int) $n->id_destinatario === (int) $p->id_cliente
            ? route('pedidos.show', $p->id_pedido)
            : route('recibidos.show', $p->id_pedido);
    }
}