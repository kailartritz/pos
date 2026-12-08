<x-app-layout :title="'Add an area to '.$restaurant->name">
    <x-restaurant-header :restaurant="$restaurant" heading="Add an area" />

    <x-card>
        <form method="POST" action="{{ route('restaurants.areas.store', $restaurant) }}" class="flex flex-col gap-8">
            @csrf

            <x-area-fields />

            <div class="flex flex-col gap-3 border-t border-line pt-6 sm:flex-row sm:justify-end">
                <x-button variant="secondary" :href="route('restaurants.areas.index', $restaurant)">Cancel</x-button>
                <x-button>Add area</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
