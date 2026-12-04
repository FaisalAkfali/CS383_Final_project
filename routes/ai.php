<?php

use App\Mcp\Servers\PixelMemoryServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Route::middleware(['auth:sanctum', 'role:admin|player', 'throttle:60,1'])->group(function () {
    Mcp::web('/mcp/pixel-memory', PixelMemoryServer::class);
});
