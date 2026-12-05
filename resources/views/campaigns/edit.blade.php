<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Edit campaign') }}</h2>
    </x-slot>

    <x-page-container>
        <div class="mx-auto max-w-3xl">
            <x-card :title="__('Campaign details')" :subtitle="__('Update the planned activity.')">
                <x-campaign-form :campaign="$campaign" :action="route('campaigns.update', $campaign)" />
            </x-card>
        </div>
    </x-page-container>
</x-app-layout>
