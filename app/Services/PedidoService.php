<?php

namespace App\Services;

use App\Exceptions\PedidoException;
use App\Models\DetallePedido;
use App\Models\LocalVirtual;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\Usuario;
use App\Models\Variante;
use Illuminate\Support\Carbon;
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

    /**
     * El emprendedor dueño cotiza un pedido MAYOR.
     * $lineas = [id_detalle => ['precio' => x, 'cantidad' => n]]; cantidad 0 = no disponible.
     */
    public function cotizar(Usuario $emprendedor, int $idPedido, array $lineas, string $plazo, ?string $condiciones): Pedido
    {
        return DB::transaction(function () use ($emprendedor, $idPedido, $lineas, $plazo, $condiciones) {
            $pedido = Pedido::lockForUpdate()
                ->with(['local', 'detalles.variante.producto'])
                ->find($idPedido);

            if (! $pedido || (int) $pedido->local->id_emprendedor !== (int) $emprendedor->id_usuario) {
                throw new PedidoException('Ese pedido no existe en tu tienda.');
            }

            if ($pedido->estado !== 'SOLICITADO') {
                throw new PedidoException('Solo se cotizan pedidos en estado SOLICITADO.');
            }

            if (Carbon::parse($plazo)->startOfDay()->lt(today())) {
                throw new PedidoException('El plazo estimado no puede estar en el pasado.');
            }

            $hayDisponible = false;
            $cambios = [];

            foreach ($pedido->detalles as $d) {
                $linea = $lineas[$d->id_detalle] ?? null;
                $nombre = $d->variante->producto->nombre . ' (' . $d->variante->etiqueta() . ')';

                if ($linea === null) {
                    throw new PedidoException("Falta cotizar {$nombre}.");
                }

                $precio = round((float) $linea['precio'], 2);
                $cantidad = (int) $linea['cantidad'];

                if ($cantidad > (int) $d->cantidad_solicitada) {
                    throw new PedidoException("{$nombre}: no puedes cotizar más de lo que pidió el cliente ({$d->cantidad_solicitada}).");
                }

                if ($cantidad > (int) $d->variante->stock_actual) {
                    throw new PedidoException("{$nombre}: solo tienes {$d->variante->stock_actual} en stock.");
                }

                $hayDisponible = $hayDisponible || $cantidad > 0;
                $cambios[$d->id_detalle] = ['precio_unitario' => $precio, 'cantidad_cotizada' => $cantidad];
            }

            if (! $hayDisponible) {
                throw new PedidoException('La cotización debe incluir al menos un producto disponible. Si no puedes atender el pedido, cancélalo.');
            }

            foreach ($cambios as $idDetalle => $valores) {
                DetallePedido::where('id_detalle', $idDetalle)->update($valores);
            }

            Pedido::where('id_pedido', $idPedido)->update([
                'estado' => 'COTIZADO',
                'plazo_estimado' => $plazo,
                'condiciones_cotizacion' => $condiciones ?: null,
            ]);

            $this->avisar('COTIZACION_ENVIADA', $idPedido, $pedido->id_cliente);
            $this->avisar('COTIZACION_ENVIADA', $idPedido, $pedido->local->id_emprendedor);

            return $pedido->fresh();
        });
    }

    /** El cliente dueño del pedido acepta (CONFIRMADO, descuenta stock) o rechaza la cotización. */
    public function responder(Usuario $cliente, int $idPedido, bool $acepta, ?string $motivo): Pedido
    {
        return DB::transaction(function () use ($cliente, $idPedido, $acepta, $motivo) {
            $pedido = Pedido::lockForUpdate()
                ->with(['local', 'detalles.variante.producto'])
                ->find($idPedido);

            if (! $pedido || (int) $pedido->id_cliente !== (int) $cliente->id_usuario) {
                throw new PedidoException('Ese pedido no existe en tu cuenta.');
            }

            if ($pedido->estado !== 'COTIZADO') {
                throw new PedidoException('Solo se responde una cotización en estado COTIZADO.');
            }

            if ($acepta) {
                foreach ($pedido->detalles as $d) {
                    if ((int) $d->cantidad_cotizada <= 0) {
                        continue;
                    }

                    $stock = (int) Variante::lockForUpdate()->find($d->id_variante)->stock_actual;

                    if ($stock < (int) $d->cantidad_cotizada) {
                        $nombre = $d->variante->producto->nombre . ' (' . $d->variante->etiqueta() . ')';
                        throw new PedidoException("Ya no hay stock suficiente de {$nombre}. Escríbele a la tienda para ajustar la cotización.");
                    }
                }

                // El trigger de la base descuenta el stock al pasar a CONFIRMADO.
                Pedido::where('id_pedido', $idPedido)->update(['estado' => 'CONFIRMADO']);
                $tipo = 'PEDIDO_CONFIRMADO';
            } else {
                Pedido::where('id_pedido', $idPedido)->update([
                    'estado' => 'RECHAZADO',
                    'motivo_cierre' => $motivo ?: null,
                ]);
                $tipo = 'PEDIDO_RECHAZADO';
            }

            $this->avisar($tipo, $idPedido, $pedido->id_cliente);
            $this->avisar($tipo, $idPedido, $pedido->local->id_emprendedor);

            return $pedido->fresh();
        });
    }

    /** El cliente o el emprendedor del pedido lo cancelan mientras siga SOLICITADO o COTIZADO. */
    public function cancelar(Usuario $usuario, int $idPedido, ?string $motivo): Pedido
    {
        return DB::transaction(function () use ($usuario, $idPedido, $motivo) {
            $pedido = Pedido::lockForUpdate()->with('local')->find($idPedido);

            $esParte = $pedido && in_array(
                (int) $usuario->id_usuario,
                [(int) $pedido->id_cliente, (int) $pedido->local->id_emprendedor],
                true
            );

            if (! $esParte) {
                throw new PedidoException('Ese pedido no existe en tu cuenta.');
            }

            if (! in_array($pedido->estado, ['SOLICITADO', 'COTIZADO'], true)) {
                throw new PedidoException('Solo se cancelan pedidos SOLICITADOS o COTIZADOS.');
            }

            Pedido::where('id_pedido', $idPedido)->update([
                'estado' => 'CANCELADO',
                'motivo_cierre' => $motivo ?: null,
            ]);

            $this->avisar('PEDIDO_CANCELADO', $idPedido, $pedido->id_cliente);
            $this->avisar('PEDIDO_CANCELADO', $idPedido, $pedido->local->id_emprendedor);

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