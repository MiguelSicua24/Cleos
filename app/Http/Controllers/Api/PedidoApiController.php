<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Un emprendedor ve los pedidos que recibe su tienda; un cliente, los que él envió.
class PedidoApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $pedidos = $this->propios($request)
            ->with(['cliente:id_usuario,nombre', 'local:id_local,nombre_tienda', 'detalles'])
            ->orderByDesc('id_pedido')
            ->paginate(10)
            ->through(fn (Pedido $p) => $this->resumen($p));

        return response()->json($pedidos);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $pedido = $this->propios($request)
            ->with(['cliente:id_usuario,nombre', 'local:id_local,nombre_tienda', 'detalles.variante.producto'])
            ->findOrFail($id);

        return response()->json(['data' => $this->resumen($pedido) + [
            'condiciones_cotizacion' => $pedido->condiciones_cotizacion,
            'plazo_estimado' => $pedido->plazo_estimado?->toDateString(),
            'motivo_cierre' => $pedido->motivo_cierre,
            'items' => $pedido->detalles->map(fn ($d) => [
                'producto' => $d->variante->producto->nombre,
                'variante' => collect([$d->variante->talla, $d->variante->color])->filter()->join(' · ') ?: 'Única',
                'precio_unitario' => (float) $d->precio_unitario,
                'cantidad_solicitada' => (int) $d->cantidad_solicitada,
                'cantidad_cotizada' => $d->cantidad_cotizada !== null ? (int) $d->cantidad_cotizada : null,
            ])->values(),
        ]]);
    }

    // Siempre filtrado por el dueño: un usuario nunca alcanza pedidos ajenos (da 404).
    private function propios(Request $request)
    {
        $usuario = $request->user();

        if ($usuario->tieneRol('EMPRENDEDOR')) {
            $local = $usuario->local;
            abort_if(! $local, 409, 'Primero crea tu tienda.');

            return Pedido::where('id_local', $local->id_local);
        }

        abort_unless($usuario->tieneRol('CLIENTE'), 403, 'Tu rol no tiene pedidos.');

        return Pedido::where('id_cliente', $usuario->id_usuario);
    }

    private function resumen(Pedido $p): array
    {
        return [
            'id' => $p->id_pedido,
            'estado' => $p->estado,
            'fecha_solicitud' => $p->fecha_solicitud?->toIso8601String(),
            'cliente' => $p->cliente?->nombre,
            'tienda' => $p->local?->nombre_tienda,
            'items' => $p->detalles->count(),
            'total' => $p->totalVigente(),
        ];
    }
}
