<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistroAuditoria;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Gestión de usuarios por el administrador: consultar, bloquear y reactivar cuentas.
class UsuarioAdminController extends Controller
{
    private const ESTADOS = ['ACTIVO', 'INACTIVO', 'BLOQUEADO'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $rol = $request->query('rol');
        $estado = $request->query('estado');

        $usuarios = Usuario::with('roles')
            ->when($q !== '', fn ($c) => $c->where(fn ($w) => $w
                ->where('nombre', 'like', "%{$q}%")
                ->orWhere('correo', 'like', "%{$q}%")))
            ->when(is_string($rol) && $rol !== '', fn ($c) => $c->whereHas('roles', fn ($r) => $r->where('nombre', $rol)))
            ->when(is_string($estado) && in_array($estado, self::ESTADOS, true), fn ($c) => $c->where('estado', $estado))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('admin.usuarios.index', [
            'usuarios' => $usuarios,
            'q' => $q,
            'rol' => $rol,
            'estado' => $estado,
            'roles' => Rol::orderBy('nombre')->pluck('nombre'),
            'estados' => self::ESTADOS,
        ]);
    }

    public function cambiarEstado(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(['ACTIVO', 'BLOQUEADO'])]]);
        $usuario = Usuario::findOrFail($id);

        if ($usuario->id_usuario === $request->user()->id_usuario) {
            return back()->with('error', 'No puedes bloquear tu propia cuenta.');
        }
        if ($usuario->estado === $datos['estado']) {
            return back()->with('error', 'La cuenta ya estaba en ese estado.');
        }

        DB::table('usuario')->where('id_usuario', $usuario->id_usuario)->update(['estado' => $datos['estado']]);

        if ($datos['estado'] === 'BLOQUEADO') {
            // Cierra tokens de la API y sesiones abiertas para que el bloqueo sea inmediato.
            $usuario->tokens()->delete();
            try {
                DB::table('sessions')->where('user_id', $usuario->id_usuario)->delete();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        RegistroAuditoria::forceCreate([
            'tipo_evento' => 'CAMBIO_PERMISOS',
            'descripcion' => "Cuenta #{$usuario->id_usuario} ({$usuario->correo}) pasó a {$datos['estado']}",
            'ip_origen' => $request->ip(),
            'id_usuario' => $request->user()->id_usuario,
        ]);

        return back()->with('exito', $datos['estado'] === 'BLOQUEADO'
            ? "La cuenta de {$usuario->nombre} fue bloqueada."
            : "La cuenta de {$usuario->nombre} fue reactivada.");
    }
}
