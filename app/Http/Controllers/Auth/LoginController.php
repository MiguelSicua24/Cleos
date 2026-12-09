<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'correo' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'required' => 'Este campo es obligatorio.',
            'correo.email' => 'Ingresa un correo válido.',
        ]);

        $credenciales = [
            'correo' => $datos['correo'],
            'password' => $datos['password'],
            'estado' => 'ACTIVO',
        ];

        try {
            $autenticado = Auth::attempt($credenciales);
        } catch (\RuntimeException $e) {
            // Hash con formato no compatible: se trata como credenciales inválidas.
            report($e);
            $autenticado = false;
        }

        if ($autenticado) {
            $request->session()->regenerate();
            $this->auditar($request, 'LOGIN_EXITOSO', 'Inicio de sesión correcto', Auth::id());

            return redirect()->intended(route('panel'))
                ->with('exito', '¡Bienvenido de nuevo! Has iniciado sesión correctamente.');
        }


        $existente = Usuario::where('correo', $datos['correo'])->first();
        $this->auditar($request, 'LOGIN_FALLIDO', 'Credenciales inválidas o cuenta no activa', $existente?->id_usuario);

        return back()
            ->withErrors(['correo' => 'Las credenciales no coinciden o la cuenta no está activa.'])
            ->onlyInput('correo');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function auditar(Request $request, string $tipo, string $descripcion, ?int $idUsuario): void
    {
        RegistroAuditoria::forceCreate([
            'tipo_evento' => $tipo,
            'descripcion' => $descripcion,
            'ip_origen' => $request->ip(),
            'correo_intentado' => $request->input('correo'),
            'id_usuario' => $idUsuario,
        ]);
    }
}