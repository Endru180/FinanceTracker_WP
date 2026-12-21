@inject('store', 'App\Services\FinanceStore')

@php
    $user = $store->profile();
    $items = [
        ['label' => 'Dashboard', 'icon' => 'dashboard.svg', 'route' => 'dashboard', 'match' => 'dashboard'],
        ['label' => 'Transactions', 'icon' => 'transactions.svg', 'route' => 'transactions.index', 'match' => 'transactions.*'],
        ['label' => 'Goals', 'icon' => 'goals.svg', 'route' => 'goals.index', 'match' => 'goals.*'],
        ['label' => 'About', 'icon' => 'about.svg', 'route' => 'about', 'match' => 'about'],
    ];
    $profileActive = request()->routeIs('profile');
    $profileClass = 'flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-left transition-colors hover:bg-surface-raised '
        .($profileActive ? 'bg-surface-raised' : '');
    $initial = mb_strtoupper(mb_substr($user['name'], 0, 1));
@endphp

<aside
    x-data="themeToggle"
    class="fixed left-0 top-0 z-40 flex h-screen w-60 -translate-x-full flex-col border-r border-border bg-surface transition-transform md:translate-x-0"
    :class="nav && '!translate-x-0'"
>
    <div class="px-6 py-6">
        <span class="font-display text-lg font-semibold text-ink">Mantra<span class="text-accent">.</span></span>
    </div>

    <nav class="flex-1 px-3">
        @foreach ($items as $item)
            @php $active = request()->routeIs($item['match']); @endphp
            <a
                href="{{ route($item['route']) }}"
                @if ($active)
                aria-current="page"
                @endif
                class="mb-1 flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition-colors {{ $active ? 'bg-surface-raised text-accent' : 'text-muted hover:bg-surface-raised hover:text-ink' }}"
            >
                <img
                    src="{{ Vite::asset('resources/icons/'.$item['icon']) }}"
                    alt=""
                    class="sidebar-icon h-5 w-5 shrink-0"
                >

                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="border-t border-border p-3">
        <button
            type="button"
            @click="toggle()"
            class="mb-1 flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium text-muted transition-colors hover:bg-surface-raised hover:text-ink"
        >
            <img
                :src="light
                    ? '{{ Vite::asset('resources/icons/moon.svg') }}'
                    : '{{ Vite::asset('resources/icons/sun.svg') }}'"
                alt=""
                class="h-5 w-5 shrink-0"
            >

            <span x-text="light ? 'Dark mode' : 'Light mode'"></span>

        </button>

        @if ($user['signed_in'])
            <a href="{{ route('profile') }}" class="{{ $profileClass }}" @if ($profileActive) aria-current="page" @endif>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-border font-display text-sm text-accent">{{ $initial }}</span>
                <span class="min-w-0">
                    <span class="block truncate text-sm {{ $profileActive ? 'text-accent' : 'text-ink' }}">{{ $user['name'] }}</span>
                    <span class="block truncate text-xs text-muted">{{ $user['email'] }}</span>
                </span>
            </a>
        @else
            <a href="{{ route('login') }}" class="flex w-full items-center justify-center rounded-md bg-accent px-3 py-2.5 text-sm font-medium text-bg transition-opacity hover:opacity-90">
                Login / Register
            </a>
        @endif
    </div>
</aside>
