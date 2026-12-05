<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Community Tip') }}</h2>
    </x-slot>

    <x-page-container>
        @if (session('status') === 'tip-status-updated')
            <x-alert tone="success">{{ __('Tip status updated.') }}</x-alert>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Tracking code') }}: <span class="font-mono text-brand">{{ $tip->tracking_token }}</span></h1>
                <p class="mt-1 text-sm text-muted">{{ __('Received') }} {{ $tip->created_at?->format('M d, Y H:i') }}</p>
            </div>
            <x-status-badge :status="$tip->status->value" />
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
            <x-card :title="__('Submission')" :subtitle="__('Public tip details')">
                <div class="space-y-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Description') }}</p>
                        <p class="mt-1 whitespace-pre-wrap text-sm text-ink">{{ $tip->description }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Location') }}</p>
                        <p class="mt-1 text-sm text-ink">{{ $tip->location }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Area key') }}</p>
                        <p class="mt-1 text-sm text-muted">{{ $tip->area_key }}</p>
                    </div>
                </div>
            </x-card>

            <div class="space-y-6">
                @can('updateStatus', $tip)
                    <x-card :title="__('Update status')">
                        <form method="POST" action="{{ route('tips.update-status', $tip) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <div>
                                <x-input-label for="status" :value="__('Status')" />
                                <x-select-input id="status" name="status" required>
                                    @foreach (\App\Enums\TipStatus::cases() as $status)
                                        <option value="{{ $status->value }}" @selected(old('status', $tip->status->value) === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </x-select-input>
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="note" :value="__('Note')" />
                                <x-textarea-input id="note" name="note" rows="3" maxlength="1000">{{ old('note') }}</x-textarea-input>
                                <x-input-error :messages="$errors->get('note')" class="mt-2" />
                            </div>

                            <x-primary-button>{{ __('Save status') }}</x-primary-button>
                        </form>
                    </x-card>
                @endcan

                <x-card :title="__('Status history')">
                    @if ($tip->statusHistories->isEmpty())
                        <x-empty-state :title="__('No status changes recorded')" icon="clock" />
                    @else
                        <ul class="space-y-3">
                            @foreach ($tip->statusHistories as $history)
                                <li class="rounded-lg border border-line p-3">
                                    <p class="text-xs font-semibold text-ink">
                                        {{ __(\Illuminate\Support\Str::headline($history->previous_status?->value ?? 'none')) }}
                                        → {{ $history->new_status->label() }}
                                    </p>
                                    <p class="mt-1 text-xs text-muted">{{ $history->occurred_at?->format('M d, Y H:i') }} · {{ $history->actor?->name ?? __('System') }}</p>
                                    @if ($history->note)
                                        <p class="mt-1 whitespace-pre-wrap text-xs text-muted">{{ $history->note }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        </div>
    </x-page-container>
</x-app-layout>
