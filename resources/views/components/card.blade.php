@props(['padded' => true])

<div {{ $attributes->class(['rounded-xl border border-line bg-surface', 'p-6 sm:p-8' => $padded]) }}>
    {{ $slot }}
</div>
