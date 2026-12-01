@props([
    'title',
    'subtitle' => null,
    'backHref' => null,
    'backLabel' => 'Back',
])

{{-- Centered by default. Passing an "actions" slot puts the title on the left and the actions on the right. --}}
<div {{ $attributes->class('mb-8') }}>
    @if ($backHref)
        <x-back-link :href="$backHref" class="mb-6">{{ $backLabel }}</x-back-link>
    @endif

    @isset($actions)
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1 text-sm text-muted">{{ $subtitle }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3">{{ $actions }}</div>
        </div>
    @else
        <div class="text-center">
            <h1 class="text-2xl font-semibold">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-2 text-sm text-muted">{{ $subtitle }}</p>
            @endif
        </div>
    @endisset
</div>
