@props(['campaign' => null, 'action'])

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if ($campaign)
        @method('PATCH')
    @endif

    <div>
        <x-input-label for="title" :value="__('Title')" />
        <x-text-input id="title" name="title" type="text" maxlength="255" class="mt-1 block w-full" :value="old('title', $campaign?->title)" required />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" :value="__('Description')" />
        <x-textarea-input id="description" name="description" rows="5" maxlength="5000" class="mt-1 block w-full">{{ old('description', $campaign?->description) }}</x-textarea-input>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="area" :value="__('Area')" />
        <x-text-input id="area" name="area" type="text" maxlength="255" class="mt-1 block w-full" :value="old('area', $campaign?->area_key)" required />
        <x-input-error :messages="$errors->get('area')" class="mt-2" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="start_date" :value="__('Start date')" />
            <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full" :value="old('start_date', $campaign?->start_date?->toDateString() ?? now()->toDateString())" required />
            <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="end_date" :value="__('End date')" />
            <x-text-input id="end_date" name="end_date" type="date" class="mt-1 block w-full" :value="old('end_date', $campaign?->end_date?->toDateString() ?? now()->addMonth()->toDateString())" required />
            <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="status" :value="__('Status')" />
        <x-select-input id="status" name="status" required>
            @foreach (\App\Enums\CampaignStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(old('status', $campaign?->status?->value ?? \App\Enums\CampaignStatus::Planned->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </x-select-input>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>

    <div class="flex flex-wrap items-center gap-4 border-t border-line pt-5">
        <x-primary-button>{{ $campaign ? __('Save changes') : __('Create campaign') }}</x-primary-button>
        <a href="{{ $campaign ? route('campaigns.show', $campaign) : route('campaigns.index') }}" class="text-sm font-semibold text-muted hover:text-brand hover:underline">{{ __('Cancel') }}</a>
    </div>
</form>
