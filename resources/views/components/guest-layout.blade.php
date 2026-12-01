@props(['title', 'subtitle' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas text-ink antialiased">
        <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-6 py-12">
            <p class="mb-8 text-center text-lg font-semibold tracking-tight">{{ config('app.name') }}</p>

            <x-page-header :title="$title" :subtitle="$subtitle" />

            @if (session('status'))
                <x-alert class="mb-6">{{ session('status') }}</x-alert>
            @endif

            <x-card>
                {{ $slot }}
            </x-card>

            @isset($footer)
                <div class="mt-6 flex flex-col items-center gap-2 text-center">{{ $footer }}</div>
            @endisset
        </main>
    </body>
</html>
