<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CatalogoApiController;
use App\Http\Controllers\Api\MiTiendaApiController;
use App\Http\Controllers\Api\PedidoApiController;
use App\Http\Controllers\Api\ProductoApiController;
use Illuminate\Support\Facades\Route;

// Estado del servicio
Route::get('/ping', fn () => response()->json(['app' => 'Cleos', 'status' => 'ok']));

// Autenticación (devuelve un token Bearer)
Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:5,1');

// Lectura pública del catálogo (solo GET, sin token)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/catalogo', [CatalogoApiController::class, 'productos']);
    Route::get('/catalogo/{id}', [CatalogoApiController::class, 'producto'])->whereNumber('id');
    Route::get('/tiendas', [CatalogoApiController::class, 'tiendas']);
    Route::get('/tiendas/{slug}', [CatalogoApiController::class, 'tienda'])->where('slug', '[a-z0-9-]+');
    Route::get('/categorias', [CatalogoApiController::class, 'categorias']);
});

// Servicios protegidos con token (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/me', [AuthApiController::class, 'me']);

    // Pedidos: el emprendedor ve los recibidos; el cliente, los suyos
    Route::get('/pedidos', [PedidoApiController::class, 'index']);
    Route::get('/pedidos/{id}', [PedidoApiController::class, 'show'])->whereNumber('id');

    Route::middleware('rol:EMPRENDEDOR')->group(function () {
        // Mi tienda: CRUD con los cuatro verbos
        Route::get('/mi-tienda', [MiTiendaApiController::class, 'show']);
        Route::post('/mi-tienda', [MiTiendaApiController::class, 'store']);
        Route::put('/mi-tienda', [MiTiendaApiController::class, 'update']);
        Route::delete('/mi-tienda', [MiTiendaApiController::class, 'destroy']);

        // Mis productos: CRUD
        Route::prefix('productos')->group(function () {
            Route::get('/', [ProductoApiController::class, 'index']);
            Route::get('/{id}', [ProductoApiController::class, 'show'])->whereNumber('id');
            Route::post('/', [ProductoApiController::class, 'store']);
            Route::put('/{id}', [ProductoApiController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [ProductoApiController::class, 'destroy'])->whereNumber('id');
        });
    });
});
