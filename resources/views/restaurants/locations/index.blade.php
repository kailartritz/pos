<x-app-layout :title="$restaurant->name.' locations'">
    <x-restaurant-header :restaurant="$restaurant" />

    <livewire:restaurants.locations-grid :restaurant-id="$restaurant->id" />
</x-app-layout>
