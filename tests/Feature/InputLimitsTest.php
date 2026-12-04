<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InputLimitsTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    private function signIn(): User
    {
        $user = User::create(['username' => 'Tester', 'email' => 'tester@example.com', 'password' => 'password123']);
        $this->actingAs($user);

        return $user;
    }

    public function test_signup_rejects_values_longer_than_the_database_columns(): void
    {
        $this->post('/auth/signup', [
            'name' => str_repeat('a', 51),
            'email' => str_repeat('a', 92).'@test.com',
            'password' => 'password123',
        ])->assertSessionHasErrors(['name', 'email']);

        $this->assertSame(0, User::count());
    }

    public function test_signup_accepts_values_exactly_at_the_limit(): void
    {
        $this->post('/auth/signup', [
            'name' => str_repeat('a', 50),
            'email' => str_repeat('a', 91).'@test.com',
            'password' => 'password123',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, User::count());
    }

    public function test_profile_name_is_limited_to_50_characters(): void
    {
        $this->signIn();
        $this->post('/profile/name', ['name' => str_repeat('a', 51)])->assertSessionHasErrors('name');
    }

    public function test_account_balance_cannot_overflow_the_column(): void
    {
        $user = $this->signIn();

        $this->post('/accounts', ['name' => 'Big', 'type' => 'Bank', 'balance' => 10000000000])
            ->assertSessionHasErrors('balance');
        $this->assertSame(0, Account::where('user_id', $user->id)->count());

        $this->post('/accounts', ['name' => 'Max', 'type' => 'Bank', 'balance' => 9999999999])
            ->assertSessionHasNoErrors();
    }

    public function test_goal_amount_cannot_overflow_an_integer_column(): void
    {
        $this->signIn();
        $this->post('/goals/overall', ['amount' => 2147483648])->assertSessionHasErrors('amount');
        $this->post('/goals/overall', ['amount' => 2147483647])->assertSessionHasNoErrors();
    }
}