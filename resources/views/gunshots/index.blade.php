<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Gunshot Alerts') }}</h2>
    </x-slot>

    @php
        $gunshotMapConfig = [
            'streamUrl' => route('gunshots.stream'),
            'alerts' => $mapAlerts,
            'center' => [(float) config('services.map.default_latitude'), (float) config('services.map.default_longitude')],
            'zoom' => (int) config('services.map.default_zoom'),
            'tileUrl' => config('services.map.tile_url'),
            'attribution' => config('services.map.attribution'),
            'strings' => [
                'view' => __('View alert'),
                'sensor' => __('Sensor'),
                'confidence' => __('Confidence'),
                'detected' => __('Detected'),
                'test' => __('Test alert'),
                'lowConfidence' => __('Low confidence'),
                'newAlert' => __('New gunshot alert'),
            ],
        ];
    @endphp

    <x-page-container>
        @if (session('status') === 'gunshot-test-alert-sent')
            <x-alert tone="success">{{ __('Test alert sent.') }}</x-alert>
        @endif

        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Live gunshot alerts') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Real-time detections from registered sensors.') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-link-button :href="route('gunshots.history')" tone="secondary">
                    <x-icon name="clock" class="h-4 w-4" />
                    {{ __('History') }}
                </x-link-button>

                @can('manage-gunshot-sensors')
                    <form method="POST" action="{{ route('gunshots.test-alert') }}">
                        @csrf
                        <x-secondary-button type="submit">
                            <x-icon name="alert" class="h-4 w-4" />
                            {{ __('Send test alert') }}
                        </x-secondary-button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-stat-card :label="__('Active alerts')" :value="$activeCount" icon="alert" tone="warning" />
            <x-stat-card :label="__('Unacknowledged')" :value="$unacknowledgedCount" icon="clock" tone="violet" />
            <x-stat-card :label="__('Registered sensors')" :value="\App\Models\GunshotSensor::query()->count()" icon="radio" tone="brand" />
        </div>

        <div x-data="gunshotAlerts(@js($gunshotMapConfig))" x-cloak>
            <div class="fixed right-4 top-20 z-50 w-80 max-w-[calc(100vw-2rem)]" aria-live="polite">
                <template x-if="toast">
                    <div class="rounded-xl border border-warning/30 bg-surface p-4 shadow-card">
                        <p class="text-xs font-semibold uppercase tracking-wide text-warning">{{ __('New gunshot alert') }}</p>
                        <p class="mt-1 text-base font-semibold text-ink" x-text="toast.area || toast.sensor"></p>
                        <p class="mt-1 text-sm text-muted">
                            <span x-text="toast.sensor"></span>
                            <span x-show="toast.is_test" class="ml-1 rounded-full bg-violet-soft px-2 py-0.5 text-xs font-semibold text-violet-ink" x-text="toast.testLabel"></span>
                        </p>
                        <p class="mt-1 text-xs text-muted" x-text="toast.detected_at_local"></p>
                        <a :href="toast.url" class="mt-3 inline-flex text-sm font-semibold text-brand hover:underline" x-text="toast.viewLabel"></a>
                    </div>
                </template>
            </div>

            <x-card :subtitle="__('Markers update in real time as alert statuses change.')" :padded="false">
                <x-slot name="title">{{ __('Live map') }}</x-slot>
                <x-slot name="actions">
                    <button type="button" class="inline-flex items-center justify-center gap-2 rounded-lg border border-line bg-surface px-3 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2" x-on:click="toggleMute()">
                        <x-icon name="volume-off" class="h-4 w-4" x-show="muted" />
                        <x-icon name="volume" class="h-4 w-4" x-show="! muted" x-cloak />
                        <span x-show="muted">{{ __('Unmute alerts') }}</span>
                        <span x-show="! muted" x-cloak>{{ __('Mute alerts') }}</span>
                    </button>
                </x-slot>

                <div x-ref="map" class="h-[420px] w-full" role="img" aria-label="{{ __('Map of active gunshot alerts') }}"></div>
            </x-card>
        </div>

        <x-card :title="__('Active alerts')" :padded="false">
            @if ($alerts->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No active gunshot alerts')" icon="alert" :description="__('New alerts appear here in real time.')" />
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
                                @if ($alert->is_test)
                                    <span class="mt-1 inline-flex rounded-full bg-violet-soft px-2 py-0.5 text-xs font-semibold text-violet-ink">{{ __('Test alert') }}</span>
                                @endif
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
