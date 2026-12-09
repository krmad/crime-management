<x-app-layout>
    <x-slot name="header">
        <div class="flex min-w-0 items-center gap-2">
            <a href="{{ route('gunshots.index') }}" class="text-sm font-semibold text-muted hover:text-brand hover:underline">{{ __('Gunshot Alerts') }}</a>
            <span class="text-muted" aria-hidden="true">/</span>
            <h2 class="truncate text-base font-semibold text-ink">{{ __('Alert history') }}</h2>
        </div>
    </x-slot>

    <x-page-container>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Alert history') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Filter gunshot alerts by date, sensor, area, status, and confidence.') }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card :label="__('False-positive rate')" :value="$falsePositiveRate === null ? '—' : number_format($falsePositiveRate, 1).'%'" icon="chart" tone="warning" :note="__('False alarms divided by resolved plus false alarms.')" />
            <x-stat-card :label="__('False positives')" :value="$falseAlarmCount" icon="alert" tone="neutral" />
            <x-stat-card :label="__('Resolved')" :value="$resolvedCount" icon="check" tone="success" />
            <x-stat-card :label="__('Total alerts')" :value="$totalCount" icon="alert" tone="brand" />
        </div>

        <x-card :title="__('Filters')">
            <form method="GET" action="{{ route('gunshots.history') }}" class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <x-input-label for="from" :value="__('From date')" />
                        <x-text-input id="from" name="from" type="date" class="mt-1 block w-full" :value="$filters['from'] ?? ''" />
                        <x-input-error :messages="$errors->get('from')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="to" :value="__('To date')" />
                        <x-text-input id="to" name="to" type="date" class="mt-1 block w-full" :value="$filters['to'] ?? ''" />
                        <x-input-error :messages="$errors->get('to')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="sensor_id" :value="__('Sensor')" />
                        <x-select-input id="sensor_id" name="sensor_id" class="mt-1 block w-full">
                            <option value="">{{ __('All sensors') }}</option>
                            @foreach ($sensors as $sensor)
                                <option value="{{ $sensor->id }}" @selected((string) ($filters['sensor_id'] ?? '') === (string) $sensor->id)>{{ $sensor->name }}</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('sensor_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="area" :value="__('Area')" />
                        <x-text-input id="area" name="area" type="text" maxlength="255" class="mt-1 block w-full" :value="$filters['area'] ?? ''" />
                        <x-input-error :messages="$errors->get('area')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="status" :value="__('Status')" />
                        <x-select-input id="status" name="status" class="mt-1 block w-full">
                            <option value="">{{ __('All statuses') }}</option>
                            @foreach (\App\Enums\GunshotAlertStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ __($status->label()) }}</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="confidence" :value="__('Confidence at least')" />
                        <x-text-input id="confidence" name="confidence" type="number" step="0.05" min="0" max="1" class="mt-1 block w-full" :value="$filters['confidence'] ?? ''" />
                        <x-input-error :messages="$errors->get('confidence')" class="mt-2" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4">
                    <x-primary-button type="submit">
                        <x-icon name="filter" class="h-4 w-4" />
                        {{ __('Apply filters') }}
                    </x-primary-button>
                    <a href="{{ route('gunshots.history') }}" class="text-sm font-semibold text-muted hover:text-brand hover:underline">{{ __('Reset') }}</a>
                </div>
            </form>
        </x-card>

        <x-card :title="__('Alerts')" :padded="false">
            @if ($alerts->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No gunshot alerts match these filters')" icon="alert" :description="__('Try widening the date range or removing filters.')" />
                </div>
            @else
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Detected') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Sensor') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Area') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Confidence') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </x-slot>

                    @foreach ($alerts as $alert)
                        <tr>
                            <td class="px-5 py-4 text-muted">{{ $alert->detected_at?->timezone(config('app.timezone'))->format('M d, Y H:i') }}</td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $alert->sensor?->name }}</p>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if ($alert->is_primary)
                                        <span class="inline-flex rounded-full bg-brand-soft px-2 py-0.5 text-xs font-semibold text-brand-ink dark:text-brand">{{ __('Primary') }}</span>
                                    @endif
                                    @if ($alert->is_test)
                                        <span class="inline-flex rounded-full bg-violet-soft px-2 py-0.5 text-xs font-semibold text-violet-ink">{{ __('Test alert') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-muted">{{ \Illuminate\Support\Str::headline($alert->sensor?->area_key) }}</td>
                            <td class="px-5 py-4 text-muted">
                                {{ number_format((float) $alert->confidence, 3) }}
                                @if ($alert->low_confidence)
                                    <span class="mt-1 block text-xs font-semibold text-warning">{{ __('Low confidence') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4"><x-status-badge :status="$alert->status->value" /></td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <a href="{{ route('gunshots.show', $alert) }}" class="text-sm font-semibold text-brand hover:underline">{{ __('View alert') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="border-t border-line px-5 py-4">{{ $alerts->links() }}</div>
            @endif
        </x-card>
    </x-page-container>
</x-app-layout>
