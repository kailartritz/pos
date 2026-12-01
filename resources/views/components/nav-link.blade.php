@props(['active' => false])

<a @if ($active) aria-current="page" @endif {{ $attributes->class([
    'border-b-2 py-1 text-sm font-medium transition',
    'border-ink text-ink' => $active,
    'border-transparent text-muted hover:text-ink' => ! $active,
]) }}>{{ $slot }}</a>
