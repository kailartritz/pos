<x-app-layout :title="'Add a location to '.$restaurant->name">
    <x-restaurant-header :restaurant="$restaurant" heading="Add a location" />

    @if ($areas->isEmpty())
        <x-alert tone="warning">
            Every location sits in an area. <x-link :href="route('restaurants.areas.create', $restaurant)">Add an area</x-link> first.
        </x-alert>
    @else
        <x-card>
            <form method="POST" action="{{ route('restaurants.locations.store', $restaurant) }}" class="flex flex-col gap-8">
                @csrf

                <x-location-fields :areas="$areas" :types="$types" />

                <div class="flex flex-col gap-3 border-t border-line pt-6 sm:flex-row sm:justify-end">
                    <x-button variant="secondary" :href="route('restaurants.locations.index', $restaurant)">Cancel</x-button>
                    <x-button>Add location</x-button>
                </div>
            </form>
        </x-card>
    @endif
</x-app-layout>
