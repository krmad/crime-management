<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-ink">{{ __('Tip submitted') }}</h1>
        <p class="mt-2 text-sm text-muted">{{ __('Keep this code to identify your submission.') }}</p>
    </div>

    <div class="rounded-xl border border-line bg-canvas p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Tracking code') }}</p>
        <p class="mt-2 break-all font-mono text-lg font-semibold text-brand">{{ $trackingToken }}</p>
    </div>

    <div class="mt-6">
        <a href="{{ route('tips.create') }}" class="text-sm font-semibold text-brand hover:underline">{{ __('Submit another tip') }}</a>
    </div>
</x-guest-layout>
