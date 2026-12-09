<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Create sensor') }}</h2>
    </x-slot>

    <x-page-container>
        <div class="mx-auto max-w-3xl">
            <x-card :title="__('Sensor details')" :subtitle="__('A new API key is generated automatically and shown once after creation.')">
                <x-gunshot-sensor-form :action="route('gunshot-sensors.store')" />
            </x-card>
        </div>
    </x-page-container>
</x-app-layout>
