@php
    $input = 'w-full rounded-md border border-border bg-bg px-3 py-2.5 text-sm text-ink placeholder:text-muted transition-colors focus:border-accent focus:outline-none';
    $label = 'mb-1.5 block text-sm font-medium text-muted';
@endphp

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Log in</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <main class="flex min-h-screen items-center justify-center px-4 py-10">
            <div class="w-full max-w-sm">
                <h1 class="mb-1 font-display text-3xl font-semibold text-ink">Welcome <span class="text-accent">back</span></h1>
                <p class="mb-6 text-sm text-muted">Log in to manage your money.</p>

                <section class="rounded-md border border-border bg-surface p-6">
                    @if ($errors->any())
                        <p role="alert" class="mb-5 rounded-md border border-danger px-3 py-2 text-sm text-danger">{{ $errors->first() }}</p>
                    @endif

                    <form method="POST" action="{{ route('auth.login') }}" class="space-y-5">
                        @csrf

                        <div>
                            <label for="login-email" class="{{ $label }}">Email</label>
                            <input
                                id="login-email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                placeholder="you@example.com"
                                autocomplete="email"
                                required
                                autofocus
                                class="{{ $input }}"
                            >
                        </div>

                        <div>
                            <label for="login-password" class="{{ $label }}">Password</label>
                            <input id="login-password" name="password" type="password" autocomplete="current-password" required class="{{ $input }}">
                            <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-muted">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 accent-accent"
                                    onchange="document.getElementById('login-password').type = this.checked ? 'text' : 'password'"
                                >
                                Show password
                            </label>
                        </div>

                        <button type="submit" class="w-full rounded-md bg-accent px-5 py-2.5 text-sm font-medium text-bg transition-opacity hover:opacity-90">Log in</button>
                    </form>

                    <div class="mt-5 border-t border-border pt-4 text-center">
                        <p class="text-sm text-muted">
                            Don't have an account?
                            <button
                                type="button"
                                @click="$dispatch('open-auth');"
                                class="font-medium text-accent hover:underline"
                            >
                                Create account
                            </button>
                        </p>
                    </div>
                </section>

                <a href="{{ route('dashboard') }}" class="mt-4 inline-block text-xs text-accent hover:underline">← Back to dashboard</a>
            </div>
        </main>
    </body>
</html>
