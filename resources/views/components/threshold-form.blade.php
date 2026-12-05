@props(['threshold' => null, 'action'])

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if ($threshold)
        @method('PATCH')
    @endif

    <div>
        <x-input-label for="area" :value="__('Area')" />
        <x-text-input id="area" name="area" type="text" maxlength="255" class="mt-1 block w-full" :value="old('area', $threshold?->area_key)" required />
        <x-input-error :messages="$errors->get('area')" class="mt-2" />
    </div>

    <div class="grid gap-6 sm:grid-cols-3">
        <div>
            <x-input-label for="window_minutes" :value="__('Window minutes')" />
            <x-text-input id="window_minutes" name="window_minutes" type="number" min="5" max="10080" class="mt-1 block w-full" :value="old('window_minutes', $threshold?->window_minutes ?? config('prevention.threshold_window_minutes'))" required />
            <x-input-error :messages="$errors->get('window_minutes')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="incident_count" :value="__('Incident count')" />
            <x-text-input id="incident_count" name="incident_count" type="number" min="1" max="10000" class="mt-1 block w-full" :value="old('incident_count', $threshold?->incident_count ?? config('prevention.threshold_incident_count'))" required />
            <x-input-error :messages="$errors->get('incident_count')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="cooldown_minutes" :value="__('Cooldown minutes')" />
            <x-text-input id="cooldown_minutes" name="cooldown_minutes" type="number" min="0" max="10080" class="mt-1 block w-full" :value="old('cooldown_minutes', $threshold?->cooldown_minutes ?? config('prevention.threshold_cooldown_minutes'))" required />
            <x-input-error :messages="$errors->get('cooldown_minutes')" class="mt-2" />
        </div>
    </div>

    <div>
        <label class="flex items-center gap-3 text-sm text-ink">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="rounded border-line text-brand focus:ring-brand" @checked(old('is_active', $threshold?->is_active ?? true))>
            {{ __('Active') }}
        </label>
        <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
    </div>

    <div class="flex flex-wrap items-center gap-4 border-t border-line pt-5">
        <x-primary-button>{{ $threshold ? __('Save changes') : __('Create threshold') }}</x-primary-button>
        <a href="{{ route('thresholds.index') }}" class="text-sm font-semibold text-muted hover:text-brand hover:underline">{{ __('Cancel') }}</a>
    </div>
</form>
