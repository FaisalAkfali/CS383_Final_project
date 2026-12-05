<?php

namespace Tests\Feature;

use App\Models\Deck;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_management_is_not_accessible_to_guests_or_players(): void
    {
        Role::create(['name' => 'player']);
        $player = User::factory()->create();
        $player->assignRole('player');

        $this->get(route('admin.decks.index'))->assertRedirect(route('login'));
        $this->actingAs($player)->get(route('admin.decks.index'))->assertForbidden();
        $this->actingAs($player)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_admin_delete_confirmations_reference_the_selected_records(): void
    {
        $admin = $this->admin();
        $player = User::factory()->create();
        $deck = $this->deck($admin);
        $card = $deck->cards()->create(['label' => 'Ace', 'pair_id' => 1, 'image_path' => 'game/card.png']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Delete this user?')
            ->assertSee('data-delete-action="'.route('admin.users.destroy', $player).'"', false)
            ->assertSee('role="dialog"', false);

        $this->actingAs($admin)->get(route('admin.decks.index'))
            ->assertOk()
            ->assertSee('Delete this deck?')
            ->assertSee('data-delete-action="'.route('admin.decks.destroy', $deck).'"', false)
            ->assertSee('role="dialog"', false);

        $this->actingAs($admin)->get(route('admin.decks.cards.index', $deck))
            ->assertOk()
            ->assertSee('Delete this card pair?')
            ->assertSee('data-delete-action="'.route('admin.decks.cards.destroy', [$deck, $card]).'"', false)
            ->assertSee('role="dialog"', false);
    }

    public function test_admin_can_create_update_and_delete_a_deck_without_history(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.decks.create'))->assertOk();
        $this->actingAs($admin)->post(route('admin.decks.store'), [
            'name' => 'Nature', 'category' => 'Learning', 'difficulty' => 'easy', 'is_active' => 1,
        ])->assertRedirect();
        $deck = Deck::where('name', 'Nature')->firstOrFail();
        $this->assertSame($admin->id, $deck->created_by);
        $this->actingAs($admin)->get(route('admin.decks.index'))->assertSee('Nature');
        $this->actingAs($admin)->put(route('admin.decks.update', $deck), [
            'name' => 'Animals', 'category' => 'Learning', 'difficulty' => 'hard',
        ])->assertRedirect(route('admin.decks.index'));
        $this->assertDatabaseHas('decks', ['id' => $deck->id, 'name' => 'Animals', 'is_active' => false]);
        $this->actingAs($admin)->delete(route('admin.decks.destroy', $deck))->assertRedirect(route('admin.decks.index'));
        $this->assertModelMissing($deck);
    }

    public function test_deck_with_saved_game_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $deck = $this->deck($admin);
        $session = GameSession::create([
            'user_id' => $admin->id, 'deck_id' => $deck->id,
            'score' => 100, 'moves' => 2, 'duration_seconds' => 15,
        ]);

        $this->actingAs($admin)->from(route('admin.decks.index'))
            ->delete(route('admin.decks.destroy', $deck))->assertSessionHasErrors('deck');

        $this->assertModelExists($deck);
        $this->assertModelExists($session);
    }

    public function test_admin_can_manage_cards_using_existing_and_uploaded_images(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $deck = $this->deck($admin);
        $existing = 'game/images/Cards/Hearts/Heart Ace Card.png';

        $this->actingAs($admin)->get(route('admin.decks.cards.create', $deck))->assertOk()->assertSee('Heart Ace Card.png');
        $this->actingAs($admin)->post(route('admin.decks.cards.store', $deck), [
            'label' => 'Heart', 'pair_id' => 1, 'image_path' => $existing,
        ])->assertRedirect(route('admin.decks.cards.index', $deck));
        $card = $deck->cards()->firstOrFail();
        $this->assertSame($existing, $card->image_path);

        $upload = UploadedFile::fake()->createWithContent('new.png', file_get_contents(public_path($existing)));
        $this->actingAs($admin)->put(route('admin.decks.cards.update', [$deck, $card]), [
            'label' => 'Uploaded', 'pair_id' => 1, 'image' => $upload,
        ])->assertRedirect(route('admin.decks.cards.index', $deck));
        $card->refresh();
        $this->assertStringStartsWith('storage/cards/', $card->image_path);
        Storage::disk('public')->assertExists(substr($card->image_path, strlen('storage/')));
        $this->actingAs($admin)->delete(route('admin.decks.cards.destroy', [$deck, $card]))->assertRedirect();
        $this->assertModelMissing($card);
    }

    public function test_card_validation_and_nested_deck_scope_are_enforced(): void
    {
        $admin = $this->admin();
        $deck = $this->deck($admin);
        $other = $this->deck($admin);
        $card = $deck->cards()->create(['label' => 'Ace', 'pair_id' => 1, 'image_path' => 'game/images/Cards/Hearts/Heart Ace Card.png']);

        $this->actingAs($admin)->post(route('admin.decks.cards.store', $deck), [
            'label' => 'Duplicate', 'pair_id' => 1, 'image_path' => '../../.env',
        ])->assertSessionHasErrors(['pair_id', 'image_path']);
        $this->actingAs($admin)->delete(route('admin.decks.cards.destroy', [$other, $card]))->assertNotFound();
        $this->assertModelExists($card);
    }

    public function test_admin_can_manage_users_without_deleting_their_own_account(): void
    {
        $admin = $this->admin();
        Role::create(['name' => 'player']);

        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Player', 'email' => 'new@example.test', 'role' => 'player',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
        ])->assertRedirect(route('admin.users.index'));
        $player = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertTrue($player->hasRole('player'));
        $this->actingAs($admin)->put(route('admin.users.update', $player), [
            'name' => 'Renamed', 'email' => $player->email, 'role' => 'player',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', ['id' => $player->id, 'name' => 'Renamed']);
        $this->actingAs($admin)->delete(route('admin.users.destroy', $player))->assertRedirect();
        $this->assertModelMissing($player);
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');
        $this->assertModelExists($admin);
    }

    private function admin(): User
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function deck(User $owner): Deck
    {
        return Deck::create([
            'name' => 'Test deck', 'category' => 'Standard', 'difficulty' => 'normal',
            'created_by' => $owner->id, 'is_active' => true,
        ]);
    }
}
