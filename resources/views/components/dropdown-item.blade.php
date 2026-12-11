@props(['href' => null, 'type' => 'submit', 'active' => false])

{{-- One row in an x-dropdown. With href it is a link; without, a submit button (e.g. inside a logout form), or type="button" for wire:click. "active" marks the current pick in a menu of choices. --}}
@php
    $classes = [
        'block w-full px-4 py-2 text-left text-sm text-ink transition hover:bg-canvas focus-visible:bg-canvas focus-visible:outline-none',
        'bg-canvas font-semibold' => $active,
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($active) aria-current="true" @endif {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @if ($active) aria-current="true" @endif {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
