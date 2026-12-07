@props(['restaurant'])

@php
    /** The restaurant's tabs, in order: route name => label. A new restaurant page adds its tab here. */
    $tabs = [
        'restaurants.show' => 'Home',
        'restaurants.edit' => 'Settings',
    ];
    $currentTab = collect($tabs)->first(fn (string $label, string $route): bool => request()->routeIs($route));
@endphp

{{--
    The top of every page of one restaurant: its logo and name (no box), its tabs, then a
    heading naming the tab you are on. Each restaurant page starts with it, so the tabs never move between
    pages. There is no back link: the main navigation leads home.
--}}
<div class="mb-6 flex flex-col gap-4">
    <div class="flex items-center justify-center gap-4">
        <x-restaurant-logo :restaurant="$restaurant" />

        <h1 class="min-w-0 truncate text-lg font-semibold">{{ $restaurant->name }}</h1>
    </div>

    <x-tabs label="Restaurant">
        @foreach ($tabs as $route => $label)
            <x-tab :href="route($route, $restaurant)" :active="request()->routeIs($route)">{{ $label }}</x-tab>
        @endforeach
    </x-tabs>

    @if ($currentTab)
        <h2 class="text-2xl font-semibold">{{ $currentTab }}</h2>
    @endif
</div>
