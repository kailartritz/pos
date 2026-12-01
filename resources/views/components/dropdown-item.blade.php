@props(['href' => null])

{{-- One row in an x-dropdown. With href it is a link; without, a submit button (e.g. inside a logout form). --}}
@php
    $classes = 'block w-full px-4 py-2 text-left text-sm text-ink transition hover:bg-canvas focus-visible:bg-canvas focus-visible:outline-none';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="submit" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
