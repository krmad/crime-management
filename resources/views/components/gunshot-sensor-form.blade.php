@props(['sensor' => null, 'action'])

@php
    $isRevoked = $sensor?->status === \App\Enums\GunshotSensorStatus::Revoked;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if ($sensor)
        @method('PATCH')
    @endif

    <div>
        <x-input-label for="name" :value="__('Name')" />
        <x-text-input id="name" name="name" type="text" maxlength="255" class="mt-1 block w-full" :value="old('name', $sensor?->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="area" :value="__('Area')" />
        <x-text-input id="area" name="area" type="text" maxlength="255" class="mt-1 block w-full" :value="old('area', $sensor?->area_key)" required />
        <x-input-error :messages="$errors->get('area')" class="mt-2" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="latitude" :value="__('Latitude')" />
            <x-text-input id="latitude" name="latitude" type="number" step="0.0000001" min="-90" max="90" class="mt-1 block w-full" :value="old('latitude', $sensor?->latitude ?? config('services.map.default_latitude'))" required />
            <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="longitude" :value="__('Longitude')" />
            <x-text-input id="longitude" name="longitude" type="number" step="0.0000001" min="-180" max="180" class="mt-1 block w-full" :value="old('longitude', $sensor?->longitude ?? config('services.map.default_longitude'))" required />
            <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
        </div>
    </div>

    @if ($sensor)
        <div>
            <x-input-label for="status" :value="__('Status')" />
            <x-select-input id="status" name="status" class="mt-1 block w-full" :disabled="$isRevoked">
                <option value="{{ \App\Enums\GunshotSensorStatus::Active->value }}" @selected(old('status', $sensor->status->value) === \App\Enums\GunshotSensorStatus::Active->value)>{{ __('Active') }}</option>
                <option value="{{ \App\Enums\GunshotSensorStatus::Disabled->value }}" @selected(old('status', $sensor->status->value) === \App\Enums\GunshotSensorStatus::Disabled->value)>{{ __('Disabled') }}</option>
                @if ($isRevoked)
                    <option value="{{ \App\Enums\GunshotSensorStatus::Revoked->value }}" selected>{{ __('Revoked') }}</option>
                @endif
            </x-select-input>
            <x-input-error :messages="$errors->get('status')" class="mt-2" />
            @if ($isRevoked)
                <p class="mt-2 text-xs text-muted">{{ __('Revoked sensors cannot be reactivated.') }}</p>
            @endif
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-4 border-t border-line pt-5">
        <x-primary-button>{{ $sensor ? __('Save changes') : __('Create sensor') }}</x-primary-button>
        <a href="{{ route('gunshot-sensors.index') }}" class="text-sm font-semibold text-muted hover:text-brand hover:underline">{{ __('Cancel') }}</a>
    </div>
</form>
