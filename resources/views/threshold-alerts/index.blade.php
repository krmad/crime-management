<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Threshold Alerts') }}</h2>
    </x-slot>

    <x-page-container>
        @if (session('status') === 'threshold-alert-acknowledged')
            <x-alert tone="success">{{ __('Alert acknowledged.') }}</x-alert>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Threshold Alerts') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Incident-count alerts generated for configured areas.') }}</p>
            </div>
            @can('acknowledge-threshold-alerts')
                <x-link-button :href="route('threshold-alerts.index', ['acknowledged' => $showAcknowledged ? 0 : 1])" tone="secondary">
                    {{ $showAcknowledged ? __('Show pending') : __('Show acknowledged') }}
                    <span class="rounded-full bg-canvas px-2 py-0.5 text-xs">{{ $acknowledgedCount }}</span>
                </x-link-button>
            @endcan
        </div>

        <x-card :title="__('Alert register')" :padded="false">
            @if ($alerts->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No threshold alerts available')" icon="alert" />
                </div>
            @else
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Area') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Incidents') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Threshold') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Window') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </x-slot>

                    @foreach ($alerts as $alert)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-ink">{{ $alert->area_key }}</td>
                            <td class="px-5 py-4 text-muted">{{ $alert->incident_count }}</td>
                            <td class="px-5 py-4 text-muted">{{ $alert->threshold_count }} / {{ $alert->window_minutes }} {{ __('min') }}</td>
                            <td class="px-5 py-4 text-muted">{{ $alert->window_start?->format('M d H:i') }} – {{ $alert->window_end?->format('M d H:i') }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$alert->acknowledged_at ? 'acknowledged' : 'pending'" /></td>
                            <td class="whitespace-nowrap px-5 py-4">
                                @can('acknowledge-threshold-alerts')
                                    @if ($alert->acknowledged_at === null)
                                        <form method="POST" action="{{ route('threshold-alerts.update', $alert) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-primary-button>{{ __('Acknowledge') }}</x-primary-button>
                                        </form>
                                    @else
                                        <span class="text-xs text-muted">{{ $alert->acknowledger?->name ?? __('System') }}</span>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="border-t border-line px-5 py-4">{{ $alerts->links() }}</div>
            @endif
        </x-card>
    </x-page-container>
</x-app-layout>
