@props(['id', 'title'])

{{--
    Centered popup. Open it with any element that has data-modal-open="{{ $id }}".
    While open, the rest of the page cannot be used. It closes with the X, the Esc key, or a click on the dimmed background.
--}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class('fixed inset-0 m-auto h-fit max-h-[calc(100vh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl border border-line bg-surface p-0 text-ink shadow-2xl backdrop:bg-black/50') }}>
    <div class="flex items-center justify-between gap-4 border-b border-line px-6 py-4">
        <h2 id="{{ $id }}-title" class="text-lg font-semibold">{{ $title }}</h2>
        <x-icon-button icon="x" label="Close" data-modal-close class="-mr-2" />
    </div>

    <div class="px-6 py-6">
        {{ $slot }}
    </div>
</dialog>
