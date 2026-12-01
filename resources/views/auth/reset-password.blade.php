<x-guest-layout title="Choose a new password">
    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-5">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <x-field name="email" label="Email" type="email" :value="$email" required autofocus autocomplete="username" />
        <x-field name="password" label="New password" type="password" required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />

        <x-button class="w-full">Save password</x-button>
    </form>
</x-guest-layout>
