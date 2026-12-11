@props([
    'label',
    // Which edge of the label the menu lines up with: "right" (opens to the left) or "left" (opens to the right).
    'align' => 'right',
    // Draws the label as a small x-button instead of plain text.
    'button' => false,
])

{{--
    A small menu that opens under its label (with a down arrow). Fill it with x-dropdown-item, or with any other controls.
    It closes when you click outside it or press Esc (see resources/js/app.js). In a Livewire view, add wire:ignore.self
    so it stays open when the component updates.
--}}
<details data-dropdown {{ $attributes->class('group relative') }}>
    @if ($button)
        <x-button size="sm" as="summary">
            {{ $label }}
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4 transition group-open:rotate-180" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
        </x-button>
    @else
        <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-md px-2 py-1.5 text-sm font-medium text-ink transition hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink/20 [&::-webkit-details-marker]:hidden">
            {{ $label }}
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4 text-muted transition group-open:rotate-180" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
        </summary>
    @endif

    <div @class([
        'absolute z-10 mt-2 max-h-80 min-w-48 overflow-y-auto rounded-lg border border-line bg-surface py-1 shadow-lg',
        'right-0' => $align === 'right',
        'left-0' => $align === 'left',
    ])>
        {{ $slot }}
    </div>
</details>
