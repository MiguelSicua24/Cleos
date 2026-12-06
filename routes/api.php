<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\ProductoApiController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['app' => 'Cleos', 'status' => 'ok']));

Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/me', [AuthApiController::class, 'me']);

    Route::middleware('rol:EMPRENDEDOR')->prefix('productos')->group(function () {
        Route::get('/', [ProductoApiController::class, 'index']);
        Route::get('/{id}', [ProductoApiController::class, 'show'])->whereNumber('id');
        Route::post('/', [ProductoApiController::class, 'store']);
        Route::put('/{id}', [ProductoApiController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [ProductoApiController::class, 'destroy'])->whereNumber('id');
    });
});