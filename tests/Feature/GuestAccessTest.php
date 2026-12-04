<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Goal;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    public function test_guests_cannot_change_any_data(): void
    {
        $routes = [
            ['POST', '/profile/name', ['name' => 'Hacker']],
            ['POST', '/accounts', ['name' => 'X', 'type' => 'Bank', 'balance' => 1]],
            ['POST', '/accounts/1', ['name' => 'X', 'type' => 'Bank', 'balance' => 1]],
            ['POST', '/accounts/1/delete', []],
            ['POST', '/categories', ['name' => 'Hack', 'type' => 'Expense']],
            ['POST', '/categories/delete', ['id' => 1]],
            ['POST', '/transactions', []],
            ['POST', '/transactions/1', []],
            ['POST', '/transactions/1/delete', []],
            ['POST', '/goals/overall', []],
            ['POST', '/goals/category', []],
        ];

        foreach ($routes as [$method, $uri, $data]) {
            $this->call($method, $uri, $data)->assertRedirect(route('login'));
        }

        $this->assertSame(0, Category::count());
        $this->assertSame(0, Account::count());
        $this->assertSame(0, Transaction::count());
        $this->assertSame(0, Goal::count());
    }

    public function test_signup_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/auth/signup', [])->assertSessionHasErrors();
        }

        $this->post('/auth/signup', [])->assertStatus(429);
    }
}
