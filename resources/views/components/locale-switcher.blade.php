@props(['id' => 'locale-switcher'])

@php
    $locales = (array) config('app.available_locales', []);
    $currentLocale = app()->getLocale();
@endphp

<form method="POST" action="{{ route('locale.update') }}" {{ $attributes->merge(['class' => 'relative inline-flex items-center']) }}>
    @csrf

    <label for="{{ $id }}" class="sr-only">{{ __('Language') }}</label>
    <span class="pointer-events-none absolute inset-y-0 start-2.5 flex items-center text-muted">
        <x-icon name="globe" class="h-3.5 w-3.5" />
    </span>
    <select id="{{ $id }}" name="locale" onchange="this.form.submit()" class="w-full rounded-lg border border-line bg-surface py-2 pe-7 ps-8 text-xs font-semibold text-ink shadow-sm transition hover:border-brand focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
        @foreach ($locales as $code => $name)
            <option value="{{ $code }}" @selected($currentLocale === $code)>{{ __($name) }}</option>
        @endforeach
    </select>
</form>
