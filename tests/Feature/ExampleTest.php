<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_home_page_links_to_play_and_authentication(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('player.play'))
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertSee('Play as guest')
            ->assertSee('How to play')
            ->assertSee('Game modes');
    }

    public function test_signed_in_home_page_links_to_the_game_and_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee(route('player.play'))
            ->assertSee(route('dashboard'))
            ->assertDontSee('Play as guest');
    }

    public function test_missing_page_shows_a_link_back_home(): void
    {
        $this->get('/page-that-does-not-exist')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee(url('/'));
    }
}
