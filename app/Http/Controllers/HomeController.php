<?php

namespace App\Http\Controllers;

use App\Models\LocalVirtual;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $tiendas = LocalVirtual::activo()
            ->when($q !== '', function ($consulta) use ($q) {
                $consulta->where(function ($donde) use ($q) {
                    $donde->where('nombre_tienda', 'like', "%{$q}%")
                          ->orWhere('descripcion', 'like', "%{$q}%");
                });
            })
            ->orderBy('nombre_tienda')
            ->paginate(9)
            ->withQueryString();

        return view('home', compact('tiendas', 'q'));
    }
}