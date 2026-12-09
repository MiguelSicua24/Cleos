<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\PedidoException;
use Illuminate\Database\QueryException;

trait ManejaErroresPedido
{
    /** Ejecuta la acción y devuelve el mensaje de error, o null si todo salió bien. */
    protected function intentar(callable $accion): ?string
    {
        try {
            $accion();

            return null;
        } catch (PedidoException $e) {
            return $e->getMessage();
        } catch (QueryException $e) {
            // SQLSTATE 45000 = regla de negocio de un trigger, con mensaje legible.
            if (($e->errorInfo[0] ?? '') === '45000') {
                return $e->errorInfo[2] ?? 'No se pudo completar la acción.';
            }

            report($e);

            return 'No se pudo completar la acción. Inténtalo de nuevo.';
        }
    }
}