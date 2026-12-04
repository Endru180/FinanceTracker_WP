<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    private function createUser(): User
    {
        return User::create([
            'username' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);
    }

    public function test_guests_can_browse_the_dashboard_without_seeing_another_users_data(): void
    {
        $user = $this->createUser();
        Account::create([
            'user_id' => $user->id,
            'account_name' => 'Private savings',
            'account_type' => 'Bank',
            'balance' => 100000,
        ]);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Login / Register')
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('Private savings')
            ->assertDontSee('user@example.com')
            ->assertDontSee('open-auth')
            ->assertDontSee('Demo only');
        $this->get(route('login'))->assertOk()->assertSee(route('register'));
        $this->get(route('register'))->assertOk()->assertSee(route('login'));
    }

    public function test_login_redirects_to_the_dashboard_and_shows_the_profile_link(): void
    {
        $user = $this->createUser();

        $this->post(route('auth.login'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk()
            ->assertSee($user->email)
            ->assertSee('href="'.route('profile').'"', false)
            ->assertDontSee('Login / Register')
            ->assertDontSee('Sign in to chat');
    }

    public function test_registration_redirects_to_the_dashboard(): void
    {
        $this->post(route('auth.signup'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
        $this->assertSame(
            ['Essentials', 'Food', 'Hobbies'],
            auth()->user()->categories()->orderBy('category_name')->pluck('category_name')->all()
        );
        $this->assertSame(3, auth()->user()->categories()->where('type', 'Expense')->count());
    }

    public function test_registration_reuses_default_expense_categories_and_keeps_other_categories_private(): void
    {
        $existing = $this->createUser();
        $food = $existing->categories()->create(['category_name' => 'food', 'type' => 'Expense']);
        $existing->categories()->create(['category_name' => 'Hobbies', 'type' => 'Income']);
        $existing->categories()->create(['category_name' => 'Private', 'type' => 'Expense']);

        $this->post(route('auth.signup'), [
            'name' => 'New User', 'email' => 'new@example.com', 'password' => 'password123',
        ])->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();

        $user = auth()->user();
        $this->assertSame(3, $user->categories()->count());
        $this->assertTrue($user->categories()->whereKey($food->id)->exists());
        $this->assertSame(3, $user->categories()->where('type', 'Expense')->count());
        $this->assertFalse($user->categories()->where('category_name', 'Private')->exists());
        $this->assertSame(1, Category::whereRaw('LOWER(category_name) = ?', ['food'])->count());

        $this->post(route('categories.destroy'), ['name' => 'Hobbies'])->assertSessionHasNoErrors();
        $this->post(route('categories.destroy'), ['name' => 'Essentials'])->assertSessionHasNoErrors();
        $this->post(route('categories.destroy'), ['name' => 'food'])->assertSessionHasErrors('error');
        $this->assertTrue($existing->categories()->whereKey($food->id)->exists());
    }

    public function test_guest_profile_visits_use_the_login_page(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_logout_returns_to_the_guest_dashboard(): void
    {
        $this->actingAs($this->createUser())
            ->post(route('auth.logout'))->assertRedirect(route('dashboard'));

        $this->assertGuest();
        $this->get(route('dashboard'))->assertOk()->assertSee('Login / Register');
    }
}
