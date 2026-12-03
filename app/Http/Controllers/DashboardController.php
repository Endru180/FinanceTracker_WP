<?php

namespace App\Http\Controllers;

use App\Services\FinanceStore;

class DashboardController extends Controller
{
    private const TOP_LIMIT = 3;

    public function index(FinanceStore $store)
    {
        $all = $store->transactions();
        $month = $store->monthTransactions();
        $today = $store->todayTransactions();
        $expenses = FinanceStore::ofType($month, 'Expense');
        $income = FinanceStore::ofType($month, 'Income');
        $todayExpenses = FinanceStore::ofType($today, 'Expense');

        $topCategories = $this->topCategories($expenses);

        return view('dashboard', [
            'user' => $store->profile(),
            'accounts' => $store->accounts(),
            'totalBalance' => $store->totalBalance(),
            'transactions' => $all,
            'spentThisMonth' => FinanceStore::sum($expenses),
            'incomeThisMonth' => FinanceStore::sum($income),
            'incomeByCategory' => FinanceStore::totalsByCategory($income),
            'latestThree' => array_slice($expenses, 0, self::TOP_LIMIT),
            'topCategories' => $topCategories,
            'latestByCategory' => $this->latestByCategory($all, $topCategories),
            'spentToday' => FinanceStore::sum($todayExpenses),
            'topToday' => $this->topCategories($todayExpenses),
        ]);
    }

    private function topCategories(array $transactions): array
    {
        return array_slice(FinanceStore::totalsByCategory($transactions), 0, self::TOP_LIMIT);
    }

    // The 3 latest transactions of each top category (for the popup)
    private function latestByCategory(array $transactions, array $topCategories): array
    {
        $latest = [];

        foreach ($topCategories as $top) {
            $name = $top['category'];

            $inCategory = array_filter($transactions, fn (array $t) => $t['category'] === $name);

            $latest[$name] = array_slice(array_values($inCategory), 0, self::TOP_LIMIT);
        }

        return $latest;
    }
}
