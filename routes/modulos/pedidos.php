<?php

use App\Http\Controllers\Pedido\CarritoController;
use Illuminate\Support\Facades\Route;

// Módulo 4: Pedidos

// Carrito (solo clientes)
Route::middleware(['auth', 'rol:CLIENTE'])
    ->prefix('carrito')
    ->name('carrito.')
    ->group(function () {
        Route::get('/', [CarritoController::class, 'index'])->name('index');
        Route::post('/agregar', [CarritoController::class, 'agregar'])->name('agregar');
        Route::put('/{variante}', [CarritoController::class, 'actualizar'])->whereNumber('variante')->name('actualizar');
        Route::delete('/{variante}', [CarritoController::class, 'quitar'])->whereNumber('variante')->name('quitar');
        Route::delete('/', [CarritoController::class, 'vaciar'])->name('vaciar');
    });