<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Crime Prevention') }}</h2>
    </x-slot>

    <x-page-container>
        <x-prevention-nav active="hotspots" />

        <x-card :title="__('Hotspots')" :subtitle="__('Area and crime type combinations with the most recent incidents')" :padded="false">
            @if ($hotspots === [])
                <div class="p-5">
                    <x-empty-state :title="__('No hotspot data available')" icon="location">
                        <x-slot name="description">{{ __('No cases with an assigned area are available to your role yet.') }}</x-slot>
                    </x-empty-state>
                </div>
            @else
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Area') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Crime type') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Incidents') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Coordinates') }}</th>
                        </tr>
                    </x-slot>

                    @foreach ($hotspots as $hotspot)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-ink">{{ $hotspot['area'] }}</td>
                            <td class="px-5 py-4 text-muted">{{ $hotspot['crimeType'] }}</td>
                            <td class="px-5 py-4 font-semibold text-ink">{{ $hotspot['total'] }}</td>
                            <td class="px-5 py-4 text-muted">
                                @if ($hotspot['latitude'] !== null && $hotspot['longitude'] !== null)
                                    {{ number_format((float) $hotspot['latitude'], 5) }}, {{ number_format((float) $hotspot['longitude'], 5) }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>
    </x-page-container>
</x-app-layout>
