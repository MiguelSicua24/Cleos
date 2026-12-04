<?php

use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['app' => 'Cleos', 'status' => 'ok']));