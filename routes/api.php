<?php

use App\Http\Controllers\Api\MetalController;
use App\Http\Controllers\Api\PriceController;
use Illuminate\Support\Facades\Route;

Route::get('/metals', [MetalController::class, 'index']);
Route::get('/prices/{code}/latest', [PriceController::class, 'latest']);
Route::get('/prices/{code}/history', [PriceController::class, 'history']);
