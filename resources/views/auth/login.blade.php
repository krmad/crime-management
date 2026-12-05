<x-guest-layout>
    <div class="mb-7 flex items-start gap-3">
        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
            <x-icon name="shield" class="h-5 w-5" />
        </span>

        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand">{{ __('Secure internal system') }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink">{{ __('Log in') }}</h1>
            <p class="mt-1 text-sm leading-6 text-muted">{{ __('Access is limited to authorized personnel and scoped to your assigned role.') }}</p>
        </div>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-muted">
                <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-line text-brand accent-brand shadow-sm focus:ring-2 focus:ring-brand focus:ring-offset-2" name="remember">
                <span>{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="rounded text-sm font-medium text-brand underline underline-offset-4 hover:text-brand-dark focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <x-primary-button class="w-full py-3">
            {{ __('Log in') }}
        </x-primary-button>
    </form>
</x-guest-layout>
