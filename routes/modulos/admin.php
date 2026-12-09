<?php

use App\Http\Controllers\Admin\TiendaAdminController;
use App\Http\Controllers\Admin\UsuarioAdminController;
use Illuminate\Support\Facades\Route;

// Gestión de la plataforma (administrador): tiendas y usuarios.
Route::middleware(['auth', 'rol:ADMINISTRADOR'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/tiendas', [TiendaAdminController::class, 'index'])->name('tiendas.index');
        Route::patch('/tiendas/{id}/estado', [TiendaAdminController::class, 'cambiarEstado'])
            ->whereNumber('id')->name('tiendas.estado');

        Route::get('/usuarios', [UsuarioAdminController::class, 'index'])->name('usuarios.index');
        Route::patch('/usuarios/{id}/estado', [UsuarioAdminController::class, 'cambiarEstado'])
            ->whereNumber('id')->name('usuarios.estado');
    });
