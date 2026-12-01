@props(['restaurant', 'size' => 'sm'])

@php
    $sizeClass = match ($size) {
        'lg' => 'size-20 rounded-xl text-2xl',
        default => 'size-10 rounded-lg text-sm',
    };
@endphp

@if ($restaurant->logo_url)
    <img src="{{ $restaurant->logo_url }}" alt="{{ $restaurant->name }} logo" {{ $attributes->class([$sizeClass, 'shrink-0 border border-line object-cover']) }}>
@else
    {{-- No logo yet: show the restaurant's first letter. --}}
    <div aria-hidden="true" {{ $attributes->class([$sizeClass, 'flex shrink-0 items-center justify-center border border-line bg-canvas font-semibold text-muted']) }}>{{ mb_strtoupper(mb_substr($restaurant->name, 0, 1)) }}</div>
@endif
