<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-theme-script />

        <title>{{ config('app.brand_name', 'Crime Management Operations') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="relative flex min-h-screen flex-col overflow-hidden bg-canvas">
            <div class="pointer-events-none absolute inset-0 hidden dark:block" aria-hidden="true">
                <div class="absolute -left-32 -top-32 h-96 w-96 rounded-full bg-brand-soft/80 blur-3xl dark:bg-brand/10"></div>
                <div class="absolute -bottom-40 -right-24 h-[28rem] w-[28rem] rounded-full bg-brand/10 blur-3xl dark:bg-brand/5"></div>
            </div>

            <header class="relative z-10 flex flex-wrap items-center justify-between gap-3 px-4 py-5 sm:px-6 lg:px-8">
                <a href="{{ route('dashboard') }}" class="inline-flex min-w-0 text-brand">
                    <x-application-logo class="h-9 w-auto sm:h-10" />
                </a>

                <div class="flex items-center gap-2">
                    <a href="{{ route('tips.create') }}" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-semibold text-muted transition hover:bg-canvas hover:text-brand">
                        <x-icon name="inbox" class="h-4 w-4" />
                        {{ __('Submit a tip') }}
                    </a>
                    <x-locale-switcher />
                    <x-theme-toggle />
                </div>
            </header>

            <main class="relative z-10 flex flex-1 items-center justify-center px-4 pb-8 sm:px-6">
                <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-6 shadow-card sm:p-8">
                    {{ $slot }}
                </div>
            </main>

            <footer class="relative z-10 px-4 pb-6 text-center text-xs text-muted">
                {{ __('Authorized personnel only') }}
            </footer>
        </div>
    </body>
</html>
