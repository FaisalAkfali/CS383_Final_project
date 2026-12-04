<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Api\ClientDataController;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('List active decks that have cards and can be played.')]
#[IsReadOnly]
class ListPlayableDecks extends Tool
{
    public function handle(ClientDataController $controller): Response
    {
        return Response::json($controller->decks()->getData(true));
    }
}
