<?php

use App\Http\Controllers\Pedido\CarritoController;
use App\Http\Controllers\Pedido\PedidoController;
use Illuminate\Support\Facades\Route;

// Módulo 4: Pedidos (cliente)

Route::middleware(['auth', 'rol:CLIENTE'])->group(function () {
    Route::prefix('carrito')->name('carrito.')->group(function () {
        Route::get('/', [CarritoController::class, 'index'])->name('index');
        Route::post('/agregar', [CarritoController::class, 'agregar'])->name('agregar');
        Route::put('/{variante}', [CarritoController::class, 'actualizar'])->whereNumber('variante')->name('actualizar');
        Route::delete('/{variante}', [CarritoController::class, 'quitar'])->whereNumber('variante')->name('quitar');
        Route::delete('/', [CarritoController::class, 'vaciar'])->name('vaciar');
    });

    Route::prefix('pedidos')->name('pedidos.')->group(function () {
        Route::get('/', [PedidoController::class, 'index'])->name('index');
        Route::get('/{id}', [PedidoController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/enviar/{local}', [PedidoController::class, 'store'])->whereNumber('local')->name('store');
    });
});