<?php

use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Reporte\DashboardController;
use App\Http\Controllers\Reporte\InventarioController;
use Illuminate\Support\Facades\Route;

// Reportes y dashboards

Route::middleware('auth')->prefix('reportes')->name('reportes.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('rol:EMPRENDEDOR,ADMINISTRADOR')
        ->name('index');

    Route::middleware('rol:EMPRENDEDOR')->group(function () {
        Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario');
        Route::get('/inventario/exportar', [InventarioController::class, 'exportar'])->name('inventario.csv');
    });

    Route::middleware('rol:ADMINISTRADOR')->group(function () {
        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria');
        Route::get('/auditoria/exportar', [AuditoriaController::class, 'exportar'])->name('auditoria.csv');
    });
});