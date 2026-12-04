<?php

use App\Http\Controllers\Tienda\MiTiendaController;
use App\Http\Controllers\Tienda\TiendaController;
use Illuminate\Support\Facades\Route;

// Módulo 1: Tiendas

// Público
Route::get('/tienda/{slug}', [TiendaController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('tienda.show');

// Panel del emprendedor
Route::middleware(['auth', 'rol:EMPRENDEDOR'])
    ->prefix('mi-tienda')
    ->name('mitienda.')
    ->group(function () {
        Route::get('/', [MiTiendaController::class, 'index'])->name('index');
        Route::get('/crear', [MiTiendaController::class, 'create'])->name('create');
        Route::post('/', [MiTiendaController::class, 'store'])->name('store');
        Route::get('/editar', [MiTiendaController::class, 'edit'])->name('edit');
        Route::put('/', [MiTiendaController::class, 'update'])->name('update');
        Route::delete('/', [MiTiendaController::class, 'destroy'])->name('destroy');
    });