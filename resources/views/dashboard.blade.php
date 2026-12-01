<x-app-layout title="Dashboard">
    @if ($restaurants->isEmpty())
        <div class="mx-auto max-w-md">
            <x-page-header title="Your restaurants" />

            <x-card class="text-center">
                <p class="mb-6 text-sm text-muted">You have not created a restaurant yet.</p>
                <x-button :href="route('restaurants.create')">Create a restaurant</x-button>
            </x-card>
        </div>
    @else
        <x-page-header title="Your restaurants">
            <x-slot:actions>
                <x-button :href="route('restaurants.create')">Create a restaurant</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-card :padded="false">
            <ul class="divide-y divide-line">
                @foreach ($restaurants as $restaurant)
                    <li class="flex items-center gap-4 px-5 py-4">
                        <x-restaurant-logo :restaurant="$restaurant" />

                        <div class="min-w-0 flex-1">
                            @if ($restaurant->isApproved())
                                <a href="{{ route('restaurants.show', $restaurant) }}" class="font-medium hover:underline hover:underline-offset-4">{{ $restaurant->name }}</a>
                            @else
                                <span class="font-medium">{{ $restaurant->name }}</span>
                            @endif
                            <p class="truncate text-sm text-muted">{{ $restaurant->city }}, {{ $restaurant->state }}</p>
                        </div>

                        <x-restaurant-status :restaurant="$restaurant" />
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif
</x-app-layout>
