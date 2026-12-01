<x-guest-layout title="Log in">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5">
        @csrf

        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />

        <div class="flex items-center justify-between gap-4">
            <x-checkbox name="remember" label="Remember me" />
            <x-link :href="route('password.request')">Forgot password?</x-link>
        </div>

        <x-button class="w-full">Log in</x-button>
    </form>

    <x-slot:footer>
        <p class="text-sm text-muted">New here? <x-link :href="route('register')">Create an account</x-link></p>
    </x-slot:footer>
</x-guest-layout>
