<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarTiendaRequest;
use App\Models\LocalVirtual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MiTiendaController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $local = $request->user()->local;

        if (! $local) {
            return redirect()->route('mitienda.create');
        }

        return view('tienda.mi-tienda.index', compact('local'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->local) {
            return redirect()->route('mitienda.index');
        }

        return view('tienda.mi-tienda.create', ['local' => new LocalVirtual()]);
    }

    public function store(GuardarTiendaRequest $request): RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario->local) {
            return redirect()->route('mitienda.index');
        }

        $local = $usuario->local()->create($request->safe()->except(['logo', 'banner']));
        $this->guardarImagenes($request, $local);

        return redirect()->route('mitienda.index')->with('exito', 'Tu tienda fue creada.');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $local = $request->user()->local;

        if (! $local) {
            return redirect()->route('mitienda.create');
        }

        return view('tienda.mi-tienda.edit', compact('local'));
    }

    public function update(GuardarTiendaRequest $request): RedirectResponse
    {
        $local = $request->user()->local;

        if (! $local) {
            return redirect()->route('mitienda.create');
        }

        $datos = $request->safe()->except(['logo', 'banner']);

        // Una tienda suspendida por el administrador no puede cambiar su estado.
        if ($local->estado === 'SUSPENDIDO') {
            unset($datos['estado']);
        }

        $local->update($datos);
        $this->guardarImagenes($request, $local);

        return redirect()->route('mitienda.index')->with('exito', 'Los cambios se guardaron.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $local = $request->user()->local;

        if (! $local) {
            return redirect()->route('mitienda.create');
        }

        abort_if($local->estado === 'SUSPENDIDO', 403);

        $local->update(['estado' => 'INACTIVO']);

        return redirect()->route('mitienda.index')->with('exito', 'Tu tienda quedó desactivada.');
    }

    // Logo y portada se suben como archivo; la ruta pública queda en logo_url / banner_url.
    private function guardarImagenes(GuardarTiendaRequest $request, LocalVirtual $local): void
    {
        foreach (['logo' => 'logo_url', 'banner' => 'banner_url'] as $campo => $columna) {
            if (! $request->hasFile($campo)) {
                continue;
            }

            $anterior = $local->{$columna};
            $ruta = $request->file($campo)->store("tiendas/{$local->id_local}", 'public');
            $local->update([$columna => Storage::url($ruta)]);

            if ($anterior && str_starts_with($anterior, '/storage/')) {
                Storage::disk('public')->delete(substr($anterior, strlen('/storage/')));
            }
        }
    }
}
