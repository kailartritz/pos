<x-app-layout :title="'Edit '.$restaurant->name">
    <div class="mx-auto w-full max-w-xl">
        <x-page-header
            :title="'Edit '.$restaurant->name"
            :back-href="route('dashboard')"
            back-label="Your restaurants"
        />

        <x-card>
            <form method="POST" action="{{ route('restaurants.update', $restaurant) }}" enctype="multipart/form-data" class="flex flex-col gap-8">
                @csrf
                @method('PUT')

                <x-restaurant-fields :states="$states" :restaurant="$restaurant" />

                <div class="flex flex-col-reverse gap-3 border-t border-line pt-6 sm:flex-row sm:justify-end">
                    <x-button variant="secondary" :href="route('dashboard')">Cancel</x-button>
                    <x-button>Save changes</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
