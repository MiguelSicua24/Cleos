<?php

namespace App\Console\Commands;

use App\Jobs\EnviarNotificacion;
use App\Models\Notificacion;
use Illuminate\Console\Command;

class EnviarNotificacionesPendientes extends Command
{
    protected $signature = 'notificaciones:enviar {--reintentar : Incluye también las FALLIDAS}';

    protected $description = 'Encola las notificaciones pendientes (por ejemplo, las alertas de stock bajo)';

    public function handle(): int
    {
        $estados = $this->option('reintentar') ? ['PENDIENTE', 'FALLIDA'] : ['PENDIENTE'];

        // Las muy recientes ya las despachó el servicio; se evita duplicarlas.
        $ids = Notificacion::whereIn('estado_envio', $estados)
            ->where('fecha_creacion', '<', now()->subMinutes(2))
            ->orderBy('fecha_creacion')
            ->limit(100)
            ->pluck('id_notificacion');

        foreach ($ids as $id) {
            EnviarNotificacion::dispatch($id);
        }

        $this->info("Notificaciones encoladas: {$ids->count()}");

        return self::SUCCESS;
    }
}