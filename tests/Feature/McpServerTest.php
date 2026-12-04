<?php

namespace Tests\Feature;

use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_mcp_requires_a_valid_token_and_an_authorized_role(): void
    {
        $message = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

        $this->postJson('/mcp/pixel-memory', $message)->assertUnauthorized();

        $user = User::factory()->create();
        $token = $user->createToken('mcp')->plainTextToken;
        $this->withToken($token)->postJson('/mcp/pixel-memory', $message)->assertForbidden();

        $user->tokens()->delete();
        app('auth')->forgetGuards();
        $this->withToken($token)->postJson('/mcp/pixel-memory', $message)->assertUnauthorized();
    }

    public function test_mcp_lists_tools_and_only_exposes_playable_decks_and_the_users_own_games(): void
    {
        Role::create(['name' => 'player']);
        $player = User::factory()->create();
        $player->assignRole('player');
        $other = User::factory()->create();
        $deck = Deck::create(['name' => 'Playable', 'category' => 'Cards', 'difficulty' => 'normal', 'created_by' => $player->id, 'is_active' => true]);
        $deck->cards()->create(['pair_id' => 1, 'image_path' => 'game/card.png', 'label' => 'Ace']);
        Deck::create(['name' => 'Inactive', 'category' => 'Cards', 'difficulty' => 'normal', 'created_by' => $player->id, 'is_active' => false]);
        Deck::create(['name' => 'Empty', 'category' => 'Cards', 'difficulty' => 'normal', 'created_by' => $player->id, 'is_active' => true]);
        $player->gameSessions()->create(['deck_id' => $deck->id, 'score' => 900, 'moves' => 10, 'duration_seconds' => 20, 'completed_at' => now()]);
        $other->gameSessions()->create(['deck_id' => $deck->id, 'score' => 777, 'moves' => 11, 'duration_seconds' => 25, 'completed_at' => now()]);
        $this->withToken($player->createToken('mcp')->plainTextToken);

        $this->postJson('/mcp/pixel-memory', [
            'jsonrpc' => '2.0', 'id' => 0, 'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-11-25',
                'capabilities' => new \stdClass,
                'clientInfo' => ['name' => 'test-client', 'version' => '1.0'],
            ],
        ])->assertOk()->assertJsonPath('result.serverInfo.name', 'Pixel Memory Server');

        $this->postJson('/mcp/pixel-memory', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
            ->assertOk()->assertJsonCount(2, 'result.tools')
            ->assertJsonFragment(['name' => 'list-playable-decks'])
            ->assertJsonFragment(['name' => 'list-my-game-sessions']);

        $decks = $this->postJson('/mcp/pixel-memory', [
            'jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call',
            'params' => ['name' => 'list-playable-decks', 'arguments' => []],
        ])->assertOk();
        $deckData = json_decode($decks->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(1, $deckData['data']);
        $this->assertSame('Playable', $deckData['data'][0]['name']);

        $sessions = $this->postJson('/mcp/pixel-memory', [
            'jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call',
            'params' => ['name' => 'list-my-game-sessions', 'arguments' => ['user_id' => $other->id]],
        ])->assertOk();
        $history = json_decode($sessions->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(1, $history['data']);
        $this->assertSame(900, $history['data'][0]['score']);
    }

    public function test_administrators_can_connect_but_only_see_their_own_games(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $other = User::factory()->create();
        $deck = Deck::create(['name' => 'Deck', 'category' => 'Cards', 'difficulty' => 'normal', 'created_by' => $admin->id, 'is_active' => true]);
        $other->gameSessions()->create(['deck_id' => $deck->id, 'score' => 777, 'moves' => 11, 'duration_seconds' => 25, 'completed_at' => now()]);

        $response = $this->withToken($admin->createToken('mcp')->plainTextToken)->postJson('/mcp/pixel-memory', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => 'list-my-game-sessions', 'arguments' => []],
        ])->assertOk();

        $history = json_decode($response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([], $history['data']);
    }

    public function test_game_history_can_be_paged_without_exposing_other_users_games(): void
    {
        Role::create(['name' => 'player']);
        $player = User::factory()->create();
        $player->assignRole('player');
        $other = User::factory()->create();
        $deck = Deck::create(['name' => 'Deck', 'category' => 'Cards', 'difficulty' => 'normal', 'created_by' => $player->id, 'is_active' => true]);
        for ($score = 1; $score <= 21; $score++) {
            $player->gameSessions()->create(['deck_id' => $deck->id, 'score' => $score, 'moves' => 10, 'duration_seconds' => 20, 'completed_at' => now()]);
        }
        $other->gameSessions()->create(['deck_id' => $deck->id, 'score' => 777, 'moves' => 10, 'duration_seconds' => 20, 'completed_at' => now()]);

        $response = $this->withToken($player->createToken('mcp')->plainTextToken)->postJson('/mcp/pixel-memory?page=2', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => 'list-my-game-sessions', 'arguments' => []],
        ])->assertOk();

        $history = json_decode($response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(2, $history['current_page']);
        $this->assertSame(21, $history['total']);
        $this->assertCount(1, $history['data']);
        $this->assertSame(1, $history['data'][0]['score']);
    }
}
