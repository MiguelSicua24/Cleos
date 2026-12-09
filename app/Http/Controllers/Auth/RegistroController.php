<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistroRequest;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegistroController extends Controller
{
    public function create(): View
    {
        return view('auth.registro');
    }

    public function store(RegistroRequest $request): RedirectResponse
    {
        $usuario = DB::transaction(function () use ($request) {
            $usuario = Usuario::create([
                'nombre' => $request->nombre,
                'correo' => $request->correo,
                'telefono' => $request->telefono,
                'tipo_documento' => $request->tipo_documento,
                'numero_documento' => $request->numero_documento,
                'contrasena' => Hash::make($request->password),
            ]);

            $rol = Rol::where('nombre', $request->rol)->firstOrFail();
            $usuario->roles()->attach($rol->id_rol);

            return $usuario;
        });

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('panel')
        ->with('exito', '¡Cuenta creada con éxito! Bienvenido a Cleos.');
    }
}