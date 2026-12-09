<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-ink">{{ __('Confidential community tip') }}</h1>
        <p class="mt-2 text-sm text-muted">{{ __('Share what you observed. Do not include sensitive personal details unless necessary.') }}</p>
    </div>

    @if (session('status') === 'tip-created')
        <x-alert tone="success" class="mb-4">{{ __('Tip submitted successfully.') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('tips.store') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="description" :value="__('What did you observe?')" />
            <x-textarea-input id="description" name="description" rows="5" maxlength="2000" class="mt-1 block w-full" required>{{ old('description') }}</x-textarea-input>
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="location" :value="__('Location')" />
            <x-text-input id="location" name="location" type="text" maxlength="255" class="mt-1 block w-full" :value="old('location')" required />
            <x-input-error :messages="$errors->get('location')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="contact" :value="__('Optional contact')" />
            <x-text-input id="contact" name="contact" type="text" maxlength="255" class="mt-1 block w-full" :value="old('contact')" />
            <x-input-error :messages="$errors->get('contact')" class="mt-2" />
        </div>

        <div class="absolute -left-[9999px]" aria-hidden="true">
            <label for="website">{{ __('Leave this field empty') }}</label>
            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <x-primary-button>{{ __('Submit tip') }}</x-primary-button>
            <a href="{{ route('login') }}" class="text-sm font-semibold text-muted hover:text-brand hover:underline">{{ __('Back to sign in') }}</a>
        </div>
    </form>
</x-guest-layout>
