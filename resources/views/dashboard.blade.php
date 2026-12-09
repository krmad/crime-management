<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-2">
            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-brand-soft text-brand">
                <x-icon name="dashboard" class="h-4 w-4" />
            </span>
            <h2 class="truncate text-base font-semibold text-ink">{{ __('Dashboard') }}</h2>
        </div>
    </x-slot>

    @php
        $distribution = [
            ['label' => 'Open', 'value' => $statistics[1]['value'], 'bar' => 'bg-warning'],
            ['label' => 'Under Investigation', 'value' => $statistics[2]['value'], 'bar' => 'bg-brand'],
            ['label' => 'Judgment Recorded', 'value' => $statistics[3]['value'], 'bar' => 'bg-violet'],
            ['label' => 'Closed', 'value' => $statistics[4]['value'], 'bar' => 'bg-success'],
        ];

        $distributionTotal = array_sum(array_column($distribution, 'value'));
        $attentionCount = (int) $statistics[1]['value'] + (int) $statistics[3]['value'];
        $maxMonthly = max(1, ...array_column($monthlyVolume, 'total'));
    @endphp

    <x-slot name="headerActions">
        <x-dropdown align="right" width="80">
            <x-slot name="trigger">
                <button type="button" class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-surface text-muted shadow-sm transition hover:border-brand hover:bg-canvas hover:text-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2" aria-label="{{ __('Case alerts') }}">
                    <x-icon name="inbox" class="h-5 w-5" />

                    @if ($attentionCount > 0)
                        <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[10px] font-semibold text-white">
                            {{ $attentionCount }}
                        </span>
                    @endif
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="flex items-start gap-2.5 border-b border-line px-3 py-3">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-warning-soft text-warning-ink dark:text-warning">
                        <x-icon name="inbox" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink">{{ __('Case alerts') }}</p>
                        <p class="mt-0.5 text-xs text-muted">{{ __('Visible cases by current status') }}</p>
                    </div>
                </div>

                @if ($attentionCount === 0 && $unassignedCases === 0)
                    <p class="px-4 py-4 text-sm text-muted">{{ __('No active alerts') }}</p>
                @else
                    <div class="py-1">
                        <x-dropdown-link :href="route('cases.index')">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-warning-soft text-warning-ink dark:text-warning">
                                <x-icon name="clock" class="h-3.5 w-3.5" />
                            </span>
                            <span class="flex-1">{{ __('Open cases') }}</span>
                            <span class="rounded-full bg-canvas px-2 py-0.5 text-xs font-semibold text-ink">{{ $statistics[1]['value'] }}</span>
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('cases.index')">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-violet-soft text-violet-ink dark:text-violet">
                                <x-icon name="scale" class="h-3.5 w-3.5" />
                            </span>
                            <span class="flex-1">{{ __('Awaiting judgment') }}</span>
                            <span class="rounded-full bg-canvas px-2 py-0.5 text-xs font-semibold text-ink">{{ $statistics[3]['value'] }}</span>
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('cases.index')">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand-ink">
                                <x-icon name="users" class="h-3.5 w-3.5" />
                            </span>
                            <span class="flex-1">{{ __('Unassigned cases') }}</span>
                            <span class="rounded-full bg-canvas px-2 py-0.5 text-xs font-semibold text-ink">{{ $unassignedCases }}</span>
                        </x-dropdown-link>
                    </div>

                    <div class="border-t border-line p-1.5">
                        <x-dropdown-link :href="route('cases.index')" class="justify-center font-semibold text-brand">
                            <x-icon name="arrow-right" class="h-4 w-4" />
                            {{ __('Browse cases') }}
                        </x-dropdown-link>
                    </div>
                @endif
            </x-slot>
        </x-dropdown>
    </x-slot>

    <x-page-container>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Here is the current operational overview for cases visible to your role.') }}</p>
            </div>

            @can('create', App\Models\CrimeCase::class)
                <x-link-button :href="route('cases.create')">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('New case report') }}
                </x-link-button>
            @endcan
        </div>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Case statistics">
            @foreach ($statistics as $index => $statistic)
                <x-stat-card
                    :label="__($statistic['label'])"
                    :value="$statistic['value']"
                    :note="__($statistic['note'])"
                    :tone="['brand', 'warning', 'brand', 'violet', 'success'][$index] ?? 'brand'"
                    :icon="['cases', 'clock', 'search', 'scale', 'check'][$index] ?? 'cases'"
                />
            @endforeach
        </section>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
            <div class="min-w-0 space-y-6">
                <x-card title="{{ __('Recent case activity') }}" subtitle="{{ __('Latest reported incidents') }}" :padded="false">
                    <x-slot name="actions">
                        <x-link-button :href="route('cases.index')" tone="secondary">
                            {{ __('View all') }}
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </x-link-button>
                    </x-slot>

                    @if ($recentCases->isEmpty())
                        <div class="p-5">
                            <x-empty-state title="{{ __('No recent cases') }}" icon="cases">
                                <x-slot name="description">{{ __('No cases are available to your role yet.') }}</x-slot>
                            </x-empty-state>
                        </div>
                    @else
                        <x-table min-width="wide">
                            <x-slot name="head">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Case ID') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Case Title / Type') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Provisional classification') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Location') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Assigned Investigator') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">{{ __('Date Reported') }}</th>
                                </tr>
                            </x-slot>

                            @foreach ($recentCases as $case)
                                <tr class="cursor-pointer transition-colors hover:bg-canvas"
                                    onclick="window.location.href='{{ route('cases.show', $case) }}'">
                                    <td class="whitespace-nowrap px-5 py-4 font-semibold text-brand">
                                        <a href="{{ route('cases.show', $case) }}" class="cursor-pointer hover:underline">#{{ $case->id }}</a>
                                    </td>
                                    <td class="px-5 py-4 text-ink">
                                        <a href="{{ route('cases.show', $case) }}" class="block cursor-pointer font-medium hover:text-brand">{{ $case->title }}</a>
                                        <span class="mt-0.5 block text-xs text-muted">{{ $case->crime_type }}</span>
                                    </td>
                                    <td class="px-5 py-4 text-muted">
                                        @if ($case->crimeCategory)
                                            <span class="block text-xs font-semibold text-brand">{{ __('Provisional classification') }}</span>
                                            <span class="mt-0.5 block text-xs">{{ collect($case->classification())->pluck('name')->implode(' → ') }}</span>
                                        @else
                                            <span class="text-xs">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-muted">{{ $case->location }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-muted">{{ $case->investigator?->name ?? '—' }}</td>
                                    <td class="px-5 py-4">
                                        <x-status-badge :status="$case->status->value" />
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-muted">{{ $case->created_at?->format('M d, Y') }}</td>
                                </tr>
                            @endforeach
                        </x-table>
                    @endif
                </x-card>

                <x-incident-map :cases="$mappedCases" :mapped-cases-count="$mappedCasesCount" />

                <x-card title="{{ __('Investigation activity') }}" subtitle="{{ __('Cases in an investigative stage') }}">
                    @if ($investigationActivity->isEmpty())
                        <x-empty-state title="{{ __('No investigation activity') }}" icon="search">
                            <x-slot name="description">{{ __('No cases are currently being investigated or have recorded outcomes.') }}</x-slot>
                        </x-empty-state>
                    @else
                        <ul class="space-y-3">
                            @foreach ($investigationActivity as $case)
                                <li>
                                    <a href="{{ route('cases.show', $case) }}" class="block rounded-lg border border-line p-4 transition hover:border-brand hover:bg-canvas focus:outline-none focus:ring-2 focus:ring-brand">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-ink">{{ $case->title }}</p>
                                                <p class="mt-1 text-xs text-muted">
                                                    {{ __('Investigator') }}: {{ $case->investigator?->name ?? '—' }}
                                                </p>
                                                <p class="mt-1 flex items-center gap-1.5 text-xs text-muted">
                                                    <x-icon name="location" class="h-3.5 w-3.5 shrink-0 text-brand" />
                                                    <span>{{ __('Incident location') }}: {{ $case->location }}</span>
                                                </p>
                                            </div>
                                            <x-status-badge :status="$case->status->value" />
                                        </div>
                                        <p class="mt-2 text-xs text-muted">{{ __('Updated') }} {{ $case->updated_at?->format('M d, Y') }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>

            <div class="space-y-6">
                <x-card title="{{ __('Case distribution') }}" subtitle="{{ __('Visible cases by current status') }}">
                    <div class="space-y-4">
                        @foreach ($distribution as $item)
                            <div>
                                <div class="mb-1.5 flex items-center justify-between text-xs">
                                    <span class="font-medium text-ink">{{ __($item['label']) }}</span>
                                    <span class="font-semibold text-muted">{{ $item['value'] }}</span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-canvas">
                                    <div class="h-full rounded-full {{ $item['bar'] }}" style="width: {{ $distributionTotal > 0 ? round(($item['value'] / $distributionTotal) * 100) : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>

                <x-card title="{{ __('Monthly case volume') }}" subtitle="{{ __('Cases reported in the last six months') }}">
                    <div class="flex h-32 items-end gap-2">
                        @foreach ($monthlyVolume as $item)
                            <div class="flex min-w-0 flex-1 flex-col items-center gap-1.5">
                                <div class="flex h-20 w-full items-end rounded-md bg-canvas">
                                    <div class="w-full rounded-md bg-brand/80" style="height: {{ round(($item['total'] / $maxMonthly) * 100) }}%"></div>
                                </div>
                                <span class="text-[10px] font-semibold text-ink">{{ $item['total'] }}</span>
                                <span class="text-[10px] uppercase tracking-wide text-muted">{{ __($item['label']) }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-card>

                <x-card title="{{ __('Crime type mix') }}" subtitle="{{ __('Top reported types across visible cases') }}">
                    @if ($crimeTypeMix === [])
                        <p class="text-sm text-muted">{{ __('No crime types recorded yet.') }}</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($crimeTypeMix as $item)
                                <div>
                                    <div class="mb-1 flex items-center justify-between gap-3 text-xs">
                                        <span class="truncate font-medium text-ink" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                        <span class="font-semibold text-muted">{{ $item['total'] }}</span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-canvas">
                                        <div class="h-full rounded-full bg-violet" style="width: {{ $statistics[0]['value'] > 0 ? round(($item['total'] / $statistics[0]['value']) * 100) : 0 }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>

                <x-card title="{{ __('Assignment overview') }}" subtitle="{{ __('Across visible cases') }}">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-brand-soft p-3">
                            <p class="text-2xl font-semibold text-brand">{{ $assignedCases }}</p>
                            <p class="mt-1 text-xs text-muted">{{ __('Assigned') }}</p>
                        </div>
                        <div class="rounded-lg bg-canvas p-3">
                            <p class="text-2xl font-semibold text-ink">{{ $unassignedCases }}</p>
                            <p class="mt-1 text-xs text-muted">{{ __('Unassigned') }}</p>
                        </div>
                    </div>
                </x-card>

                <x-card title="{{ __('Quick actions') }}" subtitle="{{ __('Common operational tasks') }}">
                    <div class="space-y-2">
                        @can('create', App\Models\CrimeCase::class)
                            <x-link-button :href="route('cases.create')" tone="secondary" class="w-full justify-start">
                                <x-icon name="plus" class="h-4 w-4" />
                                {{ __('Record a case') }}
                            </x-link-button>
                        @endcan

                        @can('viewAny', App\Models\CrimeCase::class)
                            <x-link-button :href="route('cases.index')" tone="secondary" class="w-full justify-start">
                                <x-icon name="cases" class="h-4 w-4" />
                                {{ __('Browse cases') }}
                            </x-link-button>
                            <x-link-button :href="route('reports.index')" tone="secondary" class="w-full justify-start">
                                <x-icon name="reports" class="h-4 w-4" />
                                {{ __('Open reports') }}
                            </x-link-button>
                        @endcan

                        @can('viewAny', App\Models\Evidence::class)
                            <x-link-button :href="route('evidence.index')" tone="secondary" class="w-full justify-start">
                                <x-icon name="evidence" class="h-4 w-4" />
                                {{ __('Evidence register') }}
                            </x-link-button>
                        @endcan
                    </div>
                </x-card>
            </div>
        </div>
    </x-page-container>
</x-app-layout>
