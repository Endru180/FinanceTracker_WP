@php
    $pillars = [
        ['M', 'Money', 'Recording income and expenses'],
        ['A', 'Analytics', 'Insights and analysis of financial habits'],
        ['N', 'Navigation', 'Guidance for managing finances and goals'],
        ['T', 'Tracking', 'Monitoring transactions and budgets'],
        ['R', 'Resources', 'Managing balances, savings, and fund allocation'],
        ['A', 'Allocation', 'Planning how to divide money according to your needs'],
    ];
    $members = ['Andrew Frederick Iskandar', 'Jason Nicholas Rahardjo', 'Bryan Vincent', 'Nataniel Valen Andriko'];
@endphp

<x-layout title="About">
    <main class="px-4 pt-20 pb-10 md:ml-60 md:px-10 md:pt-10">
        <h1 class="mb-2 font-display text-2xl font-semibold text-ink">About Mantra<span class="text-accent">.</span></h1>
        <p class="mb-10 max-w-2xl text-sm text-muted">
            Mantra is a personal finance tracker with an AI advisor. Record your income and
            expenses, keep an eye on your budget, and ask the advisor for suggestions on managing your money.
        </p>

        <h2 class="mb-3 text-sm font-medium text-accent">What does Mantra stand for?</h2>

        <div class="mb-10 grid max-w-3xl gap-3 sm:grid-cols-2">
            @foreach ($pillars as [$letter, $name, $desc])
                <div class="flex items-start gap-4 rounded-md border border-border bg-surface p-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-accent font-display text-lg font-semibold text-bg">{{ $letter }}</span>
                    <div>
                        <p class="font-display text-base font-medium text-ink">{{ $name }}</p>
                        <p class="text-sm text-muted">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <h2 class="mb-3 text-sm font-medium text-accent">Team</h2>

        <ul class="max-w-3xl border-t border-border">
            @foreach ($members as $member)
                <li class="border-b border-border py-3 text-sm text-ink">{{ $member }}</li>
            @endforeach
        </ul>
    </main>
</x-layout>
