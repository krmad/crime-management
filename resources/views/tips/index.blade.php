<x-app-layout>
    <x-slot name="header">
        <h2 class="truncate text-base font-semibold text-ink">{{ __('Community Tips') }}</h2>
    </x-slot>

    <x-page-container>
        @if (session('status') === 'tip-status-updated')
            <x-alert tone="success">{{ __('Tip status updated.') }}</x-alert>
        @endif

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Community Tips') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Submissions received through the public tip form.') }}</p>
            </div>
            <x-link-button :href="route('tips.create')" tone="secondary">
                {{ __('Public tip form') }}
                <x-icon name="arrow-right" class="h-4 w-4" />
            </x-link-button>
        </div>

        <x-card :title="__('Tip register')" :padded="false">
            <x-slot name="actions">
                <form method="GET" action="{{ route('tips.index') }}" class="flex flex-wrap items-center gap-2">
                    <x-select-input name="status" aria-label="{{ __('Status') }}">
                        <option value="">{{ __('All statuses') }}</option>
                        @foreach (\App\Enums\TipStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </x-select-input>
                    <x-text-input name="area" type="search" maxlength="255" placeholder="{{ __('Area') }}" :value="$filters['area'] ?? ''" />
                    <x-primary-button>{{ __('Filter') }}</x-primary-button>
                </form>
            </x-slot>

            @if ($tips->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No community tips available')" icon="inbox" />
                </div>
            @else
                <x-table>
                    <x-slot name="head">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Tracking code') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Summary') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Area') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Received') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ __('Actions') }}</th>
                        </tr>
                    </x-slot>

                    @foreach ($tips as $tip)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-brand">{{ $tip->tracking_token }}</td>
                            <td class="px-5 py-4 text-ink">{{ \Illuminate\Support\Str::limit($tip->description, 80) }}</td>
                            <td class="px-5 py-4 text-muted">{{ $tip->area_key }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$tip->status->value" /></td>
                            <td class="whitespace-nowrap px-5 py-4 text-muted">{{ $tip->created_at?->format('M d, Y') }}</td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <a href="{{ route('tips.show', $tip) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand hover:underline">
                                    <x-icon name="eye" class="h-4 w-4" />
                                    {{ __('View Details') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="border-t border-line px-5 py-4">{{ $tips->links() }}</div>
            @endif
        </x-card>
    </x-page-container>
</x-app-layout>
