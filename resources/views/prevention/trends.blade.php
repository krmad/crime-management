<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Crime Prevention') }}</h2>
    </x-slot>

    <x-page-container>
        <x-prevention-nav active="trends" />

        @php
            $maxMonthly = max(1, ...array_column($trends['months'], 'total'));
            $indicatorTones = [
                'rising' => 'bg-warning-soft text-warning-ink dark:text-warning',
                'falling' => 'bg-success-soft text-success-ink dark:text-success',
                'steady' => 'bg-canvas text-muted',
            ];
        @endphp

        <x-card :title="__('Monthly volume')" :subtitle="__('Reported incidents across visible cases')">
            <div class="space-y-4">
                @foreach ($trends['months'] as $month)
                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-xs">
                            <span class="font-medium text-ink">{{ $month['label'] }}</span>
                            <span class="font-semibold text-muted">{{ $month['total'] }}</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-canvas">
                            <div class="h-full rounded-full bg-brand" style="width: {{ round(($month['total'] / $maxMonthly) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ([['title' => __('By crime type'), 'rows' => $trends['byType']], ['title' => __('By area'), 'rows' => $trends['byArea']]] as $section)
                <x-card :title="$section['title']" :padded="false">
                    @if ($section['rows'] === [])
                        <div class="p-5">
                            <x-empty-state :title="__('No trend data available')" icon="chart" />
                        </div>
                    @else
                        <x-table min-width="none">
                            <x-slot name="head">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Label') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Current') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Previous') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Change') }}</th>
                                </tr>
                            </x-slot>

                            @foreach ($section['rows'] as $row)
                                <tr>
                                    <td class="px-5 py-4 font-medium text-ink">{{ $row['label'] }}</td>
                                    <td class="px-5 py-4 text-muted">{{ $row['current'] }}</td>
                                    <td class="px-5 py-4 text-muted">{{ $row['previous'] }}</td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $indicatorTones[$row['indicator']] ?? $indicatorTones['steady'] }}">
                                            {{ __(\Illuminate\Support\Str::headline($row['indicator'])) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </x-table>
                    @endif
                </x-card>
            @endforeach
        </div>
    </x-page-container>
</x-app-layout>
