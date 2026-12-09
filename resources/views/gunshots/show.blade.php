<x-app-layout>
    <x-slot name="header">
        <div class="flex min-w-0 items-center gap-2">
            <a href="{{ route('gunshots.index') }}" class="text-sm font-semibold text-muted hover:text-brand hover:underline">{{ __('Gunshot Alerts') }}</a>
            <span class="text-muted" aria-hidden="true">/</span>
            <h2 class="truncate text-base font-semibold text-ink">{{ __('Gunshot alert #:id', ['id' => $gunshotAlert->getKey()]) }}</h2>
        </div>
    </x-slot>

    @php
        $statusActions = [
            \App\Enums\GunshotAlertStatus::Acknowledged->value => [
                'route' => 'gunshots.acknowledge',
                'ability' => 'acknowledge',
                'label' => __('Acknowledge'),
            ],
            \App\Enums\GunshotAlertStatus::Dispatched->value => [
                'route' => 'gunshots.dispatch',
                'ability' => 'dispatch',
                'label' => __('Dispatch'),
            ],
            \App\Enums\GunshotAlertStatus::Resolved->value => [
                'route' => 'gunshots.resolve',
                'ability' => 'resolve',
                'label' => __('Resolve'),
            ],
            \App\Enums\GunshotAlertStatus::FalseAlarm->value => [
                'route' => 'gunshots.false-alarm',
                'ability' => 'markFalseAlarm',
                'label' => __('Mark false alarm'),
            ],
        ];
    @endphp

    <x-page-container>
        @if (session('status'))
            <x-alert tone="success">
                @switch(session('status'))
                    @case('gunshot-alert-acknowledged')
                        {{ __('Gunshot alert acknowledged.') }}
                        @break
                    @case('gunshot-alert-dispatched')
                        {{ __('Gunshot alert dispatched.') }}
                        @break
                    @case('gunshot-alert-resolved')
                        {{ __('Gunshot alert resolved.') }}
                        @break
                    @case('gunshot-alert-false-alarm')
                        {{ __('Gunshot alert marked as a false alarm.') }}
                        @break
                    @case('gunshot-alert-case-linked')
                        {{ __('Case linked.') }}
                        @break
                    @case('gunshot-alert-case-created')
                        {{ __('Case created from alert.') }}
                        @break
                    @case('gunshot-test-alert-sent')
                        {{ __('Test alert sent.') }}
                        @break
                @endswitch
            </x-alert>
        @endif

        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Gunshot alert #:id', ['id' => $gunshotAlert->getKey()]) }}</h1>
                    <x-status-badge :status="$gunshotAlert->status->value" />
                    @if ($gunshotAlert->is_test)
                        <span class="inline-flex rounded-full bg-violet-soft px-2.5 py-1 text-xs font-semibold text-violet-ink">{{ __('Test alert') }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-muted">
                    {{ $gunshotAlert->detected_at?->timezone(config('app.timezone'))->format('M d, Y H:i') }}
                    ·
                    {{ \Illuminate\Support\Str::headline($gunshotAlert->sensor?->area_key) }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card :title="__('Alert details')">
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Detection time') }}</dt>
                            <dd class="mt-1 text-sm text-ink">{{ $gunshotAlert->detected_at?->timezone(config('app.timezone'))->format('M d, Y H:i:s') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Confidence') }}</dt>
                            <dd class="mt-1 text-sm text-ink">
                                {{ number_format((float) $gunshotAlert->confidence, 3) }}
                                @if ($gunshotAlert->low_confidence)
                                    <span class="ml-2 inline-flex rounded-full bg-warning-soft px-2 py-0.5 text-xs font-semibold text-warning-ink dark:text-warning">{{ __('Low confidence') }}</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Coordinates') }}</dt>
                            <dd class="mt-1 text-sm text-ink">{{ $gunshotAlert->latitude }}, {{ $gunshotAlert->longitude }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Deduplication group') }}</dt>
                            <dd class="mt-1 text-sm text-ink">{{ $gunshotAlert->dedup_group_id ?? __('None') }}</dd>
                        </div>
                    </dl>
                </x-card>

                @if ($allowedTransitions !== [])
                    <x-card :title="__('Status actions')" :subtitle="__('Each action is recorded in the audit trail.')">
                        <div class="space-y-4">
                            @foreach ($allowedTransitions as $transition)
                                @php($action = $statusActions[$transition->value] ?? null)
                                @if ($action !== null && auth()->user()->can($action['ability'], $gunshotAlert))
                                    <form method="POST" action="{{ route($action['route'], $gunshotAlert) }}" class="flex flex-col gap-3 rounded-lg border border-line p-3 sm:flex-row sm:items-end">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="from_status" value="{{ $gunshotAlert->status->value }}">

                                        <div class="min-w-0 flex-1">
                                            <x-input-label for="note-{{ $transition->value }}" :value="__('Note (optional)')" />
                                            <x-text-input id="note-{{ $transition->value }}" name="note" type="text" maxlength="1000" class="mt-1 block w-full" />
                                            <x-input-error :messages="$errors->get('note')" class="mt-2" />
                                        </div>

                                        <x-secondary-button type="submit">{{ $action['label'] }}</x-secondary-button>
                                    </form>
                                @endif
                            @endforeach
                        </div>
                    </x-card>
                @endif

                <x-card :title="__('Audit trail')" :padded="false">
                    @if ($gunshotAlert->audits->isEmpty())
                        <div class="p-5">
                            <x-empty-state :title="__('No audit entries')" icon="clipboard" />
                        </div>
                    @else
                        <x-table :minWidth="'none'">
                            <x-slot name="head">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('When') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Change') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Note') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('User') }}</th>
                                </tr>
                            </x-slot>

                            @foreach ($gunshotAlert->audits as $audit)
                                <tr>
                                    <td class="px-5 py-4 text-muted">{{ $audit->created_at?->timezone(config('app.timezone'))->format('M d, Y H:i') }}</td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex flex-wrap items-center gap-1">
                                            @if ($audit->from_status)
                                                <x-status-badge :status="$audit->from_status->value" />
                                            @else
                                                <span class="text-xs text-muted">{{ __('None') }}</span>
                                            @endif
                                            <x-icon name="arrow-right" class="h-3 w-3 text-muted" />
                                            <x-status-badge :status="$audit->to_status->value" />
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-muted">{{ $audit->note ?? '—' }}</td>
                                    <td class="px-5 py-4 text-muted">{{ $audit->user?->name ?? __('System') }}</td>
                                </tr>
                            @endforeach
                        </x-table>
                    @endif
                </x-card>
            </div>

            <div class="space-y-6">
                <x-card :title="__('Sensor information')">
                    @if ($gunshotAlert->sensor)
                        <dl class="space-y-3">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Sensor') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-ink">{{ $gunshotAlert->sensor->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Area') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ \Illuminate\Support\Str::headline($gunshotAlert->sensor->area_key) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Status') }}</dt>
                                <dd class="mt-1">
                                    @if ($gunshotAlert->sensor->status === \App\Enums\GunshotSensorStatus::Active && $gunshotAlert->sensor->isOffline())
                                        <x-status-badge status="offline" />
                                    @else
                                        <x-status-badge :status="$gunshotAlert->sensor->status->value" />
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Last heartbeat') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $gunshotAlert->sensor->last_heartbeat_at?->timezone(config('app.timezone'))->format('M d, Y H:i') ?? __('Never') }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="text-sm text-muted">{{ __('Unknown sensor') }}</p>
                    @endif
                </x-card>

                <x-card :title="__('Linked case')">
                    @if ($gunshotAlert->linkedCase)
                        @can('view', $gunshotAlert->linkedCase)
                            <p class="text-sm text-ink">{{ $gunshotAlert->linkedCase->title }}</p>
                            <p class="mt-1 text-xs text-muted">{{ $gunshotAlert->linkedCase->location }}</p>
                            <a href="{{ route('cases.show', $gunshotAlert->linkedCase) }}" class="mt-3 inline-flex text-sm font-semibold text-brand hover:underline">{{ __('View case') }}</a>
                        @else
                            <p class="text-sm text-muted">{{ __('This alert is linked to a case outside your visibility.') }}</p>
                        @endcan
                    @else
                        <p class="text-sm text-muted">{{ __('No case linked') }}</p>

                        @if ($linkableCases->isNotEmpty())
                            <form method="POST" action="{{ route('gunshots.link-case', $gunshotAlert) }}" class="mt-4 space-y-3">
                                @csrf
                                <x-input-label for="case_id" :value="__('Link existing case')" />
                                <x-select-input id="case_id" name="case_id" class="mt-1 block w-full" required>
                                    <option value="">{{ __('Select a case') }}</option>
                                    @foreach ($linkableCases as $case)
                                        <option value="{{ $case->id }}" @selected(old('case_id') == $case->id)>{{ $case->title }}</option>
                                    @endforeach
                                </x-select-input>
                                <x-input-error :messages="$errors->get('case_id')" class="mt-2" />
                                <x-secondary-button type="submit">{{ __('Link case') }}</x-secondary-button>
                            </form>
                        @endif

                        @can('create', App\Models\CrimeCase::class)
                            <form method="POST" action="{{ route('gunshots.create-case', $gunshotAlert) }}" class="mt-4 border-t border-line pt-4">
                                @csrf
                                <x-primary-button type="submit">{{ __('Create case from alert') }}</x-primary-button>
                            </form>
                        @endcan
                    @endif
                </x-card>

                <x-card :title="__('Deduplication group')" :padded="false">
                    @if ($dedupGroup->isEmpty())
                        <div class="p-5">
                            <x-empty-state :title="__('No related alerts')" icon="alert" />
                        </div>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($dedupGroup as $related)
                                <li class="px-5 py-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <a href="{{ route('gunshots.show', $related) }}" class="text-sm font-semibold text-brand hover:underline">
                                                {{ __('Alert #:id', ['id' => $related->id]) }}
                                            </a>
                                            <p class="mt-0.5 text-xs text-muted">{{ $related->sensor?->name }} · {{ number_format((float) $related->confidence, 3) }}</p>
                                        </div>
                                        <div class="flex shrink-0 flex-col items-end gap-1">
                                            <x-status-badge :status="$related->status->value" />
                                            @if ($related->is_primary)
                                                <span class="text-xs font-semibold text-brand">{{ __('Primary') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        </div>
    </x-page-container>
</x-app-layout>
