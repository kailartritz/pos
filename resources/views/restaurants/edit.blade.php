<x-app-layout :title="$restaurant->name.' settings'">
    <x-restaurant-header :restaurant="$restaurant" />

    <x-card>
        <form method="POST" action="{{ route('restaurants.update', $restaurant) }}" enctype="multipart/form-data" class="flex flex-col gap-8">
            @csrf
            @method('PUT')

            <x-restaurant-fields :states="$states" :restaurant="$restaurant" />

            <div class="flex flex-col gap-3 border-t border-line pt-6 sm:flex-row sm:justify-end">
                <x-button>Save</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
