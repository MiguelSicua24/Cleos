<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'correo' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = Usuario::where('correo', $datos['correo'])->first();

        $valido = false;
        if ($usuario && $usuario->estado === 'ACTIVO') {
            try {
                $valido = Hash::check($datos['password'], $usuario->contrasena);
            } catch (\RuntimeException $e) {
                report($e);
            }
        }

        if (! $valido) {
            $this->auditar($request, 'LOGIN_FALLIDO', 'API: credenciales inválidas o cuenta no activa', $usuario?->id_usuario);

            return response()->json(['message' => 'Credenciales inválidas o cuenta no activa.'], 401);
        }

        $this->auditar($request, 'LOGIN_EXITOSO', 'API: inicio de sesión correcto', $usuario->id_usuario);

        $token = $usuario->createToken('api', ['*'], now()->addHours(8))->plainTextToken;

        return response()->json([
            'token' => $token,
            'tipo' => 'Bearer',
            'expira_en_horas' => 8,
            'usuario' => [
                'id' => $usuario->id_usuario,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'roles' => $usuario->roles->pluck('nombre'),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $usuario = $request->user();

        return response()->json([
            'id' => $usuario->id_usuario,
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'roles' => $usuario->roles->pluck('nombre'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Sesión cerrada. El token ya no sirve.']);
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