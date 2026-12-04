<?php

namespace App\Http\Controllers\Concerns;

use App\Models\LocalVirtual;
use App\Models\Producto;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

trait UsaTiendaPropia
{
    protected function localPropio(Request $request): LocalVirtual
    {
        $local = $request->user()->local;

        if (! $local) {
            throw new HttpResponseException(
                redirect()->route('mitienda.create')->with('error', 'Primero crea tu tienda.')
            );
        }

        return $local;
    }

    protected function productoPropio(Request $request, int $id): Producto
    {
        return $this->localPropio($request)->productos()->findOrFail($id);
    }
}