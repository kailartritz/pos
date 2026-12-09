@props(['restaurant', 'heading' => null])

@php
    /**
     * The restaurant's tabs, in order: route name => [label, the routes that mark it as the current tab].
     * A new restaurant page adds its tab here.
     */
    $tabs = [
        'restaurants.show' => ['Home', 'restaurants.show'],
        'restaurants.areas.index' => ['Areas', 'restaurants.areas.*'],
        'restaurants.locations.index' => ['Locations', 'restaurants.locations.*'],
        'restaurants.edit' => ['Settings', 'restaurants.edit'],
    ];
    $currentTab = collect($tabs)->first(fn (array $tab): bool => request()->routeIs($tab[1]))[0] ?? null;
@endphp

{{--
    The top of every page of one restaurant: its logo and name (no box), its tabs, then a
    heading naming the tab you are on. Each restaurant page starts with it, so the tabs never move between
    pages. A page inside a tab (e.g. one area) passes its own "heading". There is no back link: the main
    navigation leads home, and the current tab leads back to its list.
--}}
<div class="mb-6 flex flex-col gap-4">
    <div class="flex items-center justify-center gap-4">
        <x-restaurant-logo :restaurant="$restaurant" />

        <h1 class="min-w-0 truncate text-lg font-semibold">{{ $restaurant->name }}</h1>
    </div>

    <x-tabs label="Restaurant">
        @foreach ($tabs as $route => [$label, $activeRoutes])
            <x-tab :href="route($route, $restaurant)" :active="request()->routeIs($activeRoutes)">{{ $label }}</x-tab>
        @endforeach
    </x-tabs>

    @if ($heading ?? $currentTab)
        <h2 class="text-2xl font-semibold">{{ $heading ?? $currentTab }}</h2>
    @endif
</div>
