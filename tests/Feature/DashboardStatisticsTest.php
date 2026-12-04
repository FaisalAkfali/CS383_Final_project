<?php

namespace Tests\Feature;

use App\Models\Deck;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_system_totals_and_player_sees_only_own_game_statistics(): void
    {
        $this->travelTo(now()->setDate(2026, 1, 7)->setTime(12, 0));
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'player']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $player = User::factory()->create();
        $player->assignRole('player');
        $other = User::factory()->create();
        $other->assignRole('player');
        $deck = Deck::create([
            'name' => 'Deck', 'category' => 'Standard', 'difficulty' => 'normal',
            'created_by' => $admin->id, 'is_active' => true,
        ]);
        foreach ([
            [$player, 100, now()->subDay()],
            [$player, 300, now()],
            [$other, 900, now()],
        ] as [$user, $score, $completedAt]) {
            GameSession::create([
                'user_id' => $user->id, 'deck_id' => $deck->id, 'score' => $score,
                'moves' => 3, 'duration_seconds' => 30, 'completed_at' => $completedAt,
            ]);
        }

        $this->actingAs($player)->get(route('player.dashboard'))
            ->assertOk()
            ->assertViewHas('gamesPlayed', 2)
            ->assertViewHas('averageScore', 200.0)
            ->assertViewHas('bestScore', 300)
            ->assertViewHas('dailyValues', [0, 0, 0, 0, 0, 1, 1]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('userCount', 3)
            ->assertViewHas('activeDeckCount', 1)
            ->assertViewHas('gamesPlayed', 3)
            ->assertViewHas('averageScore', 433.3)
            ->assertViewHas('dailyValues', [0, 0, 0, 0, 0, 1, 2]);
    }

    public function test_player_with_no_games_sees_empty_statistics(): void
    {
        Role::create(['name' => 'player']);
        $player = User::factory()->create();
        $player->assignRole('player');

        $this->actingAs($player)->get(route('player.dashboard'))
            ->assertOk()
            ->assertViewHas('gamesPlayed', 0)
            ->assertViewHas('averageScore', 0.0)
            ->assertViewHas('dailyValues', [0, 0, 0, 0, 0, 0, 0]);
    }
}
