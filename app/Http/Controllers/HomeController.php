<?php

namespace App\Http\Controllers;

use App\Models\LocalVirtual;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $totalTiendas = LocalVirtual::count();

        return view('home', compact('totalTiendas'));
    }
}