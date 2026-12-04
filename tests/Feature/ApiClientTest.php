<?php

namespace Tests\Feature;

use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApiClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_issues_a_token_and_logout_revokes_only_that_token(): void
    {
        Role::create(['name' => 'player']);
        $user = User::factory()->create(['password' => 'password']);
        $user->assignRole('player');
        $otherToken = $user->createToken('other')->accessToken;

        $response = $this->postJson('/api/login', [
            'email' => $user->email, 'password' => 'password', 'device_name' => 'desktop',
        ])->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonPath('user.id', $user->id);
        $token = $response->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $otherToken->id]);
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/decks')->assertUnauthorized();
    }

    public function test_login_rejects_bad_credentials_and_accounts_without_roles(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong', 'device_name' => 'desktop'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'desktop'])
            ->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_limits_repeated_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $key = 'api-login:'.strtolower($user->email).'|127.0.0.1';
        RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong', 'device_name' => 'desktop'])
                ->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'desktop'])
            ->assertTooManyRequests();
        RateLimiter::clear($key);
    }

    public function test_client_endpoints_require_a_token_and_scope_decks_and_history(): void
    {
        $this->getJson('/api/decks')->assertUnauthorized();
        Role::create(['name' => 'player']);
        $player = User::factory()->create();
        $player->assignRole('player');
        $other = User::factory()->create();
        $active = Deck::create(['name' => 'Playable', 'category' => 'Cards', 'difficulty' => 'normal', 'created_by' => $player->id, 'is_active' => true]);
        $active->cards()->create(['pair_id' => 1, 'image_path' => 'game/card.png', 'label' => 'Ace']);
        Deck::create(['name' => 'Inactive', 'category' => 'Cards', 'difficulty' => 'normal', 'created_by' => $player->id, 'is_active' => false]);
        $player->gameSessions()->create(['deck_id' => $active->id, 'score' => 900, 'moves' => 10, 'duration_seconds' => 20, 'completed_at' => now()]);
        $other->gameSessions()->create(['deck_id' => $active->id, 'score' => 777, 'moves' => 11, 'duration_seconds' => 25, 'completed_at' => now()]);
        $token = $player->createToken('desktop')->plainTextToken;

        $this->withToken($token)->getJson('/api/decks')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Playable');
        $this->withToken($token)->getJson('/api/sessions')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.score', 900)->assertJsonMissing(['score' => 777]);
        $this->withToken($token)->getJson('/api/decks/'.$active->id.'/cards')->assertOk()->assertJsonFragment(['label' => 'Ace']);
        $this->withToken($token)->postJson('/api/sessions', ['deck_id' => $active->id, 'score' => 850, 'moves' => 15, 'duration_seconds' => 30, 'user_id' => $other->id])
            ->assertCreated()->assertJsonPath('session.user_id', $player->id);
    }
}
