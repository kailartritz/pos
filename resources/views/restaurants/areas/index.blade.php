<x-app-layout :title="$restaurant->name.' areas'">
    <x-restaurant-header :restaurant="$restaurant" />

    <livewire:restaurants.areas-grid :restaurant-id="$restaurant->id" />
</x-app-layout>
