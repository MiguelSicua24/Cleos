<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\LocalVirtual;
use App\Models\Producto;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AuditoriaService
{
    public const TIPOS = ['LOGIN_EXITOSO', 'LOGIN_FALLIDO', 'ACCESO_DENEGADO', 'ERROR_CRITICO', 'CAMBIO_PERMISOS'];

    public function consulta(?string $tipo = null, ?string $desde = null, ?string $hasta = null, string $q = ''): Builder
    {
        return RegistroAuditoria::query()
            ->leftJoin('usuario', 'usuario.id_usuario', '=', 'registro_auditoria.id_usuario')
            ->select('registro_auditoria.*', 'usuario.nombre as usuario_nombre')
            ->when(in_array($tipo, self::TIPOS, true), fn (Builder $c) => $c->where('registro_auditoria.tipo_evento', $tipo))
            ->when($desde, fn (Builder $c) => $c->where('registro_auditoria.fecha', '>=', $desde . ' 00:00:00'))
            ->when($hasta, fn (Builder $c) => $c->where(
                'registro_auditoria.fecha', '<',
                Carbon::parse($hasta)->addDay()->format('Y-m-d') . ' 00:00:00'
            ))
            ->when($q !== '', function (Builder $c) use ($q) {
                $c->where(function (Builder $d) use ($q) {
                    $d->where('registro_auditoria.correo_intentado', 'like', "%{$q}%")
                      ->orWhere('registro_auditoria.descripcion', 'like', "%{$q}%")
                      ->orWhere('usuario.nombre', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('registro_auditoria.fecha')
            ->orderByDesc('registro_auditoria.id_registro');
    }

    public function resumenPlataforma(): array
    {
        $enteros = fn ($coleccion) => $coleccion->map(fn ($v) => (int) $v)->all();

        return [
            'roles' => $enteros(
                DB::table('usuario_rol')
                    ->join('rol', 'rol.id_rol', '=', 'usuario_rol.id_rol')
                    ->selectRaw('rol.nombre AS nombre, COUNT(*) AS total')
                    ->groupBy('rol.nombre')
                    ->pluck('total', 'nombre')
            ),
            'usuarios' => $enteros(
                Usuario::selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total', 'estado')
            ),
            'tiendas' => $enteros(
                LocalVirtual::selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total', 'estado')
            ),
            'productos' => $enteros(
                Producto::selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total', 'estado')
            ),
            'categorias' => Categoria::activa()->count(),
            'eventos24h' => $enteros(
                RegistroAuditoria::where('fecha', '>=', now()->subDay()->format('Y-m-d H:i:s'))
                    ->selectRaw('tipo_evento, COUNT(*) AS total')
                    ->groupBy('tipo_evento')
                    ->pluck('total', 'tipo_evento')
            ),
        ];
    }
}