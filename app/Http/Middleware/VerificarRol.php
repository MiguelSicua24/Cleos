<?php

namespace App\Http\Middleware;

use App\Models\RegistroAuditoria;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario || ! $usuario->tieneRol(...$roles)) {
            RegistroAuditoria::forceCreate([
                'tipo_evento' => 'ACCESO_DENEGADO',
                'descripcion' => 'Acceso denegado a ' . $request->path(),
                'ip_origen' => $request->ip(),
                'id_usuario' => $usuario?->id_usuario,
            ]);

            abort(403, 'No tienes permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}