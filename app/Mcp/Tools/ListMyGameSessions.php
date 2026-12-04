<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Api\ClientDataController;
use Illuminate\Http\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('List the authenticated user\'s recent saved games, up to 20 per page.')]
#[IsReadOnly]
class ListMyGameSessions extends Tool
{
    public function handle(ClientDataController $controller, Request $request): Response
    {
        return Response::json($controller->sessions($request)->getData(true));
    }
}
