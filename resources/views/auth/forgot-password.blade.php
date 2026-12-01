<x-guest-layout title="Reset your password" subtitle="Enter your email and we will send you a link to choose a new password.">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf

        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />

        <x-button class="w-full">Email reset link</x-button>
    </form>

    <x-slot:footer>
        <x-link :href="route('login')">Back to log in</x-link>
    </x-slot:footer>
</x-guest-layout>
