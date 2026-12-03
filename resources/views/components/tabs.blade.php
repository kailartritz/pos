@props(['label' => 'Sections'])

{{--
    A row of tabs, like the Class of X tabs: fill it with x-tab links. Tabs that don't fit the width move into a
    "More" menu at the end of the row, and come back as the screen widens (see the overflow rows in
    resources/js/app.js). The current tab always stays in the row. Styles are the .tabs classes in app.css.

    <x-tabs label="Restaurant">
        <x-tab :href="route('restaurants.show', $restaurant)" :active="request()->routeIs('restaurants.show')">Details</x-tab>
        ...
    </x-tabs>
--}}
<nav data-overflow data-overflow-clone="more-menu-item" aria-label="{{ $label }}" {{ $attributes->class('tabs') }}>
    <div class="tabs-list" data-overflow-list>
        {{ $slot }}
    </div>

    <details class="tabs-more" data-overflow-more data-dropdown hidden>
        <summary class="tab">More <span aria-hidden="true">▾</span></summary>
        <div class="more-menu" data-overflow-menu></div>
    </details>
</nav>
