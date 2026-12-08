<x-app-layout :title="$area->name.' – '.$restaurant->name">
    <x-restaurant-header :restaurant="$restaurant" :heading="$area->name" />

    <x-card>
        <form method="POST" action="{{ route('restaurants.areas.update', [$restaurant, $area]) }}" class="flex flex-col gap-8">
            @csrf
            @method('PUT')

            <x-area-fields :area="$area" />

            <div class="flex flex-col gap-3 border-t border-line pt-6 sm:flex-row sm:justify-end">
                <x-button variant="secondary" :href="route('restaurants.areas.index', $restaurant)">Cancel</x-button>
                <x-button>Save</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
