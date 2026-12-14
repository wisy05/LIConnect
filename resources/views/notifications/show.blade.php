<x-layouts.portal :portal="$portal" title="Notification">
    <x-ui.page-header
        :breadcrumbs="[config('portals.'.$portal.'.label'), 'Notifications', 'Details']"
        :title="$notification['title']"
        :description="'Received '.$notification['received']"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="$portal === 'supervisor' ? route('supervisor.notifications.index') : route('notifications.index')">All notifications</x-ui.button>
            @if ($notification['action_url'])
                <x-ui.button :href="$notification['action_url']">{{ $notification['action_label'] }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="max-w-3xl">
        <div class="flex items-start gap-3">
            <span @class([
                'flex size-10 shrink-0 items-center justify-center rounded-md',
                match ($notification['tone']) {
                    'success' => 'bg-success-soft text-success',
                    'warning' => 'bg-warning-soft text-warning',
                    'danger' => 'bg-danger-soft text-danger',
                    default => 'bg-primary-soft text-primary',
                },
            ])>
                <x-icon :name="$notification['icon']" class="size-5" />
            </span>
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <p class="text-h3 font-semibold text-fg">{{ $notification['title'] }}</p>
                @if ($notification['message'])
                    <p class="text-body whitespace-pre-line text-fg-secondary">{{ $notification['message'] }}</p>
                @endif
            </div>
        </div>

        @if ($notification['details'] !== [])
            <hr class="border-line">

            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ($notification['details'] as $label => $value)
                    <x-ui.detail :label="$label" :class="mb_strlen((string) $value) > 60 ? 'sm:col-span-2' : ''">
                        @if (str_starts_with((string) $value, 'http://') || str_starts_with((string) $value, 'https://'))
                            <a href="{{ $value }}" target="_blank" rel="noopener" class="break-all text-primary hover:underline">{{ $value }}</a>
                        @else
                            <span class="whitespace-pre-line">{{ $value }}</span>
                        @endif
                    </x-ui.detail>
                @endforeach
            </dl>
        @endif
    </x-ui.card>
</x-layouts.portal>
