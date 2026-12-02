@props(['tone' => 'success'])

<div role="status" {{ $attributes->class([
    'rounded-md border px-4 py-3 text-sm',
    'border-success/30 bg-success/10 text-success' => $tone === 'success',
    'border-warning/30 bg-warning/10 text-warning' => $tone === 'warning',
    'border-danger/30 bg-danger/10 text-danger' => $tone === 'danger',
]) }}>{{ $slot }}</div>
