<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Edit sensor') }}</h2>
    </x-slot>

    <x-page-container>
        <div class="mx-auto max-w-3xl">
            <x-card :title="$sensor->name" :subtitle="__('Update the sensor location or disable it. Revoked sensors stay revoked.')">
                <x-gunshot-sensor-form :sensor="$sensor" :action="route('gunshot-sensors.update', $sensor)" />
            </x-card>
        </div>
    </x-page-container>
</x-app-layout>
