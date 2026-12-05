<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Create campaign') }}</h2>
    </x-slot>

    <x-page-container>
        <div class="mx-auto max-w-3xl">
            <x-card :title="__('Campaign details')" :subtitle="__('Record an area-level prevention activity.')">
                <x-campaign-form :action="route('campaigns.store')" />
            </x-card>
        </div>
    </x-page-container>
</x-app-layout>
