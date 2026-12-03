
@php
    $input = 'w-full rounded-md border border-border bg-bg px-3 py-2.5 text-sm text-ink placeholder:text-muted transition-colors focus:border-accent focus:outline-none';
    $label = 'mb-1.5 block text-sm font-medium text-muted';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            <h1 class="mb-1 font-display text-3xl font-semibold text-ink">
                Create <span class="text-accent">account</span>
            </h1>
            <p class="mb-6 text-sm text-muted">Start managing your money.</p>

            <section class="rounded-md border border-border bg-surface p-6">
                @if ($errors->any())
                    <p role="alert" class="mb-5 rounded-md border border-danger px-3 py-2 text-sm text-danger">
                        {{ $errors->first() }}
                    </p>
                @endif

                <form method="POST" action="{{ route('auth.signup') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="signup-name" class="{{ $label }}">Name</label>
                        <input id="signup-name" name="name" type="text"
                               value="{{ old('name') }}"
                               placeholder="Your name" autocomplete="name"
                               maxlength="60" required autofocus
                               class="{{ $input }}">
                    </div>

                    <div>
                        <label for="signup-email" class="{{ $label }}">Email</label>
                        <input id="signup-email" name="email" type="email"
                               value="{{ old('email') }}"
                               placeholder="you@example.com" autocomplete="email"
                               required class="{{ $input }}">
                    </div>

                    <div>
                        <label for="signup-password" class="{{ $label }}">Password</label>
                        <input id="signup-password" name="password" type="password"
                               minlength="8" autocomplete="new-password"
                               required class="{{ $input }}">
                        <p class="mt-2 text-xs text-muted">At least 8 characters.</p>
                    </div>

                    <button type="submit"
                            class="w-full rounded-md bg-accent px-5 py-2.5 text-sm font-medium text-bg transition-opacity hover:opacity-90">
                        Create account
                    </button>
                </form>

                <div class="mt-5 border-t border-border pt-4 text-center">
                    <p class="text-sm text-muted">
                        Already have an account?
                        <a href="{{ route('login') }}" class="font-medium text-accent hover:underline">
                            Log in
                        </a>
                    </p>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
