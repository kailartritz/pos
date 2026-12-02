<x-app-layout title="Restaurants">
    {{-- An empty actions slot keeps the title left-aligned above the grid. --}}
    <x-page-header title="Restaurants">
        <x-slot:actions></x-slot:actions>
    </x-page-header>

    <livewire:admin.restaurants-grid />
</x-app-layout>
