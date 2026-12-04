<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ListMyGameSessions;
use App\Mcp\Tools\ListPlayableDecks;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Pixel Memory Server')]
#[Version('0.0.1')]
#[Instructions('List playable decks and the authenticated user\'s saved games.')]
class PixelMemoryServer extends Server
{
    protected array $tools = [
        ListPlayableDecks::class,
        ListMyGameSessions::class,
    ];
}
