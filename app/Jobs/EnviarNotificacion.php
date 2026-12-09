<?php

namespace App\Jobs;

use App\Mail\NotificacionCleos;
use App\Models\Notificacion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class EnviarNotificacion implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public int $idNotificacion) {}

    public function handle(): void
    {
        $n = Notificacion::with([
            'destinatario', 'variante.producto',
            'pedido.local', 'pedido.cliente', 'pedido.detalles.variante.producto',
        ])->find($this->idNotificacion);

        // Si ya salió (por un reintento o un job duplicado), no se vuelve a enviar.
        if (! $n || $n->estado_envio === 'ENVIADA' || ! $n->destinatario) {
            return;
        }

        Mail::to($n->destinatario->correo)->send(new NotificacionCleos($n));

        Notificacion::where('id_notificacion', $n->id_notificacion)
            ->update(['estado_envio' => 'ENVIADA', 'fecha_envio' => now()]);
    }

    // Se llama cuando se agotaron los reintentos.
    public function failed(\Throwable $e): void
    {
        Notificacion::where('id_notificacion', $this->idNotificacion)
            ->where('estado_envio', '<>', 'ENVIADA')
            ->update(['estado_envio' => 'FALLIDA']);

        report($e);
    }
}