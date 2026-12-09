<div>
    <div x-show="sidebarOpen"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-40 bg-ink/50 dark:bg-slate-950/50 lg:hidden"
        style="display: none;"
        @click="sidebarOpen = false"></div>

    <aside id="primary-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-[240px] flex-col border-r border-line bg-surface shadow-card transition-transform duration-200 lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-line px-5">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center text-brand" @click="sidebarOpen = false">
                <x-application-logo class="h-9 w-auto" />
            </a>

            <button type="button" class="ml-auto inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-ink lg:hidden" @click="sidebarOpen = false" aria-label="Close navigation">
                <x-icon name="close" class="h-5 w-5" />
            </button>
        </div>

        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-5" aria-label="Primary navigation">
            <div class="space-y-1">
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wide text-muted">{{ __('Workspace') }}</p>

                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="dashboard" @click="sidebarOpen = false">
                    {{ __('Dashboard') }}
                </x-nav-link>

                @can('create', App\Models\CrimeCase::class)
                    <x-nav-link :href="route('cases.create')" :active="request()->routeIs('cases.create')" icon="plus" @click="sidebarOpen = false">
                        {{ __('Crime Reports') }}
                    </x-nav-link>
                @endcan

                @can('viewAny', App\Models\CrimeCase::class)
                    <x-nav-link :href="route('cases.index')" :active="request()->routeIs('cases.index', 'cases.show')" icon="cases" @click="sidebarOpen = false">
                        {{ __('Cases') }}
                    </x-nav-link>
                @endcan
            </div>

            <div class="space-y-1 border-t border-line pt-4">
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wide text-muted">{{ __('Operations') }}</p>

                @can('manage-users')
                    <x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')" icon="users" @click="sidebarOpen = false">
                        {{ __('User Management') }}
                    </x-nav-link>
                    <x-nav-link :href="route('officers.index')" :active="request()->routeIs('officers.*')" icon="officer" @click="sidebarOpen = false">
                        {{ __('Officers') }}
                    </x-nav-link>
                @endcan

                @can('viewAny', App\Models\Suspect::class)
                    <x-nav-link :href="route('suspects.index')" :active="request()->routeIs('suspects.*')" icon="suspect" @click="sidebarOpen = false">
                        {{ __('Suspects') }}
                    </x-nav-link>
                    <x-nav-link :href="route('victims.index')" :active="request()->routeIs('victims.*')" icon="victim" @click="sidebarOpen = false">
                        {{ __('Victims') }}
                    </x-nav-link>
                @endcan

                @can('viewAny', App\Models\Evidence::class)
                    <x-nav-link :href="route('evidence.index')" :active="request()->routeIs('evidence.*', 'cases.evidence.*')" icon="evidence" @click="sidebarOpen = false">
                        {{ __('Evidence') }}
                    </x-nav-link>
                @endcan

                @can('viewAny', App\Models\CrimeCase::class)
                    <x-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')" icon="reports" @click="sidebarOpen = false">
                        {{ __('Reports') }}
                    </x-nav-link>
                @endcan

                @can('view-gunshot-alerts')
                    @php($unacknowledgedGunshotAlerts = App\Models\GunshotAlert::query()->where('is_primary', true)->where('low_confidence', false)->where('status', App\Enums\GunshotAlertStatus::New->value)->count())
                    <x-nav-link :href="route('gunshots.index')" :active="request()->routeIs('gunshots.*')" icon="alert" @click="sidebarOpen = false">
                        <span class="flex min-w-0 flex-1 items-center justify-between gap-2">
                            <span class="truncate">{{ __('Gunshot Alerts') }}</span>
                            @if ($unacknowledgedGunshotAlerts > 0)
                                <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-danger px-1.5 py-0.5 text-[11px] font-semibold text-white dark:text-slate-950">{{ $unacknowledgedGunshotAlerts }}</span>
                            @endif
                        </span>
                    </x-nav-link>
                @endcan

                @can('manage-gunshot-sensors')
                    <x-nav-link :href="route('gunshot-sensors.index')" :active="request()->routeIs('gunshot-sensors.*')" icon="radio" @click="sidebarOpen = false">
                        {{ __('Gunshot Sensors') }}
                    </x-nav-link>
                @endcan
            </div>

            @can('view-prevention')
                <div class="space-y-1 border-t border-line pt-4">
                    <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wide text-muted">{{ __('Crime Prevention') }}</p>

                    <x-nav-link :href="route('prevention.hotspots')" :active="request()->routeIs('prevention.*')" icon="chart" @click="sidebarOpen = false">
                        {{ __('Hotspots') }}
                    </x-nav-link>
                    <x-nav-link :href="route('campaigns.index')" :active="request()->routeIs('campaigns.*')" icon="shield" @click="sidebarOpen = false">
                        {{ __('Campaigns') }}
                    </x-nav-link>
                    <x-nav-link :href="route('tips.index')" :active="request()->routeIs('tips.index', 'tips.show')" icon="inbox" @click="sidebarOpen = false">
                        {{ __('Community Tips') }}
                    </x-nav-link>
                    <x-nav-link :href="route('threshold-alerts.index')" :active="request()->routeIs('threshold-alerts.*')" icon="alert" @click="sidebarOpen = false">
                        {{ __('Threshold Alerts') }}
                    </x-nav-link>

                    @can('manage-thresholds')
                        <x-nav-link :href="route('thresholds.index')" :active="request()->routeIs('thresholds.*')" icon="clock" @click="sidebarOpen = false">
                            {{ __('Thresholds') }}
                        </x-nav-link>
                    @endcan
                </div>
            @endcan
        </nav>

        <div class="shrink-0 border-t border-line px-5 py-4">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">{{ __('Authorized personnel only') }}</p>
            <p class="mt-1 text-xs text-muted">{{ __(\Illuminate\Support\Str::headline(Auth::user()->role?->value ?? 'user')) }} {{ __('access') }}</p>
        </div>
    </aside>
</div>
