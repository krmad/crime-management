<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Crime Prevention') }}</h2>
    </x-slot>

    <x-page-container>
        <x-prevention-nav active="patrols" />

        <x-alert tone="info">{{ __('Recommendations are area-level patterns only and require human review before any deployment decision.') }}</x-alert>

        <x-card :title="__('Patrol Recommendations')" :subtitle="__('Busiest area and time windows across recent incidents')" :padded="false">
            @if ($recommendations === [])
                <div class="p-5">
                    <x-empty-state :title="__('No patrol recommendations available')" icon="clock">
                        <x-slot name="description">{{ __('No dated cases with an assigned area are available to your role yet.') }}</x-slot>
                    </x-empty-state>
                </div>
            @else
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Area') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Day type') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Window') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Incidents') }}</th>
                        </tr>
                    </x-slot>

                    @foreach ($recommendations as $recommendation)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-ink">{{ $recommendation['area'] }}</td>
                            <td class="px-5 py-4 text-muted">{{ __(\Illuminate\Support\Str::headline($recommendation['dayType'])) }}</td>
                            <td class="px-5 py-4 text-muted">{{ $recommendation['window'] }}</td>
                            <td class="px-5 py-4 font-semibold text-ink">{{ $recommendation['total'] }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </x-page-container>
</x-app-layout>
