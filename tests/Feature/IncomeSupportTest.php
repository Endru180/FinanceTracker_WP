<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Goal;
use App\Models\User;
use App\Services\FinanceStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncomeSupportTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->startOfMonth()->addDays(10)->setTime(12, 0));
        $user = User::create([
            'username' => 'Income Tester',
            'email' => 'income@example.com',
            'password' => 'password123',
        ]);
        $this->actingAs($user);
        $this->account = Account::create([
            'user_id' => $user->id,
            'account_name' => 'Wallet',
            'account_type' => 'Cash',
            'balance' => 1000,
        ]);
        $user->categories()->create(['category_name' => 'Food', 'type' => 'Expense']);
        $user->categories()->create(['category_name' => 'Salary', 'type' => 'Income']);
    }

    private function transaction(string $category, int $amount, ?string $date = null): array
    {
        return [
            'name' => $category.' payment',
            'category' => $category,
            'amount' => $amount,
            'account_id' => $this->account->id,
            'date' => $date ?? now()->toDateString(),
        ];
    }

    public function test_income_is_separate_from_monthly_and_daily_expenses_and_budget_goals(): void
    {
        $store = app(FinanceStore::class);
        $store->addTransaction($this->transaction('Food', 100));
        $store->addTransaction($this->transaction('Salary', 200));
        $store->addTransaction($this->transaction('Salary', 300));
        $store->addTransaction($this->transaction('Salary', 900, now()->subMonth()->toDateString()));

        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('spentThisMonth', 100)
            ->assertViewHas('spentToday', 100)
            ->assertViewHas('incomeThisMonth', 500)
            ->assertViewHas('incomeByCategory', [['category' => 'Salary', 'total' => 500]])
            ->assertViewHas('topCategories', [['category' => 'Food', 'total' => 100]])
            ->assertViewHas('totalBalance', 2300)
            ->assertSee('Income this month')
            ->assertSee('+Rp 500');

        foreach ([[], ['view' => 'all']] as $query) {
            $this->get(route('goals.index', $query))->assertOk()
                ->assertViewHas('spentThisMonth', 100)
                ->assertViewHas('rows', fn ($rows) => array_column($rows, 'category') === ['Food']);
        }

        $summary = $store->advisorSummary();
        $this->assertEquals(100, $summary['monthly_expenses']);
        $this->assertEquals(500, $summary['monthly_income']);
    }

    public function test_income_cannot_be_saved_as_a_spending_goal(): void
    {
        $this->post(route('goals.category'), ['category' => 'Salary', 'amount' => 500])
            ->assertSessionHasErrors('category');
        $this->assertDatabaseCount('goals', 0);

        $this->post(route('goals.category'), ['category' => 'Food', 'amount' => 500])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('goals', 1);
    }

    public function test_goals_page_shows_all_expense_categories_including_those_without_transactions(): void
    {
        foreach (['Essentials', 'Hobbies', 'Travel'] as $name) {
            auth()->user()->categories()->create(['category_name' => $name, 'type' => 'Expense']);
        }
        app(FinanceStore::class)->addTransaction($this->transaction('Food', 100));

        foreach (['/goals', '/goals?view=all'] as $url) {
            $this->get($url)->assertOk()
                ->assertViewHas('rows', function ($rows) {
                    return array_column($rows, 'category') === ['Essentials', 'Food', 'Hobbies', 'Travel']
                        && array_column($rows, 'spent') === [0, 100, 0, 0];
                })
                ->assertSee('Overall Budget Goal')
                ->assertSee('Overall goal')
                ->assertDontSee('View detail')
                ->assertDontSee('Back to goals');
        }
    }

    public function test_income_never_triggers_spending_reminders_even_with_an_existing_goal(): void
    {
        foreach (['Salary', 'Food'] as $category) {
            // Include a legacy income goal to verify it cannot trigger reminders.
            Goal::create([
                'user_id' => $this->account->user_id,
                'category_id' => Category::where('category_name', $category)->value('id'),
                'amount' => 1000,
                'reminders' => ['half' => true],
            ]);
        }

        $this->from(route('transactions.index'))
            ->post(route('transactions.store'), $this->transaction('Salary', 600))
            ->assertRedirect(route('transactions.index'))
            ->assertSessionMissing('reminder');

        $this->from(route('transactions.index'))
            ->post(route('transactions.store'), $this->transaction('Food', 600))
            ->assertSessionHas('reminder', fn ($reminder) => $reminder['category'] === 'Food' && $reminder['percent'] === 50);
    }

    public function test_transaction_signs_and_balances_follow_category_changes_and_deletion(): void
    {
        $store = app(FinanceStore::class);
        $store->addTransaction($this->transaction('Salary', 500));
        $store->addTransaction($this->transaction('Food', 100));
        $this->assertEquals(1400, $this->account->currentBalance());

        $this->get(route('transactions.index'))->assertOk()
            ->assertSee('+Rp 500')
            ->assertSee('-Rp 100')
            ->assertSee('<optgroup label="Income">', false)
            ->assertSee('<optgroup label="Expense">', false);

        $incomeId = $this->account->transactions()->whereHas('category', fn ($q) => $q->where('type', 'Income'))->value('id');
        $this->post(route('transactions.update', $incomeId), $this->transaction('Food', 500))
            ->assertSessionHasNoErrors();
        $this->assertEquals(400, $this->account->currentBalance());
        $this->get(route('transactions.index'))->assertOk()->assertSee('-Rp 500')->assertDontSee('+Rp 500');

        $this->post(route('transactions.destroy', $incomeId))->assertSessionHasNoErrors();
        $this->assertEquals(900, $this->account->currentBalance());
    }
}
