<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarTiendaRequest;
use App\Models\LocalVirtual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// CRUD de la tienda propia del emprendedor, con los 4 verbos HTTP.
class MiTiendaApiController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->datos($this->propia($request))]);
    }

    public function store(GuardarTiendaRequest $request): JsonResponse
    {
        if ($request->user()->local) {
            return response()->json(['message' => 'Ya tienes una tienda. Usa PUT para modificarla.'], 409);
        }

        $local = $request->user()->local()->create($request->safe()->except(['logo', 'banner']));

        return response()->json(['message' => 'Tu tienda fue creada.', 'data' => $this->datos($local->refresh())], 201);
    }

    public function update(GuardarTiendaRequest $request): JsonResponse
    {
        $local = $this->propia($request);
        $datos = $request->safe()->except(['logo', 'banner']);

        if ($local->estado === 'SUSPENDIDO') {
            unset($datos['estado']);
        }

        $local->update($datos);

        return response()->json(['message' => 'Los cambios se guardaron.', 'data' => $this->datos($local->refresh())]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $local = $this->propia($request);
        abort_if($local->estado === 'SUSPENDIDO', 403, 'Tu tienda fue suspendida por el administrador.');

        $local->update(['estado' => 'INACTIVO']);

        return response()->json(['message' => 'Tu tienda quedó desactivada (estado INACTIVO).']);
    }

    private function propia(Request $request): LocalVirtual
    {
        $local = $request->user()->local;
        abort_if(! $local, 404, 'Todavía no tienes tienda. Créala con POST /api/mi-tienda.');

        return $local;
    }

    private function datos(LocalVirtual $l): array
    {
        return [
            'id' => $l->id_local,
            'nombre_tienda' => $l->nombre_tienda,
            'url_tienda' => $l->url_tienda,
            'eslogan' => $l->eslogan,
            'descripcion' => $l->descripcion,
            'telefono_whatsapp' => $l->telefono_whatsapp,
            'ciudad' => $l->ciudad,
            'direccion' => $l->direccion,
            'logo_url' => $l->logo_url,
            'banner_url' => $l->banner_url,
            'color_primario' => $l->color_primario,
            'color_secundario' => $l->color_secundario,
            'historia_marca' => $l->historia_marca,
            'estado' => $l->estado,
        ];
    }
}
