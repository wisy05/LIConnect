@props([
    'id',
    'title',
    'subtitle' => null,
    'width' => 'max-w-150',
])

{{--
    Native <dialog> modal. Open it with any element carrying
    data-modal-open="{{ $id }}"; close with data-modal-close or Esc.
--}}
<dialog
    id="{{ $id }}"
    aria-labelledby="{{ $id }}-title"
    {{ $attributes->class([
        'm-auto w-[calc(100%-2rem)] rounded-lg bg-surface p-0 outline-none text-fg shadow-[0_24px_48px_0_rgb(15_23_61/0.25)] backdrop:bg-sidebar/55',
        $width,
    ]) }}
>
    <div class="flex flex-col gap-4.5 p-6">
        <header class="flex items-start gap-3">
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <h2 id="{{ $id }}-title" class="text-h2 font-bold text-fg">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="text-small font-medium text-fg-secondary">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" data-modal-close class="rounded-md p-0.5 text-fg-secondary hover:bg-subtle hover:text-fg" aria-label="Close">
                <x-icon name="x" class="size-5" />
            </button>
        </header>

        {{ $slot }}
    </div>
</dialog>
