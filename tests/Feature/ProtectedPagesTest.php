<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProtectedPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    public function test_guests_are_redirected_to_login_from_every_app_page(): void
    {
        foreach (['/', '/transactions', '/goals', '/profile', '/advisor/history'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_public_pages_stay_open_to_guests(): void
    {
        $this->withoutVite();

        foreach (['/login', '/register', '/about'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_logged_in_users_can_open_the_app_pages(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();

        foreach (['/', '/transactions', '/goals', '/profile'] as $uri) {
            $this->actingAs($user)->get($uri)->assertOk();
        }
    }

    public function test_logged_in_users_are_sent_away_from_login_and_register(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect();
        $this->actingAs($user)->get('/register')->assertRedirect();
    }

    public function test_logout_returns_to_login_and_closes_the_app(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/auth/logout')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get('/')->assertRedirect(route('login'));
    }
}