@props(['title'])
@php
    $links = [
        'admin.dashboard' => 'Dashboard',
        'admin.leads.index' => 'Leads',
        'admin.winners.index' => 'Winners',
        'admin.spins.index' => 'Prize wheel',
        'admin.settings.edit' => 'Settings',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title }} | Seven Waves Christmas</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/admin.js'])
    </head>
    <body class="min-h-dvh bg-slate-50 font-sans text-slate-900 antialiased lg:flex">
        @auth
            <header class="bg-night text-white lg:sticky lg:top-0 lg:h-dvh lg:w-60 lg:shrink-0">
                <nav class="flex flex-wrap items-center gap-1 p-4 lg:h-full lg:flex-col lg:flex-nowrap lg:items-stretch">
                    <img src="{{ asset('images/logo.png') }}" alt="Seven Waves" class="mr-4 h-14 lg:mx-auto lg:mt-2 lg:mb-6 lg:h-36">
                    @foreach ($links as $route => $label)
                        <a href="{{ route($route) }}" @class(['rounded-lg px-3 py-2 font-semibold hover:bg-white/10', 'bg-white/15' => request()->routeIs($route)]) @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('admin.draw.show') }}" target="_blank" class="rounded-lg px-3 py-2 font-semibold hover:bg-white/10">Draw screen <span aria-hidden="true">↗</span></a>
                    <a href="{{ route('admin.draw.kiosk') }}" target="_blank" class="rounded-lg px-3 py-2 font-semibold hover:bg-white/10">Kiosk draw screen <span aria-hidden="true">↗</span></a>
                    <form method="POST" action="{{ route('logout') }}" class="ml-auto lg:mt-auto lg:ml-0">
                        @csrf
                        <button class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-white/80 hover:bg-white/10 hover:text-white">Sign out</button>
                    </form>
                </nav>
            </header>
        @endauth

        <main class="mx-auto flex w-full max-w-6xl min-w-0 flex-col gap-6 px-4 py-8 lg:px-8">
            @if (session('status'))
                <p class="rounded-lg bg-emerald-100 px-4 py-3 text-emerald-900" role="status">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p class="rounded-lg bg-red-100 px-4 py-3 text-red-900" role="alert">{{ session('error') }}</p>
            @endif

            {{ $slot }}
        </main>
    </body>
</html>
