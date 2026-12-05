<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Thresholds') }}</h2>
    </x-slot>

    <x-page-container>
        @if (in_array(session('status'), ['threshold-created', 'threshold-updated', 'threshold-deleted'], true))
            <x-alert tone="success">{{ __('Threshold saved.') }}</x-alert>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Threshold Rules') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Incident-count thresholds that create in-app alerts.') }}</p>
            </div>
            @can('manage-thresholds')
                <x-link-button :href="route('thresholds.create')">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('Create threshold') }}
                </x-link-button>
            @endcan
        </div>

        <x-card :title="__('Configured thresholds')" :padded="false">
            @if ($thresholds->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No thresholds configured')" icon="alert" />
                </div>
            @else
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Area') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Window minutes') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Incident count') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Cooldown minutes') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </x-slot>

                    @foreach ($thresholds as $threshold)
                        <tr>
                            <td class="px-5 py-4">
                                <a href="{{ route('thresholds.show', $threshold) }}" class="font-semibold text-ink hover:text-brand hover:underline">{{ $threshold->area_key }}</a>
                            </td>
                            <td class="px-5 py-4 text-muted">{{ $threshold->window_minutes }}</td>
                            <td class="px-5 py-4 text-muted">{{ $threshold->incident_count }}</td>
                            <td class="px-5 py-4 text-muted">{{ $threshold->cooldown_minutes }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$threshold->is_active ? 'active' : 'inactive'" /></td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <a href="{{ route('thresholds.edit', $threshold) }}" class="text-sm font-semibold text-brand hover:underline">{{ __('Edit') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="border-t border-line px-5 py-4">{{ $thresholds->links() }}</div>
            @endif
        </x-card>
    </x-page-container>
</x-app-layout>
