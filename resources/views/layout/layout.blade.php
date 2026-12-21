@props(['title' => 'Mantra'])

<!DOCTYPE html>
<html lang="en" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }} - Mantra</title>

        {{-- Applies the saved theme before the page is drawn, so there is no flash --}}
        <script>
            try {
                document.documentElement.dataset.theme =
                    localStorage.getItem('finance-theme') === 'light' ? 'light' : 'dark';
            } catch (e) {}
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body>
        <div class="min-h-screen bg-bg" x-data="{ nav: false }">
            {{-- Top bar, HP only --}}
            <header class="fixed inset-x-0 top-0 z-20 flex h-14 items-center gap-3 border-b border-border bg-surface px-4 md:hidden">
                <button type="button" @click="nav = true" aria-label="Open menu" class="rounded-md p-2 text-ink hover:bg-surface-raised">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <span class="font-display text-lg font-semibold text-ink">Mantra<span class="text-accent">.</span></span>
            </header>

            <div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-30 bg-black/50 md:hidden"></div>

            <x-sidebar />
            {{ $slot }}
        </div>

        <x-reminder-popup />
        <x-toast />
    </body>
</html>
