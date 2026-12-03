@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
    // "summary" draws the button as the <summary> that opens a <details> menu.
    'as' => null,
])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-md font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink/20 disabled:cursor-not-allowed disabled:opacity-50',
        'px-5 py-2.5 text-sm' => $size === 'md',
        'px-3 py-1.5 text-sm' => $size === 'sm',
        // Primary and secondary currently look the same: every button is solid (white in dark mode, black in light mode).
        'bg-primary text-on-primary hover:bg-primary-hover' => in_array($variant, ['primary', 'secondary'], true),
        'bg-danger text-on-danger hover:opacity-90' => $variant === 'danger',
    ];
@endphp

@if ($as === 'summary')
    <summary {{ $attributes->class([...$classes, 'cursor-pointer list-none [&::-webkit-details-marker]:hidden']) }}>{{ $slot }}</summary>
@elseif ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
