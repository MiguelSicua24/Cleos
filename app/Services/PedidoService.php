<?php

namespace App\Services;

use App\Exceptions\PedidoException;
use App\Models\DetallePedido;
use App\Models\LocalVirtual;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\Usuario;
use App\Models\Variante;
use Illuminate\Support\Facades\DB;
use App\Jobs\EnviarNotificacion;

class PedidoService
{
    /**
     * Crea el pedido de UNA tienda a partir de [id_variante => cantidad].
     * NORMAL: se confirma de inmediato (el trigger descuenta el stock).
     * MAYOR: queda SOLICITADO, esperando la cotización del emprendedor.
     */
    public function crear(Usuario $cliente, int $idLocal, array $cantidades): Pedido
    {
        if (empty($cantidades)) {
            throw new PedidoException('No hay productos para enviar.');
        }

        return DB::transaction(function () use ($cliente, $idLocal, $cantidades) {
            $local = LocalVirtual::activo()->find($idLocal);

            if (! $local) {
                throw new PedidoException('Esa tienda ya no está disponible.');
            }

            $variantes = Variante::with('producto')
                ->whereIn('id_variante', array_keys($cantidades))
                ->lockForUpdate()
                ->get()
                ->keyBy('id_variante');

            if ($variantes->count() !== count($cantidades)) {
                throw new PedidoException('Algún producto ya no está disponible.');
            }

            $hayMayorista = false;

            foreach ($cantidades as $id => $cantidad) {
                $variante = $variantes[$id];
                $nombre = $variante->producto->nombre . ' (' . $variante->etiqueta() . ')';

                if ((int) $variante->producto->id_local !== $idLocal || $variante->producto->estado !== 'ACTIVO') {
                    throw new PedidoException("{$nombre} ya no está disponible.");
                }

                if ($variante->esMayorista($cantidad)) {
                    $hayMayorista = true;
                    continue;
                }

                $disponible = (int) $variante->stock_actual;

                if ($disponible <= 0) {
                    throw new PedidoException("{$nombre} se agotó.");
                }

                if ($cantidad > $disponible) {
                    throw new PedidoException("Solo quedan {$disponible} unidades de {$nombre}.");
                }
            }

            $tipo = $hayMayorista ? 'MAYOR' : 'NORMAL';

            $pedido = new Pedido();
            $pedido->forceFill([
                'id_cliente' => $cliente->id_usuario,
                'id_local' => $idLocal,
                'tipo' => $tipo,
            ])->save();

            foreach ($cantidades as $id => $cantidad) {
                DetallePedido::forceCreate([
                    'id_pedido' => $pedido->id_pedido,
                    'id_variante' => $id,
                    'precio_unitario' => $variantes[$id]->precio,
                    'cantidad_solicitada' => $cantidad,
                ]);
            }

            if ($tipo === 'NORMAL') {
                DetallePedido::where('id_pedido', $pedido->id_pedido)
                    ->update(['cantidad_cotizada' => DB::raw('cantidad_solicitada')]);

                // El trigger de la base descuenta el stock al pasar a CONFIRMADO.
                Pedido::where('id_pedido', $pedido->id_pedido)->update(['estado' => 'CONFIRMADO']);

                $this->avisar('PEDIDO_CONFIRMADO', $pedido->id_pedido, $cliente->id_usuario);
                $this->avisar('PEDIDO_CONFIRMADO', $pedido->id_pedido, $local->id_emprendedor);
            } else {
                $this->avisar('SOLICITUD_RECIBIDA', $pedido->id_pedido, $local->id_emprendedor);
            }

            return $pedido->fresh();
        });
    }

    private function avisar(string $tipo, int $idPedido, int $idDestinatario): void
    {
        $n = Notificacion::forceCreate([
            'tipo' => $tipo,
            'id_pedido' => $idPedido,
            'id_destinatario' => $idDestinatario,
        ]);

        // afterCommit: el correo solo se encola si la transacción del pedido termina bien.
        EnviarNotificacion::dispatch($n->id_notificacion)->afterCommit();
    }
}