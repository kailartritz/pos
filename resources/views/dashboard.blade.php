<x-app-layout title="Dashboard">
    @if (! $hasRestaurants)
        <div class="mx-auto max-w-md">
            <x-page-header title="Your restaurants" />

            <x-card class="text-center">
                <p class="mb-6 text-sm text-muted">You have not created a restaurant yet.</p>
                <x-button :href="route('restaurants.create')">Create a restaurant</x-button>
            </x-card>
        </div>
    @else
        {{-- An empty actions slot keeps the title left-aligned above the grid. --}}
        <x-page-header title="Your restaurants">
            <x-slot:actions></x-slot:actions>
        </x-page-header>

        <livewire:dashboard.restaurants-grid />
    @endif
</x-app-layout>
