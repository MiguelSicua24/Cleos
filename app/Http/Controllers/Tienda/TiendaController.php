<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\LocalVirtual;
use Illuminate\View\View;

class TiendaController extends Controller
{
    public function show(string $slug): View
    {
        $local = LocalVirtual::where('url_tienda', $slug)->firstOrFail();

        return view('tienda.show', compact('local'));
    }
}