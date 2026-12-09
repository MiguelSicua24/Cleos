<?php

use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Reporte\DashboardController;
use App\Http\Controllers\Reporte\InventarioController;
use App\Http\Controllers\Reporte\VentasController;
use App\Http\Controllers\Reporte\VentasTiendasController;
use Illuminate\Support\Facades\Route;

// Reportes y dashboards

Route::middleware('auth')->prefix('reportes')->name('reportes.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('rol:EMPRENDEDOR,ADMINISTRADOR')
        ->name('index');

    Route::middleware('rol:EMPRENDEDOR')->group(function () {
        Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario');
        Route::get('/inventario/exportar', [InventarioController::class, 'exportar'])->name('inventario.csv');
        Route::get('/ventas', [VentasController::class, 'index'])->name('ventas');
        Route::get('/ventas/csv', [VentasController::class, 'csv'])->name('ventas.csv');
        Route::get('/ventas/pdf', [VentasController::class, 'pdf'])->name('ventas.pdf');
    });

    Route::middleware('rol:ADMINISTRADOR')->group(function () {
        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria');
        Route::get('/auditoria/exportar', [AuditoriaController::class, 'exportar'])->name('auditoria.csv');
        Route::get('/tiendas', [VentasTiendasController::class, 'index'])->name('tiendas');
        Route::get('/tiendas/csv', [VentasTiendasController::class, 'csv'])->name('tiendas.csv');
        Route::get('/tiendas/pdf', [VentasTiendasController::class, 'pdf'])->name('tiendas.pdf');
    });
});