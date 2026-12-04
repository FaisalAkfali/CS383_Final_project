<?php

use App\Http\Controllers\Api\ClientDataController;
use App\Http\Controllers\Api\GameApiController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [TokenController::class, 'store']);

Route::post('/logout', [TokenController::class, 'destroy'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'role:admin|player'])->group(function () {
    Route::get('/decks', [ClientDataController::class, 'decks']);
    Route::get('/decks/{id}/cards', [GameApiController::class, 'getCards']);
    Route::get('/sessions', [ClientDataController::class, 'sessions']);
    Route::post('/sessions', [GameApiController::class, 'saveSession']);
});
