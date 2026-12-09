<x-app-layout :title="$location->name.' – '.$restaurant->name">
    <x-restaurant-header :restaurant="$restaurant" :heading="$location->name" />

    <x-card>
        <form method="POST" action="{{ route('restaurants.locations.update', [$restaurant, $location]) }}" class="flex flex-col gap-8">
            @csrf
            @method('PUT')

            <x-location-fields :areas="$areas" :types="$types" :location="$location" />

            <div class="flex flex-col gap-3 border-t border-line pt-6 sm:flex-row sm:justify-end">
                <x-button variant="secondary" :href="route('restaurants.locations.index', $restaurant)">Cancel</x-button>
                <x-button>Save</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
