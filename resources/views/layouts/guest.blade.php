<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'WHEELBORN') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Crimson+Pro:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=UnifrakturCook:wght@700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="codex-body font-body antialiased min-h-screen">
        <div class="min-h-screen flex flex-col items-center justify-center px-4 py-10">
            <x-codex-brand href="/" ariaLabel="WHEELBORN — Accueil" variant="guest" />

            <div class="w-full sm:max-w-md rounded-xl p-2 bg-leather border border-brass/50 shadow-2xl">
                <div class="codex-panel codex-panel--framed px-6 sm:px-8 py-8">
                    {{ $slot }}
                </div>
            </div>

            <p class="mt-8 font-body text-sm italic text-parchment-shade/85 text-center">
                Ouvrez le Codex et forgez votre destin.
            </p>
        </div>
    </body>
</html>
