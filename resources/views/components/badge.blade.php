@props(['tone' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium',
    'border-line text-muted' => $tone === 'neutral',
    'border-success/30 bg-success/10 text-success' => $tone === 'success',
    'border-warning/30 bg-warning/10 text-warning' => $tone === 'warning',
]) }}>{{ $slot }}</span>
