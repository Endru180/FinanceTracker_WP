<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Goal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinanceStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    private function user(string $name): User
    {
        return User::create(['username' => $name, 'email' => $name.'@example.com', 'password' => 'password123']);
    }

    private function account(User $user): Account
    {
        return $user->accounts()->create(['account_name' => 'Wallet', 'account_type' => 'Cash', 'balance' => 1000]);
    }

    public function test_category_lists_and_pages_only_show_the_current_users_categories(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');
        $alice->categories()->create(['category_name' => 'Private lunch', 'type' => 'Expense']);
        $bob->categories()->create(['category_name' => 'Secret salary', 'type' => 'Income']);

        $this->actingAs($alice);
        $store = app(FinanceStore::class);
        $this->assertSame(['Private lunch'], $store->categories());
        $this->assertSame(['Expense' => ['Private lunch']], $store->categoryGroups());

        foreach (['/profile', '/transactions', '/goals?view=all'] as $url) {
            $this->get($url)->assertOk()->assertSee('Private lunch')->assertDontSee('Secret salary');
        }

        $this->actingAs($bob);
        $this->assertSame(['Secret salary'], $store->categories());
        $this->assertSame([], $store->categories('Expense'));
    }

    public function test_names_are_unique_per_user_and_can_be_reused_by_other_users(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');
        $this->actingAs($alice)->post('/categories', ['name' => ' Food ', 'type' => 'Expense'])
            ->assertSessionHasNoErrors();
        $this->post('/categories', ['name' => 'food', 'type' => 'Income'])->assertSessionHasErrors('error');
        $this->assertSame(1, $alice->categories()->count());

        $this->actingAs($bob)->post('/categories', ['name' => 'Food', 'type' => 'Income'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Income', $bob->categories()->first()->type);
        $this->assertNotSame($alice->categories()->first()->id, $bob->categories()->first()->id);
    }

    public function test_matching_names_and_types_reuse_the_category_without_sharing_financial_data(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');
        $this->actingAs($alice)->post('/categories', ['name' => 'Food', 'type' => 'Expense'])
            ->assertSessionHasNoErrors();
        $category = $alice->categories()->first();
        $account = $this->account($alice);
        Transaction::create([
            'account_id' => $account->id, 'category_id' => $category->id,
            'transaction_amount' => 100, 'transaction_date' => now(),
        ]);
        Goal::create(['user_id' => $alice->id, 'category_id' => $category->id, 'amount' => 500]);

        $this->actingAs($bob)->post('/categories', ['name' => ' food ', 'type' => 'Expense'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('category_user', 2);
        $this->assertSame($category->id, $bob->categories()->first()->id);
        $this->assertSame([], app(FinanceStore::class)->transactions());
        $this->assertSame(0, app(FinanceStore::class)->categoryGoal('Food')['amount']);
        $this->post('/categories', ['name' => 'FOOD', 'type' => 'Expense'])->assertSessionHasErrors('error');
        $this->assertDatabaseCount('category_user', 2);
    }

    public function test_a_category_without_memberships_can_be_reused(): void
    {
        $category = Category::create(['category_name' => 'Travel', 'type' => 'Expense']);
        $user = $this->user('alice');
        $this->actingAs($user)->post('/categories', ['name' => 'travel', 'type' => 'Expense'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('categories', 1);
        $this->assertSame($category->id, $user->categories()->first()->id);
    }

    public function test_another_users_category_cannot_be_used_in_transactions_or_goals_or_deleted(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');
        $private = $bob->categories()->create(['category_name' => 'Private', 'type' => 'Expense']);
        $account = $this->account($alice);
        $this->actingAs($alice);
        $this->post('/transactions', [
            'category' => 'Private', 'amount' => 100, 'account_id' => $account->id, 'date' => now()->toDateString(),
        ])->assertSessionHasErrors('category');
        $this->post('/goals/category', ['category' => 'Private', 'amount' => 500])
            ->assertSessionHasErrors('category');
        $this->post('/categories/delete', ['name' => 'Private'])->assertSessionHasErrors('error');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('goals', 0);
        $this->assertTrue($bob->categories()->whereKey($private->id)->exists());
    }

    public function test_transaction_and_goal_names_resolve_to_the_current_users_category(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');
        $aliceCategory = $alice->categories()->create(['category_name' => 'Food', 'type' => 'Income']);
        $bobCategory = $bob->categories()->create(['category_name' => 'Food', 'type' => 'Expense']);
        $account = $this->account($bob);

        $this->actingAs($bob)->post('/transactions', [
            'category' => 'Food', 'amount' => 100, 'account_id' => $account->id, 'date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->post('/goals/category', ['category' => 'Food', 'amount' => 500])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', ['account_id' => $account->id, 'category_id' => $bobCategory->id]);
        $this->assertDatabaseHas('goals', ['user_id' => $bob->id, 'category_id' => $bobCategory->id]);
        $this->assertDatabaseMissing('transactions', ['category_id' => $aliceCategory->id]);
        $this->assertEquals(900, $account->currentBalance());
    }

    public function test_shared_categories_can_be_detached_without_changing_another_users_data(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');
        $shared = $alice->categories()->create(['category_name' => 'Shared', 'type' => 'Expense']);
        $alice->categories()->create(['category_name' => 'Other', 'type' => 'Expense']);
        $bob->categories()->attach($shared);
        $transaction = Transaction::create([
            'account_id' => $this->account($bob)->id, 'category_id' => $shared->id,
            'transaction_amount' => 100, 'transaction_date' => now(),
        ]);
        foreach ([$alice, $bob] as $user) {
            Goal::create(['user_id' => $user->id, 'category_id' => $shared->id, 'amount' => 500]);
        }

        $this->actingAs($alice);
        $this->assertSame(0, app(FinanceStore::class)->categoryCount('Shared'));
        $this->post('/categories/delete', ['name' => 'Shared'])->assertSessionHasNoErrors();
        $this->assertFalse($alice->categories()->whereKey($shared->id)->exists());
        $this->assertTrue($bob->categories()->whereKey($shared->id)->exists());
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
        $this->assertDatabaseHas('goals', ['user_id' => $bob->id, 'category_id' => $shared->id]);
        $this->assertDatabaseMissing('goals', ['user_id' => $alice->id, 'category_id' => $shared->id]);
    }

    public function test_deletion_checks_only_the_users_categories_and_transactions(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');
        $food = $alice->categories()->create(['category_name' => 'Food', 'type' => 'Expense']);
        $bob->categories()->create(['category_name' => 'Other', 'type' => 'Expense']);
        $this->actingAs($alice)->post('/categories/delete', ['name' => 'Food'])->assertSessionHasErrors('error');
        $alice->categories()->create(['category_name' => 'Travel', 'type' => 'Expense']);
        Transaction::create([
            'account_id' => $this->account($alice)->id, 'category_id' => $food->id,
            'transaction_amount' => 100, 'transaction_date' => now(),
        ]);
        $this->post('/categories/delete', ['name' => 'Food'])->assertSessionHasErrors('error');
        $this->assertTrue($alice->categories()->whereKey($food->id)->exists());
    }

    public function test_guests_cannot_see_category_lists(): void
    {
        $this->user('alice')->categories()->create(['category_name' => 'Secret', 'type' => 'Expense']);
        $this->assertSame([], app(FinanceStore::class)->categories());
        $this->get('/transactions')->assertOk()->assertDontSee('Secret');
        $this->get('/goals?view=all')->assertOk()->assertDontSee('Secret');
    }

    public function test_pivot_migration_leaves_existing_transactions_and_goals_intact(): void
    {
        $alice = $this->user('alice');
        $bob = $this->user('bob');
        $this->user('unrelated');
        $shared = Category::create(['category_name' => 'Legacy shared', 'type' => 'Expense']);
        $goalOnly = Category::create(['category_name' => 'Legacy goal', 'type' => 'Expense']);
        Category::create(['category_name' => 'Unused', 'type' => 'Expense']);
        foreach ([$alice, $bob] as $user) {
            Transaction::create([
                'account_id' => $this->account($user)->id, 'category_id' => $shared->id,
                'transaction_amount' => 100, 'transaction_date' => now(),
            ]);
        }
        Goal::create(['user_id' => $alice->id, 'category_id' => $shared->id, 'amount' => 500]);
        Goal::create(['user_id' => $alice->id, 'category_id' => $goalOnly->id, 'amount' => 500]);
        Goal::create(['user_id' => $alice->id, 'category_id' => null, 'amount' => 1000]);

        $migration = require database_path('migrations/2026_12_04_000000_create_category_user_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame(0, DB::table('category_user')->count());
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseCount('goals', 3);
        $this->assertDatabaseCount('categories', 3);
    }
}
