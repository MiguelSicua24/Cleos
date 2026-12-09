<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');


require __DIR__ . '/modulos/tiendas.php';
require __DIR__ . '/modulos/catalogo.php';
require __DIR__ . '/modulos/sincronizacion.php';
require __DIR__ . '/modulos/pedidos.php';
require __DIR__ . '/modulos/auth.php';
require __DIR__ . '/modulos/reportes.php';
require __DIR__ . '/modulos/admin.php';

#nuevos modulos
