@props(['active' => ''])

@php
    $links = [
        'hotspots' => ['prevention.hotspots', __('Hotspots'), 'location'],
        'trends' => ['prevention.trends', __('Trends'), 'chart'],
        'patrols' => ['prevention.patrols', __('Patrol Recommendations'), 'shield'],
    ];
@endphp

<nav class="flex flex-wrap gap-2" aria-label="{{ __('Crime Prevention') }}">
    @foreach ($links as $key => [$route, $label, $icon])
        <a href="{{ route($route) }}"
            @class([
                'inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold transition',
                'border-brand bg-brand-soft text-brand-ink dark:text-brand' => $active === $key,
                'border-line bg-surface text-muted hover:border-brand hover:text-brand' => $active !== $key,
            ])>
            <x-icon :name="$icon" class="h-4 w-4" />
            {{ $label }}
        </a>
    @endforeach
</nav>
