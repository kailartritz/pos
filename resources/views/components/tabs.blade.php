@props(['label' => 'Sections'])

{{--
    A row of tabs, like the Class of X tabs: fill it with x-tab links. Tabs that don't fit the width move into a
    "More" menu at the end of the row, and come back as the screen widens (see resources/js/app.js). The current
    tab always stays in the row. Without JavaScript every tab simply shows. Styles are the .tabs classes in app.css.

    <x-tabs label="Restaurant">
        <x-tab :href="route('restaurants.show', $restaurant)" :active="request()->routeIs('restaurants.show')">Details</x-tab>
        ...
    </x-tabs>
--}}
<nav data-tabs aria-label="{{ $label }}" {{ $attributes->class('tabs') }}>
    <div class="tabs-list" data-tabs-list>
        {{ $slot }}
    </div>

    <details class="tabs-more" data-tabs-more data-dropdown hidden>
        <summary class="tab">More <span aria-hidden="true">▾</span></summary>
        <div class="tabs-more-menu" data-tabs-menu></div>
    </details>
</nav>
