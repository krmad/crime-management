<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Edit threshold') }}</h2>
    </x-slot>

    <x-page-container>
        <div class="mx-auto max-w-3xl">
            <x-card :title="__('Threshold details')" :subtitle="__('Changes are written to the audit trail.')">
                <x-threshold-form :threshold="$threshold" :action="route('thresholds.update', $threshold)" />
            </x-card>
        </div>
    </x-page-container>
</x-app-layout>
