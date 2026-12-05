<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Campaign') }}</h2>
    </x-slot>

    <x-page-container>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $campaign->title }}</h1>
                <p class="mt-1 text-sm text-muted">{{ $campaign->area_key }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('update', $campaign)
                    <x-link-button :href="route('campaigns.edit', $campaign)" tone="secondary">
                        {{ __('Edit') }}
                    </x-link-button>
                @endcan
                @can('delete', $campaign)
                    <form method="POST" action="{{ route('campaigns.destroy', $campaign) }}">
                        @csrf
                        @method('DELETE')
                        <x-danger-button onclick="return confirm('{{ __('Delete this campaign?') }}')">{{ __('Delete') }}</x-danger-button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
            <x-card :title="__('Description')">
                <p class="whitespace-pre-wrap text-sm text-ink">{{ $campaign->description }}</p>
            </x-card>

            <x-card :title="__('Details')">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Status') }}</dt>
                        <dd class="mt-1"><x-status-badge :status="$campaign->status->value" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Start date') }}</dt>
                        <dd class="mt-1 text-ink">{{ $campaign->start_date?->format('M d, Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('End date') }}</dt>
                        <dd class="mt-1 text-ink">{{ $campaign->end_date?->format('M d, Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Creator') }}</dt>
                        <dd class="mt-1 text-ink">{{ $campaign->creator?->name ?? '—' }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </x-page-container>
</x-app-layout>
