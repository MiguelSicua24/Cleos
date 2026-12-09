<?php

use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Catalogo\CatalogoController;
use App\Http\Controllers\Catalogo\ImagenController;
use App\Http\Controllers\Catalogo\ProductoController;
use App\Http\Controllers\Catalogo\StockController;
use App\Http\Controllers\Catalogo\VarianteController;
use Illuminate\Support\Facades\Route;

// Módulo 3: Catálogo

// Vitrina pública
Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('/producto/{id}', [CatalogoController::class, 'show'])->whereNumber('id')->name('catalogo.show');

// Categorías (administrador)
Route::middleware(['auth', 'rol:ADMINISTRADOR'])
    ->prefix('admin/categorias')
    ->name('categorias.')
    ->group(function () {
        Route::get('/', [CategoriaController::class, 'index'])->name('index');
        Route::get('/crear', [CategoriaController::class, 'create'])->name('create');
        Route::post('/', [CategoriaController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [CategoriaController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [CategoriaController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [CategoriaController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

// Productos, variantes y stock (emprendedor)
Route::middleware(['auth', 'rol:EMPRENDEDOR'])
    ->prefix('mi-tienda/productos')
    ->name('productos.')
    ->group(function () {
        Route::get('/', [ProductoController::class, 'index'])->name('index');
        Route::get('/crear', [ProductoController::class, 'create'])->name('create');
        Route::post('/', [ProductoController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [ProductoController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [ProductoController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [ProductoController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::patch('/{id}/estado', [ProductoController::class, 'cambiarEstado'])->whereNumber('id')->name('estado');

        Route::post('/{id}/imagenes', [ImagenController::class, 'store'])
            ->whereNumber('id')->name('imagenes.store');
        Route::delete('/{id}/imagenes/{imagen}', [ImagenController::class, 'destroy'])
            ->whereNumber(['id', 'imagen'])->name('imagenes.destroy');

        Route::post('/{id}/variantes', [VarianteController::class, 'store'])
            ->whereNumber('id')->name('variantes.store');
        Route::put('/{id}/variantes/{variante}', [VarianteController::class, 'update'])
            ->whereNumber(['id', 'variante'])->name('variantes.update');
        Route::delete('/{id}/variantes/{variante}', [VarianteController::class, 'destroy'])
            ->whereNumber(['id', 'variante'])->name('variantes.destroy');

        Route::post('/{id}/variantes/{variante}/stock', [StockController::class, 'store'])
            ->whereNumber(['id', 'variante'])->name('stock.store');
    });