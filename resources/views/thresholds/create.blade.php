<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Create threshold') }}</h2>
    </x-slot>

    <x-page-container>
        <div class="mx-auto max-w-3xl">
            <x-card :title="__('Threshold details')" :subtitle="__('All matching areas use the same normalized area key as cases.')">
                <x-threshold-form :action="route('thresholds.store')" />
            </x-card>
        </div>
    </x-page-container>
</x-app-layout>
