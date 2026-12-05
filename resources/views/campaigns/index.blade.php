<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Campaigns') }}</h2>
    </x-slot>

    <x-page-container>
        @if (in_array(session('status'), ['campaign-created', 'campaign-updated', 'campaign-deleted'], true))
            <x-alert tone="success">{{ __('Campaign saved.') }}</x-alert>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Prevention Campaigns') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Area-level activities planned to reduce reported incidents.') }}</p>
            </div>
            @can('create', App\Models\PreventionCampaign::class)
                <x-link-button :href="route('campaigns.create')">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Create campaign') }}
                </x-link-button>
            @endcan
        </div>

        <x-card :title="__('Campaign register')" :padded="false">
            <x-slot name="actions">
                <form method="GET" action="{{ route('campaigns.index') }}" class="flex flex-wrap items-center gap-2">
                    <x-select-input name="status" aria-label="{{ __('Status') }}">
                        <option value="">{{ __('All statuses') }}</option>
                        @foreach (\App\Enums\CampaignStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </x-select-input>
                    <x-text-input name="area" type="search" maxlength="255" placeholder="{{ __('Area') }}" :value="$filters['area'] ?? ''" />
                    <x-primary-button>{{ __('Filter') }}</x-primary-button>
                </form>
            </x-slot>

            @if ($campaigns->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No campaigns available')" icon="shield" />
                </div>
            @else
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Title') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Area') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Start date') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('End date') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Creator') }}</th>
                        </tr>
                    </x-slot>

                    @foreach ($campaigns as $campaign)
                        <tr>
                            <td class="px-5 py-4">
                                <a href="{{ route('campaigns.show', $campaign) }}" class="font-semibold text-ink hover:text-brand hover:underline">{{ $campaign->title }}</a>
                            </td>
                            <td class="px-5 py-4 text-muted">{{ $campaign->area_key }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$campaign->status->value" /></td>
                            <td class="whitespace-nowrap px-5 py-4 text-muted">{{ $campaign->start_date?->format('M d, Y') }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-muted">{{ $campaign->end_date?->format('M d, Y') }}</td>
                            <td class="px-5 py-4 text-muted">{{ $campaign->creator?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="border-t border-line px-5 py-4">{{ $campaigns->links() }}</div>
            @endif
        </x-card>
    </x-page-container>
</x-app-layout>
