<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LocalVirtual;
use App\Models\RegistroAuditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Gestión de tiendas por el administrador: consultar, suspender y reactivar.
class TiendaAdminController extends Controller
{
    private const ESTADOS = ['ACTIVO', 'INACTIVO', 'SUSPENDIDO'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $estado = $request->query('estado');

        $tiendas = LocalVirtual::with('emprendedor:id_usuario,nombre,correo')
            ->withCount('productos')
            ->when($q !== '', fn ($c) => $c->where(fn ($w) => $w
                ->where('nombre_tienda', 'like', "%{$q}%")
                ->orWhere('url_tienda', 'like', "%{$q}%")
                ->orWhere('ciudad', 'like', "%{$q}%")))
            ->when(is_string($estado) && in_array($estado, self::ESTADOS, true), fn ($c) => $c->where('estado', $estado))
            ->orderBy('nombre_tienda')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tiendas.index', ['tiendas' => $tiendas, 'q' => $q, 'estado' => $estado, 'estados' => self::ESTADOS]);
    }

    public function cambiarEstado(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(['ACTIVO', 'SUSPENDIDO'])]]);
        $local = LocalVirtual::findOrFail($id);

        if ($local->estado === $datos['estado']) {
            return back()->with('error', 'La tienda ya estaba en ese estado.');
        }

        $local->update(['estado' => $datos['estado']]);

        RegistroAuditoria::forceCreate([
            'tipo_evento' => 'CAMBIO_PERMISOS',
            'descripcion' => "Tienda #{$local->id_local} ({$local->nombre_tienda}) pasó a {$datos['estado']}",
            'ip_origen' => $request->ip(),
            'id_usuario' => $request->user()->id_usuario,
        ]);

        return back()->with('exito', $datos['estado'] === 'SUSPENDIDO'
            ? "La tienda «{$local->nombre_tienda}» fue suspendida y ya no se ve en la vitrina."
            : "La tienda «{$local->nombre_tienda}» fue reactivada.");
    }
}
