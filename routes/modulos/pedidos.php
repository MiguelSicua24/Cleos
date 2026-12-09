<?php

use App\Http\Controllers\Pedido\CarritoController;
use App\Http\Controllers\Pedido\PedidoController;
use App\Http\Controllers\Pedido\PedidoEmprendedorController;
use Illuminate\Support\Facades\Route;

// Módulo 4: Pedidos

// Cliente: carrito y pedidos propios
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
        Route::post('/{id}/responder', [PedidoController::class, 'responder'])->whereNumber('id')->name('responder');
        Route::post('/{id}/cancelar', [PedidoController::class, 'cancelar'])->whereNumber('id')->name('cancelar');
        Route::get('/{id}/pdf', [PedidoController::class, 'pdf'])->whereNumber('id')->name('pdf');
    });
});

// Emprendedor: solicitudes recibidas y cotización
Route::middleware(['auth', 'rol:EMPRENDEDOR'])
    ->prefix('mi-tienda/pedidos')
    ->name('recibidos.')
    ->group(function () {
        Route::get('/', [PedidoEmprendedorController::class, 'index'])->name('index');
        Route::get('/{id}', [PedidoEmprendedorController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/cotizar', [PedidoEmprendedorController::class, 'cotizar'])->whereNumber('id')->name('cotizar');
        Route::post('/{id}/cancelar', [PedidoEmprendedorController::class, 'cancelar'])->whereNumber('id')->name('cancelar');
        Route::get('/{id}/pdf', [PedidoEmprendedorController::class, 'pdf'])->whereNumber('id')->name('pdf');
    });