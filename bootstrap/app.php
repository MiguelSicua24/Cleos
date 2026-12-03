<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'rol' => \App\Http\Middleware\VerificarRol::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (QueryException $e, Request $request) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return back()->withInput()->withErrors([
                    'general' => $e->errorInfo[2] ?? 'No se pudo completar la operación.',
                ]);
            }
        });

        $exceptions->report(function (\Throwable $e) {
            // Los 404, 403 y similares no son errores críticos.
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                return;
            }

            try {
                \App\Models\RegistroAuditoria::forceCreate([
                    'tipo_evento' => 'ERROR_CRITICO',
                    'descripcion' => mb_substr(class_basename($e) . ': ' . $e->getMessage(), 0, 500),
                    'ip_origen' => request()->ip(),
                    'id_usuario' => auth()->id(),
                ]);
            } catch (\Throwable $ignorar) {
                // Si la base de datos falla, el error igual queda en storage/logs/laravel.log.
            }
        });
    })->create();
