<?php

namespace Tests\Feature;

use App\Models\Deck;
use App\Models\User;
use Database\Seeders\GameDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GamePlayTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_can_reach_a_playable_deck_from_the_dashboard(): void
    {
        Role::create(['name' => 'player']);
        $player = User::factory()->create();
        $player->assignRole('player');

        Deck::create([
            'name' => 'Inactive',
            'category' => 'Standard',
            'difficulty' => 'normal',
            'created_by' => $player->id,
            'is_active' => false,
        ]);
        $deck = Deck::create([
            'name' => 'Available',
            'category' => 'Standard',
            'difficulty' => 'normal',
            'created_by' => $player->id,
            'is_active' => true,
        ]);
        $deck->cards()->create(['pair_id' => 1, 'image_path' => 'game/card.png', 'label' => 'Ace']);

        $this->actingAs($player)->get(route('player.dashboard'))
            ->assertOk()
            ->assertSee(route('player.play'));

        $this->actingAs($player)->get(route('player.play'))
            ->assertOk()
            ->assertViewHas('deckId', $deck->id)
            ->assertSee('Classic');

        $this->actingAs($player)->getJson(route('play.data', $deck->id))
            ->assertOk()
            ->assertJsonFragment(['pair_id' => 1, 'label' => 'Ace']);
    }

    public function test_game_page_handles_missing_playable_decks(): void
    {
        Role::create(['name' => 'player']);
        $player = User::factory()->create();
        $player->assignRole('player');

        $this->actingAs($player)->get(route('player.play'))
            ->assertOk()
            ->assertViewHas('deckId', null);
    }

    public function test_guests_can_play_but_cannot_save_a_game(): void
    {
        $owner = User::factory()->create();
        $deck = Deck::create([
            'name' => 'Available',
            'category' => 'Standard',
            'difficulty' => 'normal',
            'created_by' => $owner->id,
            'is_active' => true,
        ]);
        $deck->cards()->create(['pair_id' => 1, 'image_path' => 'game/card.png', 'label' => 'Ace']);

        $this->get(route('player.play'))
            ->assertOk()
            ->assertSee('Guest')
            ->assertDontSee('SAVE SCORE');
        $this->getJson(route('play.data', $deck->id))->assertOk();
        $this->postJson(route('play.save'), [
            'deck_id' => $deck->id,
            'score' => 100,
            'moves' => 1,
            'duration_seconds' => 10,
        ])->assertUnauthorized();

        $this->assertDatabaseCount('game_sessions', 0);
    }

    public function test_inactive_deck_cards_are_not_available_to_guests(): void
    {
        $owner = User::factory()->create();
        $deck = Deck::create([
            'name' => 'Inactive',
            'category' => 'Standard',
            'difficulty' => 'normal',
            'created_by' => $owner->id,
            'is_active' => false,
        ]);

        $this->getJson(route('play.data', $deck->id))->assertNotFound();
    }

    public function test_unassigned_accounts_cannot_save_scores_or_access_player_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('player.dashboard'))->assertForbidden();
        $this->actingAs($user)->postJson(route('play.save'), [])->assertForbidden();
        $this->assertDatabaseCount('game_sessions', 0);
    }

    public function test_players_can_save_valid_scores_but_not_invalid_scores(): void
    {
        Role::create(['name' => 'player']);
        $player = User::factory()->create();
        $player->assignRole('player');
        $deck = Deck::create([
            'name' => 'Available',
            'category' => 'Standard',
            'difficulty' => 'normal',
            'created_by' => $player->id,
            'is_active' => true,
        ]);

        $this->actingAs($player)->postJson(route('play.save'), [
            'deck_id' => $deck->id,
            'score' => 'invalid',
            'moves' => 1,
            'duration_seconds' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('score');
        $this->assertDatabaseCount('game_sessions', 0);

        $this->actingAs($player)->postJson(route('play.save'), [
            'deck_id' => $deck->id,
            'score' => 100,
            'moves' => 1,
            'duration_seconds' => 10,
        ])->assertCreated();
        $this->assertDatabaseHas('game_sessions', [
            'user_id' => $player->id,
            'deck_id' => $deck->id,
            'score' => 100,
        ]);
    }

    public function test_role_seeder_converts_instructors_without_changing_their_accounts(): void
    {
        $instructorRole = Role::create(['name' => 'instructor']);
        $instructor = User::factory()->create();
        $instructor->assignRole($instructorRole);

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->assertModelExists($instructor);
        $this->assertTrue($instructor->fresh()->hasRole('player'));
        $this->assertFalse($instructor->fresh()->hasRole('instructor'));
        $this->assertDatabaseMissing('roles', ['name' => 'instructor']);
    }

    public function test_classic_deck_seeder_is_repeatable(): void
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->seed(GameDataSeeder::class);
        $this->seed(GameDataSeeder::class);

        $deck = Deck::where('name', 'Classic Playing Cards')->sole();
        $this->assertSame($admin->id, $deck->created_by);
        $this->assertCount(12, $deck->cards);
        $this->assertCount(12, $deck->cards->pluck('pair_id')->unique());
        foreach ($deck->cards as $card) {
            $this->assertFileExists(public_path($card->image_path));
        }
    }
}
