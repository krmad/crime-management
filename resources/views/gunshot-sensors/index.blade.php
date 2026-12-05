<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Gunshot sensors') }}</h2>
    </x-slot>

    <x-page-container>
        @if (session('status') === 'gunshot-sensor-created')
            <x-alert tone="success">{{ __('Sensor created.') }}</x-alert>
        @elseif (session('status') === 'gunshot-sensor-updated')
            <x-alert tone="success">{{ __('Sensor updated.') }}</x-alert>
        @elseif (session('status') === 'gunshot-sensor-key-rotated')
            <x-alert tone="success">{{ __('Sensor key rotated.') }}</x-alert>
        @elseif (session('status') === 'gunshot-sensor-revoked')
            <x-alert tone="success">{{ __('Sensor revoked.') }}</x-alert>
        @elseif (session('status') === 'gunshot-sensor-deleted')
            <x-alert tone="success">{{ __('Sensor deleted.') }}</x-alert>
        @elseif (session('error') === 'gunshot-sensor-has-alerts')
            <x-alert tone="danger">{{ __('This sensor has recorded alerts and cannot be deleted.') }}</x-alert>
        @endif

        @if (session('gunshot_sensor_api_key'))
            <x-card :title="__('Sensor API key')" :subtitle="session('gunshot_sensor_api_key_name')">
                <div class="space-y-4" x-data="{ copied: false, key: @js(session('gunshot_sensor_api_key')) }">
                    <x-alert tone="warning">
                        {{ __('Copy this key now. It will not be shown again after you leave this page.') }}
                    </x-alert>

                    <div class="flex flex-wrap items-center gap-3">
                        <code class="min-w-0 flex-1 break-all rounded-lg border border-line bg-canvas px-3 py-2.5 text-sm text-ink" x-ref="key">{{ session('gunshot_sensor_api_key') }}</code>
                        <button type="button" class="inline-flex items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2" x-on:click="navigator.clipboard.writeText(key).then(() => copied = true)">
                            <span x-show="! copied">{{ __('Copy key') }}</span>
                            <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                        </button>
                    </div>
                </div>
            </x-card>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Gunshot sensors') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Sensors detect and report gunshot incidents. Keys are shown once and stored only as hashes.') }}</p>
            </div>

            <x-link-button :href="route('gunshot-sensors.create')">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('Create sensor') }}
            </x-link-button>
        </div>

        <x-card :title="__('Sensor register')" :padded="false">
            @if ($sensors->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No gunshot sensors registered')" icon="radio" :description="__('Create a sensor to start receiving gunshot detections.')" />
                </div>
            @else
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Sensor') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Area') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Coordinates') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Last heartbeat') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </x-slot>

                    @foreach ($sensors as $sensor)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $sensor->name }}</p>
                                <p class="mt-0.5 text-xs text-muted"><code>{{ $sensor->api_key_prefix }}…</code></p>
                            </td>
                            <td class="px-5 py-4 text-muted">{{ \Illuminate\Support\Str::headline($sensor->area_key) }}</td>
                            <td class="px-5 py-4 text-muted">{{ $sensor->latitude }}, {{ $sensor->longitude }}</td>
                            <td class="px-5 py-4 text-muted">
                                {{ $sensor->last_heartbeat_at?->timezone(config('app.timezone'))->format('M d, Y H:i') ?? __('Never') }}
                            </td>
                            <td class="px-5 py-4">
                                @if ($sensor->status === \App\Enums\GunshotSensorStatus::Active && $sensor->isOffline())
                                    <x-status-badge status="offline" />
                                @else
                                    <x-status-badge :status="$sensor->status->value" />
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-3">
                                    <a href="{{ route('gunshot-sensors.edit', $sensor) }}" class="text-sm font-semibold text-brand hover:underline">{{ __('Edit') }}</a>

                                    @if ($sensor->status !== \App\Enums\GunshotSensorStatus::Revoked)
                                        <form method="POST" action="{{ route('gunshot-sensors.rotate-key', $sensor) }}" onsubmit="return confirm(@js(__('Rotate this sensor key? Existing devices will need the new key.')))">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-sm font-semibold text-muted hover:text-brand hover:underline">{{ __('Rotate key') }}</button>
                                        </form>

                                        <form method="POST" action="{{ route('gunshot-sensors.revoke', $sensor) }}" onsubmit="return confirm(@js(__('Revoke this sensor? It will stop accepting detections.')))">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-sm font-semibold text-danger hover:underline">{{ __('Revoke') }}</button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('gunshot-sensors.destroy', $sensor) }}" onsubmit="return confirm(@js(__('Delete this sensor?')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-semibold text-danger hover:underline">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="border-t border-line px-5 py-4">{{ $sensors->links() }}</div>
            @endif
        </x-card>
    </x-page-container>
</x-app-layout>
