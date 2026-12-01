<x-app-layout :title="$restaurant->name">
    <x-back-link :href="route('dashboard')" class="mb-6">Your restaurants</x-back-link>

    <x-card>
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <x-restaurant-logo :restaurant="$restaurant" size="lg" />

            <div class="min-w-0">
                <h1 class="text-2xl font-semibold">{{ $restaurant->name }}</h1>
                <p class="mt-1 text-sm text-muted">{{ $restaurant->address }}, {{ $restaurant->city }}, {{ $restaurant->state }} {{ $restaurant->zip }}</p>
                @if ($restaurant->website_url)
                    <x-link :href="$restaurant->website_url" target="_blank" rel="noopener" class="mt-2 inline-block">{{ $restaurant->website_url }}</x-link>
                @endif
            </div>
        </div>
    </x-card>
</x-app-layout>
