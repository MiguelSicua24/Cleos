<?php

use App\Http\Controllers\Sincronizacion\BorradorController;
use App\Http\Controllers\Sincronizacion\ImportacionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'rol:EMPRENDEDOR'])
    ->prefix('sincronizacion')
    ->name('sincronizacion.')
    ->group(function () {
        Route::get('/', [ImportacionController::class, 'index'])->name('index');
        Route::get('/nueva', [ImportacionController::class, 'create'])->name('create');
        Route::post('/', [ImportacionController::class, 'store'])->name('store');
        Route::get('/{id}', [ImportacionController::class, 'show'])->whereNumber('id')->name('show');

        Route::get('/borrador/{id}', [BorradorController::class, 'edit'])->whereNumber('id')->name('borrador.edit');
        Route::put('/borrador/{id}', [BorradorController::class, 'confirm'])->whereNumber('id')->name('borrador.confirm');
        Route::post('/borrador/{id}/descartar', [BorradorController::class, 'discard'])->whereNumber('id')->name('borrador.discard');
    });
// Modulo 2: Sincronizacion (persona B)
