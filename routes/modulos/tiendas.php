<?php

use App\Http\Controllers\Tienda\TiendaController;
use Illuminate\Support\Facades\Route;

// Modulo 1: Tiendas (persona A)
Route::get('/tienda/{slug}', [TiendaController::class, 'show'])->name('tienda.show');
