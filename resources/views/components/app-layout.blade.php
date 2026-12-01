@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <header class="border-b border-line bg-surface">
            <div class="mx-auto flex w-full max-w-5xl items-center justify-between gap-4 px-6 py-4">
                <div class="flex items-center gap-8">
                    <a href="{{ route('dashboard') }}" class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</a>

                    <nav class="flex items-center gap-6">
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard', 'restaurants.*')">My restaurants</x-nav-link>
                        @if (auth()->user()->system_admin)
                            <x-nav-link :href="route('admin.restaurants.index')" :active="request()->routeIs('admin.*')">Admin</x-nav-link>
                        @endif
                    </nav>
                </div>

                <x-dropdown :label="auth()->user()->full_name">
                    <x-dropdown-item :href="route('account.show')">My account</x-dropdown-item>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-line">
                        @csrf
                        <x-dropdown-item>Log out</x-dropdown-item>
                    </form>
                </x-dropdown>
            </div>
        </header>

        <main class="mx-auto w-full max-w-5xl px-6 py-10">
            @if (session('status'))
                <x-alert class="mb-6">{{ session('status') }}</x-alert>
            @endif

            {{ $slot }}
        </main>
    </body>
</html>
