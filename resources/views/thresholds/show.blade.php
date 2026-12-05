<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Threshold') }}</h2>
    </x-slot>

    <x-page-container>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $threshold->area_key }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Created by') }} {{ $threshold->creator?->name ?? '—' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-link-button :href="route('thresholds.edit', $threshold)" tone="secondary">{{ __('Edit') }}</x-link-button>
                <form method="POST" action="{{ route('thresholds.destroy', $threshold) }}">
                    @csrf
                    @method('DELETE')
                    <x-danger-button onclick="return confirm('{{ __('Delete this threshold?') }}')">{{ __('Delete') }}</x-danger-button>
                </form>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
            <x-card :title="__('Audit trail')" :padded="false">
                @if ($threshold->audits->isEmpty())
                    <div class="p-5">
                        <x-empty-state :title="__('No audit entries recorded')" icon="clock" />
                    </div>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($threshold->audits as $audit)
                            <li class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-ink">{{ $audit->action->label() }}</p>
                                    <p class="text-xs text-muted">{{ $audit->occurred_at?->format('M d, Y H:i') }} · {{ $audit->actor?->name ?? __('System') }}</p>
                                </div>
                                @if ($audit->changes)
                                    <pre class="mt-2 overflow-x-auto rounded-lg bg-canvas p-3 text-xs text-muted">{{ json_encode($audit->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card :title="__('Details')">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Status') }}</dt>
                        <dd class="mt-1"><x-status-badge :status="$threshold->is_active ? 'active' : 'inactive'" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Window minutes') }}</dt>
                        <dd class="mt-1 text-ink">{{ $threshold->window_minutes }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Incident count') }}</dt>
                        <dd class="mt-1 text-ink">{{ $threshold->incident_count }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Cooldown minutes') }}</dt>
                        <dd class="mt-1 text-ink">{{ $threshold->cooldown_minutes }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </x-page-container>
</x-app-layout>
