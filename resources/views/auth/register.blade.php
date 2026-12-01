<x-guest-layout title="Create an account" subtitle="Set up your account to start adding restaurants.">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-5">
        @csrf

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-field name="first_name" label="First name" required autofocus autocomplete="given-name" />
            <x-field name="last_name" label="Last name" required autocomplete="family-name" />
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-field name="date_of_birth" label="Date of birth" type="date" required autocomplete="bday" />
            <x-field name="state" label="State" :options="$states" placeholder-option="Select a state" required autocomplete="address-level1" />
        </div>

        <x-field name="email" label="Email" type="email" required autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />

        <x-button class="w-full">Create account</x-button>
    </form>

    <x-slot:footer>
        <p class="text-sm text-muted">Already have an account? <x-link :href="route('login')">Log in</x-link></p>
    </x-slot:footer>
</x-guest-layout>
