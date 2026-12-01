@props(['title'])

<section {{ $attributes->class('flex flex-col gap-4 border-t border-line pt-8 first-of-type:border-t-0 first-of-type:pt-0') }}>
    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted">{{ $title }}</h2>
    {{ $slot }}
</section>
