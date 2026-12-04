<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\LocalVirtual;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TiendaController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        $local = LocalVirtual::activo()->where('url_tienda', $slug)->firstOrFail();

        $q = trim((string) $request->query('q'));

        $productos = $local->productos()
            ->activo()
            ->with('variantes')
            ->when($q !== '', fn ($consulta) => $consulta->buscar($q))
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return view('tienda.show', compact('local', 'productos', 'q'));
    }
}