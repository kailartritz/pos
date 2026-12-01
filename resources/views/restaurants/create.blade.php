<x-app-layout title="Create a restaurant">
    <div class="mx-auto w-full max-w-xl">
        <x-page-header
            title="Create a restaurant"
            subtitle="Tell us about your restaurant. It will be reviewed before it goes live."
            :back-href="route('dashboard')"
            back-label="Your restaurants"
        />

        <x-card>
            <form method="POST" action="{{ route('restaurants.store') }}" enctype="multipart/form-data" class="flex flex-col gap-8">
                @csrf

                <x-restaurant-fields :states="$states" />

                <div class="flex flex-col-reverse gap-3 border-t border-line pt-6 sm:flex-row sm:justify-end">
                    <x-button variant="secondary" :href="route('dashboard')">Cancel</x-button>
                    <x-button>Submit for approval</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
